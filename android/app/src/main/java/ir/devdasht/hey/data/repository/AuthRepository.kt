package ir.devdasht.hey.data.repository

import android.content.Context
import android.provider.Settings
import dagger.hilt.android.qualifiers.ApplicationContext
import ir.devdasht.hey.data.local.TokenStore
import ir.devdasht.hey.data.remote.api.HeyApi
import ir.devdasht.hey.data.remote.dto.DeviceRequest
import ir.devdasht.hey.data.remote.dto.LoginRequest
import ir.devdasht.hey.data.remote.dto.OnboardingRequest
import ir.devdasht.hey.data.remote.dto.RegisterRequest
import ir.devdasht.hey.data.remote.safeApiCall
import ir.devdasht.hey.service.DeviceRegistrar
import ir.devdasht.hey.service.FirebaseBootstrap
import javax.inject.Inject
import javax.inject.Singleton

data class AuthResult(
    val onboardingDone: Boolean,
    val userName: String,
)

@Singleton
class AuthRepository @Inject constructor(
    private val api: HeyApi,
    private val tokenStore: TokenStore,
    private val deviceRegistrar: DeviceRegistrar,
    private val firebaseBootstrap: FirebaseBootstrap,
    @ApplicationContext private val context: Context,
) {
    private fun deviceId(): String =
        Settings.Secure.getString(context.contentResolver, Settings.Secure.ANDROID_ID) ?: "unknown"

    suspend fun login(mobile: String, password: String): Result<AuthResult> = safeApiCall {
        val res = api.login(LoginRequest(mobile, password, deviceId()))
        require(res.success && res.data != null) { res.message ?: "خطا در ورود" }
        val data = res.data!!
        val onboardingDone = data.user.onboardingDone == true
        tokenStore.saveTokens(data.tokens.accessToken, data.tokens.refreshToken)
        tokenStore.saveProfileMeta(
            name = data.user.fullName,
            themeMode = data.user.settings?.themeMode ?: "system",
            themeColor = data.user.settings?.themeColor ?: "purple",
            onboardingDone = onboardingDone,
            persona = data.user.settings?.assistantPersona ?: "friendly"
        )
        runCatching {
            firebaseBootstrap.refreshTokenBlocking()
            deviceRegistrar.registerIfLoggedIn()
        }
        AuthResult(onboardingDone = onboardingDone, userName = data.user.fullName)
    }

    suspend fun register(
        fullName: String,
        mobile: String,
        password: String,
        age: Int?,
        gender: String?,
        city: String?
    ): Result<AuthResult> = safeApiCall {
        val res = api.register(RegisterRequest(fullName, mobile, password, age, gender, city))
        require(res.success && res.data != null) { res.message ?: "خطا در ثبت‌نام" }
        val data = res.data!!
        tokenStore.saveTokens(data.tokens.accessToken, data.tokens.refreshToken)
        tokenStore.saveProfileMeta(
            name = data.user.fullName,
            themeMode = "system",
            themeColor = "purple",
            onboardingDone = false,
            persona = "friendly"
        )
        AuthResult(onboardingDone = false, userName = data.user.fullName)
    }

    suspend fun onboarding(req: OnboardingRequest): Result<Unit> = safeApiCall {
        val res = api.onboarding(req)
        require(res.success) { res.message ?: "خطا" }
        tokenStore.saveProfileMeta(
            name = req.fullName,
            themeMode = req.themeMode,
            themeColor = req.themeColor,
            onboardingDone = true,
            persona = req.assistantPersona
        )
    }

    suspend fun logout() {
        tokenStore.clear()
    }
}
