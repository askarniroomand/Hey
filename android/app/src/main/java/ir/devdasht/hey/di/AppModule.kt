package ir.devdasht.hey.di

import android.content.Context
import androidx.room.Room
import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import dagger.Module
import dagger.Provides
import dagger.hilt.InstallIn
import dagger.hilt.android.qualifiers.ApplicationContext
import dagger.hilt.components.SingletonComponent
import ir.devdasht.hey.BuildConfig
import ir.devdasht.hey.data.local.TokenStore
import ir.devdasht.hey.data.local.db.HeyDatabase
import ir.devdasht.hey.data.remote.api.HeyApi
import ir.devdasht.hey.data.remote.dto.ApiResponse
import ir.devdasht.hey.data.remote.dto.RefreshData
import ir.devdasht.hey.data.remote.dto.RefreshRequest
import kotlinx.coroutines.runBlocking
import okhttp3.Authenticator
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import okhttp3.Response
import okhttp3.Route
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory
import java.util.concurrent.TimeUnit
import javax.inject.Singleton

@Module
@InstallIn(SingletonComponent::class)
object AppModule {

    @Provides @Singleton
    fun provideMoshi(): Moshi = Moshi.Builder()
        .add(KotlinJsonAdapterFactory())
        .build()

    @Provides @Singleton
    fun provideDb(@ApplicationContext context: Context): HeyDatabase =
        Room.databaseBuilder(context, HeyDatabase::class.java, "hey.db")
            .fallbackToDestructiveMigration()
            .build()

    @Provides fun provideReminderDao(db: HeyDatabase) = db.reminderDao()

    @Provides @Singleton
    fun provideOkHttp(tokenStore: TokenStore, moshi: Moshi): OkHttpClient {
        val refreshLock = Any()

        val authInterceptor = Interceptor { chain ->
            val token = runBlocking { tokenStore.getAccessToken() }
            val original = chain.request()
            val req = original.newBuilder()
                .header("Accept", "application/json")
                .header("Content-Type", "application/json")
                .header("X-Platform", "android")
                .header("X-App-Version", BuildConfig.VERSION_NAME)
                .header("User-Agent", "Hey-Android/${BuildConfig.VERSION_NAME}")
                .apply {
                    if (!token.isNullOrBlank()) header("Authorization", "Bearer $token")
                }
                .build()
            chain.proceed(req)
        }

        val authenticator = Authenticator { _: Route?, response: Response ->
            // فقط برای 401
            if (response.code != 401) return@Authenticator null

            val path = response.request.url.encodedPath
            if (path.contains("auth/login") ||
                path.contains("auth/register") ||
                path.contains("auth/refresh")
            ) {
                return@Authenticator null
            }

            // جلوگیری از حلقه بی‌نهایت
            if (responseCount(response) >= 2) {
                runBlocking { tokenStore.clear() }
                return@Authenticator null
            }

            synchronized(refreshLock) {
                val failedAccess = response.request.header("Authorization")
                    ?.removePrefix("Bearer")
                    ?.trim()
                val latestAccess = runBlocking { tokenStore.getAccessToken() }

                // اگر thread دیگری قبلاً refresh کرده
                if (!latestAccess.isNullOrBlank() && latestAccess != failedAccess) {
                    return@synchronized response.request.newBuilder()
                        .header("Authorization", "Bearer $latestAccess")
                        .build()
                }

                val refreshToken = runBlocking { tokenStore.getRefreshToken() }
                if (refreshToken.isNullOrBlank()) {
                    runBlocking { tokenStore.clear() }
                    return@synchronized null
                }

                val tokens = refreshTokensSync(refreshToken, moshi)
                if (tokens == null) {
                    runBlocking { tokenStore.clear() }
                    return@synchronized null
                }

                runBlocking {
                    tokenStore.saveTokens(tokens.accessToken, tokens.refreshToken)
                }

                response.request.newBuilder()
                    .header("Authorization", "Bearer ${tokens.accessToken}")
                    .build()
            }
        }

        val builder = OkHttpClient.Builder()
            .addInterceptor(authInterceptor)
            .authenticator(authenticator)
            .connectTimeout(30, TimeUnit.SECONDS)
            .readTimeout(60, TimeUnit.SECONDS)

        // فقط در debug — در release لاگ شبکه خاموش (امنیت + کمتر مشکوک به Play Protect)
        if (BuildConfig.DEBUG) {
            val log = HttpLoggingInterceptor().apply {
                level = HttpLoggingInterceptor.Level.BODY
            }
            builder.addInterceptor(log)
        }

        return builder.build()
    }

    /** کلاینت جدا بدون Authenticator تا deadlock نشود */
    private fun refreshTokensSync(
        refreshToken: String,
        moshi: Moshi,
    ): ir.devdasht.hey.data.remote.dto.TokensDto? {
        return try {
            val client = OkHttpClient.Builder()
                .connectTimeout(20, TimeUnit.SECONDS)
                .readTimeout(20, TimeUnit.SECONDS)
                .build()

            val bodyJson = moshi.adapter(RefreshRequest::class.java)
                .toJson(RefreshRequest(refreshToken))
            val req = Request.Builder()
                .url(BuildConfig.BASE_URL.trimEnd('/') + "/v1/auth/refresh")
                .post(bodyJson.toRequestBody("application/json; charset=utf-8".toMediaType()))
                .header("Accept", "application/json")
                .header("Content-Type", "application/json")
                .header("X-Platform", "android")
                .build()

            client.newCall(req).execute().use { res ->
                if (!res.isSuccessful) return null
                val raw = res.body?.string() ?: return null
                val type = com.squareup.moshi.Types.newParameterizedType(
                    ApiResponse::class.java,
                    RefreshData::class.java
                )
                val parsed = moshi.adapter<ApiResponse<RefreshData>>(type).fromJson(raw)
                if (parsed?.success == true && parsed.data?.tokens != null) {
                    parsed.data.tokens
                } else {
                    null
                }
            }
        } catch (_: Exception) {
            null
        }
    }

    private fun responseCount(response: Response): Int {
        var result = 1
        var prior = response.priorResponse
        while (prior != null) {
            result++
            prior = prior.priorResponse
        }
        return result
    }

    @Provides @Singleton
    fun provideApi(client: OkHttpClient, moshi: Moshi): HeyApi =
        Retrofit.Builder()
            .baseUrl(BuildConfig.BASE_URL)
            .client(client)
            .addConverterFactory(
                MoshiConverterFactory.create(moshi).asLenient().withNullSerialization()
            )
            .build()
            .create(HeyApi::class.java)
}
