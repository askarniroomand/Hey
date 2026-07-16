package ir.devdasht.hey.service

import android.content.Context
import android.provider.Settings
import android.util.Log
import dagger.hilt.android.qualifiers.ApplicationContext
import ir.devdasht.hey.data.local.TokenStore
import ir.devdasht.hey.data.remote.api.HeyApi
import ir.devdasht.hey.data.remote.dto.DeviceRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import javax.inject.Inject
import javax.inject.Singleton

/**
 * ثبت دستگاه + توکن FCM روی سرور (برای پوش ادمین).
 */
@Singleton
class DeviceRegistrar @Inject constructor(
    @ApplicationContext private val context: Context,
    private val api: HeyApi,
    private val tokenStore: TokenStore,
    private val firebaseBootstrap: FirebaseBootstrap,
) {
    fun deviceId(): String =
        Settings.Secure.getString(context.contentResolver, Settings.Secure.ANDROID_ID) ?: "unknown"

    suspend fun registerIfLoggedIn() = withContext(Dispatchers.IO) {
        val access = tokenStore.getAccessToken()
        if (access.isNullOrBlank()) return@withContext

        // تازه‌سازی توکن FCM در صورت امکان
        firebaseBootstrap.refreshTokenBlocking()

        val fcm = firebaseBootstrap.currentToken()
        runCatching {
            api.registerDevice(DeviceRequest(deviceId = deviceId(), fcmToken = fcm))
            Log.d("HeyDevice", "device registered fcm=${!fcm.isNullOrBlank()}")
        }.onFailure {
            Log.w("HeyDevice", "register failed: ${it.message}")
        }
    }
}
