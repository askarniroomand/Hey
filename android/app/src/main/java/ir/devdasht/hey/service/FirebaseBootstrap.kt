package ir.devdasht.hey.service

import android.content.Context
import android.util.Log
import com.google.firebase.FirebaseApp
import com.google.firebase.messaging.FirebaseMessaging
import dagger.hilt.android.qualifiers.ApplicationContext
import java.util.concurrent.CountDownLatch
import java.util.concurrent.TimeUnit
import javax.inject.Inject
import javax.inject.Singleton

/**
 * مقداردهی اختیاری Firebase.
 * اگر google-services.json نباشد، توکن FCM خالی می‌ماند و اعلان‌ها از مسیر polling می‌آیند.
 */
@Singleton
class FirebaseBootstrap @Inject constructor(
    @ApplicationContext private val context: Context
) {
    fun initSafely() {
        try {
            if (FirebaseApp.getApps(context).isEmpty()) {
                FirebaseApp.initializeApp(context)
            }
            FirebaseMessaging.getInstance().token
                .addOnSuccessListener { token ->
                    saveToken(token)
                    Log.d("HeyFCM", "token ready len=${token.length}")
                }
                .addOnFailureListener {
                    Log.w("HeyFCM", "token failed: ${it.message}")
                }
        } catch (e: Exception) {
            Log.w("HeyFCM", "Firebase not configured: ${e.message}")
        }
    }

    fun saveToken(token: String) {
        context.getSharedPreferences("hey_fcm", Context.MODE_PRIVATE)
            .edit().putString("token", token).apply()
    }

    fun currentToken(): String? =
        context.getSharedPreferences("hey_fcm", Context.MODE_PRIVATE).getString("token", null)

    /** تلاش کوتاه برای گرفتن توکن (blocking، روی IO صدا زده شود) */
    fun refreshTokenBlocking(timeoutSec: Long = 4): String? {
        return try {
            if (FirebaseApp.getApps(context).isEmpty()) {
                FirebaseApp.initializeApp(context)
            }
            val latch = CountDownLatch(1)
            var result: String? = currentToken()
            FirebaseMessaging.getInstance().token
                .addOnSuccessListener { t ->
                    saveToken(t)
                    result = t
                    latch.countDown()
                }
                .addOnFailureListener { latch.countDown() }
            latch.await(timeoutSec, TimeUnit.SECONDS)
            result
        } catch (_: Exception) {
            currentToken()
        }
    }
}
