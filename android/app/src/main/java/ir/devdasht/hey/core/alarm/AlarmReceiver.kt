package ir.devdasht.hey.core.alarm

import android.app.NotificationManager
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import androidx.core.app.NotificationCompat
import ir.devdasht.hey.HeyApp
import ir.devdasht.hey.R
import ir.devdasht.hey.presentation.alarmui.FullScreenAlarmActivity

class AlarmReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent?) {
        if (intent?.action != AlarmScheduler.ACTION_REMINDER) return
        val id = intent.getLongExtra(AlarmScheduler.EXTRA_ID, -1L)
        val title = intent.getStringExtra(AlarmScheduler.EXTRA_TITLE) ?: "هشدار"
        val desc = intent.getStringExtra(AlarmScheduler.EXTRA_DESC)
        val attempt = intent.getIntExtra(AlarmScheduler.EXTRA_ATTEMPT, 0)

        val full = Intent(context, FullScreenAlarmActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_NO_USER_ACTION
            putExtra(AlarmScheduler.EXTRA_ID, id)
            putExtra(AlarmScheduler.EXTRA_TITLE, title)
            putExtra(AlarmScheduler.EXTRA_DESC, desc)
            putExtra(AlarmScheduler.EXTRA_ATTEMPT, attempt)
        }

        // Full-screen intent notification (works better on locked screens / OEM restrictions)
        val fullPi = PendingIntent.getActivity(
            context,
            (id.toInt() + attempt * 31),
            full,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val notif = NotificationCompat.Builder(context, HeyApp.CHANNEL_REMINDERS)
            .setSmallIcon(R.drawable.ic_notification_logo)
            .setContentTitle(if (attempt > 0) "یادآوری مجدد: $title" else title)
            .setContentText(desc ?: "زمان هشدار فرا رسیده")
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setCategory(NotificationCompat.CATEGORY_ALARM)
            .setFullScreenIntent(fullPi, true)
            .setContentIntent(fullPi)
            .setAutoCancel(true)
            .setOngoing(true)
            .build()

        val nm = context.getSystemService(NotificationManager::class.java)
        nm.notify((id * 10 + attempt).toInt(), notif)

        try {
            context.startActivity(full)
        } catch (_: Exception) {
            // full-screen intent notification will still fire
        }
    }
}
