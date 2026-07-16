package ir.devdasht.hey.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = true)
data class ApiResponse<T>(
    val success: Boolean,
    val message: String? = null,
    val data: T? = null,
    val code: String? = null,
    // errors/meta/pagination از سرور می‌آیند و توسط Moshi نادیده گرفته می‌شوند اگر در adapter نباشند
)

@JsonClass(generateAdapter = true)
data class AuthData(
    val user: UserDto,
    val tokens: TokensDto
)

@JsonClass(generateAdapter = true)
data class TokensDto(
    @Json(name = "access_token") val accessToken: String,
    @Json(name = "refresh_token") val refreshToken: String,
    @Json(name = "token_type") val tokenType: String?,
    @Json(name = "expires_in") val expiresIn: Int?
)

@JsonClass(generateAdapter = true)
data class UserDto(
    val id: Long,
    val uuid: String?,
    val mobile: String,
    @Json(name = "full_name") val fullName: String,
    val age: Int?,
    val gender: String?,
    val city: String?,
    val avatar: String?,
    @Json(name = "onboarding_done") val onboardingDone: Boolean?,
    val settings: UserSettingsDto?
)

@JsonClass(generateAdapter = true)
data class UserSettingsDto(
    @Json(name = "theme_mode") val themeMode: String?,
    @Json(name = "theme_color") val themeColor: String?,
    @Json(name = "assistant_persona") val assistantPersona: String?,
    @Json(name = "assistant_voice") val assistantVoice: String?,
    @Json(name = "calendar_type") val calendarType: String?,
)

@JsonClass(generateAdapter = true)
data class LoginRequest(
    val mobile: String,
    val password: String,
    @Json(name = "device_id") val deviceId: String? = null,
    @Json(name = "fcm_token") val fcmToken: String? = null,
)

@JsonClass(generateAdapter = true)
data class RegisterRequest(
    @Json(name = "full_name") val fullName: String,
    val mobile: String,
    val password: String,
    val age: Int? = null,
    val gender: String? = null,
    val city: String? = null,
)

@JsonClass(generateAdapter = true)
data class OnboardingRequest(
    @Json(name = "full_name") val fullName: String,
    val age: Int,
    val gender: String,
    @Json(name = "theme_mode") val themeMode: String,
    @Json(name = "theme_color") val themeColor: String = "purple",
    @Json(name = "assistant_voice") val assistantVoice: String = "default_fa",
    @Json(name = "assistant_persona") val assistantPersona: String,
    @Json(name = "calendar_type") val calendarType: String = "jalali",
)

@JsonClass(generateAdapter = true)
data class ReminderDto(
    val id: Long,
    val uuid: String?,
    val title: String,
    val description: String?,
    val notes: String?,
    @Json(name = "due_at") val dueAt: String,
    val priority: String?,
    val color: String?,
    val icon: String?,
    val status: String?,
    @Json(name = "category_id") val categoryId: Long?,
    @Json(name = "location_name") val locationName: String?,
    @Json(name = "repeat_type") val repeatType: String?,
    val source: String?,
    val alerts: List<AlertDto>? = null,
)

@JsonClass(generateAdapter = true)
data class AlertDto(
    @Json(name = "offset_type") val offsetType: String?,
    @Json(name = "offset_value") val offsetValue: Int?
)

@JsonClass(generateAdapter = true)
data class ReminderRequest(
    val title: String,
    val description: String? = null,
    val notes: String? = null,
    @Json(name = "due_at") val dueAt: String,
    val priority: String = "medium",
    val color: String = "#7C4DFF",
    val icon: String = "alarm",
    @Json(name = "category_id") val categoryId: Long? = null,
    @Json(name = "location_name") val locationName: String? = null,
    @Json(name = "repeat_type") val repeatType: String = "none",
    val alerts: List<String> = listOf("at_time", "10m"),
    val source: String = "manual",
)

@JsonClass(generateAdapter = true)
data class DashboardDto(
    val counts: DashboardCountsDto?,
    val upcoming: List<ReminderDto>?
)

@JsonClass(generateAdapter = true)
data class DashboardCountsDto(
    val today: Int?,
    val tomorrow: Int?,
    val week: Int?,
    val overdue: Int?,
)

@JsonClass(generateAdapter = true)
data class AiChatRequest(
    val message: String,
    @Json(name = "conversation_id") val conversationId: Long? = null,
)

@JsonClass(generateAdapter = true)
data class AiChatData(
    @Json(name = "conversation_id") val conversationId: Long?,
    val reply: String?,
    @Json(name = "assistant_name") val assistantName: String?,
    @Json(name = "created_reminders") val createdReminders: List<ReminderDto>? = null,
    @Json(name = "updated_reminders") val updatedReminders: List<ReminderDto>? = null,
    @Json(name = "deleted_reminders") val deletedReminders: List<ReminderDto>? = null,
    @Json(name = "listed_reminders") val listedReminders: List<ReminderDto>? = null,
)

@JsonClass(generateAdapter = true)
data class ParseReminderRequest(val text: String)

@JsonClass(generateAdapter = true)
data class ActionRequest(
    val action: String,
    @Json(name = "snooze_minutes") val snoozeMinutes: Int? = null,
)

@JsonClass(generateAdapter = true)
data class RefreshRequest(@Json(name = "refresh_token") val refreshToken: String)

@JsonClass(generateAdapter = true)
data class RefreshData(
    val tokens: TokensDto,
)

@JsonClass(generateAdapter = true)
data class DeviceRequest(
    @Json(name = "device_id") val deviceId: String,
    @Json(name = "fcm_token") val fcmToken: String? = null,
)

@JsonClass(generateAdapter = true)
data class UnitData(val ok: Boolean? = null)

@JsonClass(generateAdapter = true)
data class AiDigestData(
    val period: String? = null,
    val summary: String? = null,
)

@JsonClass(generateAdapter = true)
data class AiGenericData(
    val reply: String? = null,
    val parsed: Map<String, String>? = null,
)

@JsonClass(generateAdapter = true)
data class VersionData(
    @Json(name = "update_available") val updateAvailable: Boolean? = null,
    @Json(name = "force_update") val forceUpdate: Boolean? = null,
)

@JsonClass(generateAdapter = true)
data class AdDto(
    val id: Long? = null,
    val title: String? = null,
    val type: String? = null,
    val content: String? = null,
    @Json(name = "image_url") val imageUrl: String? = null,
    @Json(name = "click_url") val clickUrl: String? = null,
    val placement: String? = null,
    val priority: Int? = null,
)

@JsonClass(generateAdapter = true)
data class AdEventRequest(
    @Json(name = "ad_id") val adId: Long,
    val event: String, // impression | click | reward
)

@JsonClass(generateAdapter = true)
data class BroadcastDto(
    val id: Long,
    val title: String?,
    val body: String?,
    @Json(name = "image_url") val imageUrl: String? = null,
    @Json(name = "sent_at") val sentAt: String? = null,
    @Json(name = "created_at") val createdAt: String? = null,
)
