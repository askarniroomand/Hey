package ir.devdasht.hey

import android.app.Application
import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import androidx.hilt.work.HiltWorkerFactory
import androidx.work.Configuration
import dagger.hilt.android.HiltAndroidApp
import ir.devdasht.hey.service.FirebaseBootstrap
import javax.inject.Inject

@HiltAndroidApp
class HeyApp : Application(), Configuration.Provider {

    @Inject lateinit var workerFactory: HiltWorkerFactory
    @Inject lateinit var firebaseBootstrap: FirebaseBootstrap

    override fun onCreate() {
        super.onCreate()
        createChannels()
        // Hilt injects @Inject fields on Application before onCreate
        runCatching { firebaseBootstrap.initSafely() }
    }

    private fun createChannels() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val nm = getSystemService(NotificationManager::class.java)
            nm.createNotificationChannel(
                NotificationChannel(
                    CHANNEL_REMINDERS,
                    "هشدارها",
                    NotificationManager.IMPORTANCE_HIGH
                ).apply {
                    description = "اعلان و آلارم هشدارهای Hey"
                    enableVibration(true)
                }
            )
            nm.createNotificationChannel(
                NotificationChannel(
                    CHANNEL_GENERAL,
                    "عمومی",
                    NotificationManager.IMPORTANCE_DEFAULT
                )
            )
            nm.createNotificationChannel(
                NotificationChannel(
                    CHANNEL_ADMIN,
                    "اعلان‌های مدیریت",
                    NotificationManager.IMPORTANCE_HIGH
                ).apply {
                    description = "پیام‌ها و اعلان‌های ارسالی از پنل مدیریت"
                    enableVibration(true)
                    setShowBadge(true)
                    enableLights(true)
                }
            )
        }
    }

    override val workManagerConfiguration: Configuration
        get() = Configuration.Builder()
            .setWorkerFactory(workerFactory)
            .build()

    companion object {
        const val CHANNEL_REMINDERS = "hey_reminders"
        const val CHANNEL_GENERAL = "hey_general"
        const val CHANNEL_ADMIN = "hey_admin_push"
    }
}
