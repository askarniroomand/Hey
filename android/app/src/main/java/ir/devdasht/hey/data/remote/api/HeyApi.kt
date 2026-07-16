package ir.devdasht.hey.data.remote.api

import ir.devdasht.hey.data.remote.dto.*
import retrofit2.http.*

interface HeyApi {
    @POST("v1/auth/login")
    suspend fun login(@Body body: LoginRequest): ApiResponse<AuthData>

    @POST("v1/auth/register")
    suspend fun register(@Body body: RegisterRequest): ApiResponse<AuthData>

    @POST("v1/auth/refresh")
    suspend fun refresh(@Body body: RefreshRequest): ApiResponse<RefreshData>

    @GET("v1/auth/me")
    suspend fun me(): ApiResponse<UserDto>

    @POST("v1/user/onboarding")
    suspend fun onboarding(@Body body: OnboardingRequest): ApiResponse<UserDto>

    @GET("v1/user/dashboard")
    suspend fun dashboard(): ApiResponse<DashboardDto>

    @GET("v1/reminders")
    suspend fun reminders(
        @Query("page") page: Int = 1,
        @Query("per_page") perPage: Int = 50,
        @Query("status") status: String? = null,
        @Query("from") from: String? = null,
        @Query("to") to: String? = null,
    ): ApiResponse<List<ReminderDto>>

    @GET("v1/reminders/today")
    suspend fun today(): ApiResponse<List<ReminderDto>>

    @GET("v1/reminders/{id}")
    suspend fun reminder(@Path("id") id: Long): ApiResponse<ReminderDto>

    @POST("v1/reminders")
    suspend fun createReminder(@Body body: ReminderRequest): ApiResponse<ReminderDto>

    @PUT("v1/reminders/{id}")
    suspend fun updateReminder(@Path("id") id: Long, @Body body: ReminderRequest): ApiResponse<ReminderDto>

    @DELETE("v1/reminders/{id}")
    suspend fun deleteReminder(@Path("id") id: Long): ApiResponse<Any?>

    @POST("v1/reminders/{id}/action")
    suspend fun reminderAction(@Path("id") id: Long, @Body body: ActionRequest): ApiResponse<ReminderDto>

    @POST("v1/ai/chat")
    suspend fun aiChat(@Body body: AiChatRequest): ApiResponse<AiChatData>

    @POST("v1/ai/parse-reminder")
    suspend fun parseReminder(@Body body: ParseReminderRequest): ApiResponse<AiGenericData>

    @GET("v1/ai/digest")
    suspend fun digest(@Query("period") period: String): ApiResponse<AiDigestData>

    @POST("v1/user/device")
    suspend fun registerDevice(@Body body: DeviceRequest): ApiResponse<UnitData>

    @GET("v1/user/broadcasts")
    suspend fun broadcasts(@Query("since_id") sinceId: Long = 0): ApiResponse<List<BroadcastDto>>

    @GET("v1/app/version")
    suspend fun checkVersion(@Query("version_code") code: Int): ApiResponse<VersionData>

    @GET("v1/ads")
    suspend fun ads(@Query("placement") placement: String? = null): ApiResponse<List<AdDto>>

    @POST("v1/ads/event")
    suspend fun adEvent(@Body body: AdEventRequest): ApiResponse<UnitData>

    @GET("v1/app/settings")
    suspend fun publicSettings(): ApiResponse<Map<String, String>>
}
