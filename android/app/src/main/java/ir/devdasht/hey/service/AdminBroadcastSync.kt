package ir.devdasht.hey.service

import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.media.RingtoneManager
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import dagger.hilt.android.qualifiers.ApplicationContext
import ir.devdasht.hey.HeyApp
import ir.devdasht.hey.MainActivity
import ir.devdasht.hey.R
import ir.devdasht.hey.data.local.TokenStore
import ir.devdasht.hey.data.remote.api.HeyApi
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import javax.inject.Inject
import javax.inject.Singleton

/**
 * پول کردن اعلان‌های پنل مدیریت و نمایش نوتیف محلی
 * (کار می‌کند حتی بدون FCM_SERVER_KEY).
 */
@Singleton
class AdminBroadcastSync @Inject constructor(
    @ApplicationContext private val context: Context,
    private val api: HeyApi,
    private val tokenStore: TokenStore,
) {
    private val prefs = context.getSharedPreferences("hey_broadcasts", Context.MODE_PRIVATE)

    suspend fun sync() = withContext(Dispatchers.IO) {
        if (tokenStore.getAccessToken().isNullOrBlank()) return@withContext

        val lastId = prefs.getLong("last_id", 0L)
        val res = runCatching { api.broadcasts(lastId) }.getOrNull() ?: return@withContext
        if (!res.success) return@withContext
        val list = res.data.orEmpty()
        if (list.isEmpty()) return@withContext

        val seeded = prefs.getBoolean("seeded", false)
        // اولین همگام‌سازی: فقط خط مبنا بگذار (بدون اسپم اعلان‌های قدیمی)
        if (!seeded) {
            val maxId = list.maxOf { it.id }
            prefs.edit().putLong("last_id", maxId).putBoolean("seeded", true).apply()
            return@withContext
        }

        var maxSeen = lastId
        for (item in list) {
            if (item.id <= lastId) continue
            show(item.title ?: "Hey", item.body.orEmpty(), item.id)
            if (item.id > maxSeen) maxSeen = item.id
        }
        if (maxSeen > lastId) {
            prefs.edit().putLong("last_id", maxSeen).apply()
        }
    }

    private fun show(title: String, body: String, id: Long) {
        val intent = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra("from_admin_broadcast", true)
            putExtra("notification_id", id.toString())
        }
        val pi = PendingIntent.getActivity(
            context,
            id.toInt(),
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val sound = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
        val notif = NotificationCompat.Builder(context, HeyApp.CHANNEL_ADMIN)
            .setSmallIcon(R.drawable.ic_notification_logo)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setAutoCancel(true)
            .setContentIntent(pi)
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setCategory(NotificationCompat.CATEGORY_MESSAGE)
            .setDefaults(NotificationCompat.DEFAULT_ALL)
            .setSound(sound)
            .setVibrate(longArrayOf(0, 250, 120, 250))
            .build()
        try {
            NotificationManagerCompat.from(context).notify(200_000 + (id % 50_000).toInt(), notif)
        } catch (_: SecurityException) {
        }
    }
}
