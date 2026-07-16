package ir.devdasht.hey.core.alarm

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import dagger.hilt.android.qualifiers.ApplicationContext
import ir.devdasht.hey.data.local.entity.ReminderEntity
import java.time.Instant
import java.time.LocalDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class AlarmScheduler @Inject constructor(
    @ApplicationContext private val context: Context
) {
    private val am = context.getSystemService(Context.ALARM_SERVICE) as AlarmManager

    fun schedule(reminder: ReminderEntity, alertOffsetsMinutes: List<Int> = listOf(0)) {
        val dueAt = parseDue(reminder.dueAt) ?: return
        val offsets = alertOffsetsMinutes.ifEmpty { listOf(0) }.distinct()
        offsets.forEachIndexed { index, minutesBefore ->
            val triggerAt = dueAt - minutesBefore * 60_000L
            if (triggerAt <= System.currentTimeMillis()) return@forEachIndexed
            val code = requestCode(reminder.id, index)
            scheduleAt(
                reminderId = reminder.id,
                title = reminder.title,
                description = reminder.description,
                triggerAtMillis = triggerAt,
                attempt = 0,
                requestCode = code
            )
        }
    }

    /**
     * اگر کاربر پاسخ ندهد، دوباره هشدار بده.
     * attempt: 0 = اصلی، 1..MAX_REALERT
     */
    fun scheduleReAlert(
        reminderId: Long,
        title: String,
        description: String?,
        delayMinutes: Int = REALERT_DELAY_MIN,
        attempt: Int
    ) {
        if (attempt > MAX_REALERT) return
        val triggerAt = System.currentTimeMillis() + delayMinutes * 60_000L
        val code = requestCode(reminderId, 50 + attempt)
        scheduleAt(reminderId, title, description, triggerAt, attempt, code)
    }

    fun cancel(id: Long) {
        for (i in 0..60) {
            val intent = Intent(context, AlarmReceiver::class.java).apply { action = ACTION_REMINDER }
            val pi = PendingIntent.getBroadcast(
                context,
                requestCode(id, i),
                intent,
                PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
            )
            am.cancel(pi)
        }
    }

    private fun requestCode(reminderId: Long, slot: Int): Int {
        return ((reminderId % 100000).toInt() * 100) + slot
    }

    private fun scheduleAt(
        reminderId: Long,
        title: String,
        description: String?,
        triggerAtMillis: Long,
        attempt: Int,
        requestCode: Int
    ) {
        val intent = Intent(context, AlarmReceiver::class.java).apply {
            action = ACTION_REMINDER
            putExtra(EXTRA_ID, reminderId)
            putExtra(EXTRA_TITLE, title)
            putExtra(EXTRA_DESC, description)
            putExtra(EXTRA_ATTEMPT, attempt)
        }
        val pi = PendingIntent.getBroadcast(
            context,
            requestCode,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                am.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMillis, pi)
            } else {
                am.setExact(AlarmManager.RTC_WAKEUP, triggerAtMillis, pi)
            }
        } catch (_: SecurityException) {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMillis, pi)
            }
        }
    }

    private fun parseDue(dueAt: String): Long? = try {
        val cleaned = dueAt.replace('T', ' ').take(19)
        val ldt = LocalDateTime.parse(cleaned, DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))
        ldt.atZone(ZoneId.of("Asia/Tehran")).toInstant().toEpochMilli()
    } catch (_: Exception) {
        try {
            Instant.parse(dueAt).toEpochMilli()
        } catch (_: Exception) {
            null
        }
    }

    companion object {
        const val ACTION_REMINDER = "ir.devdasht.hey.ACTION_REMINDER"
        const val EXTRA_ID = "reminder_id"
        const val EXTRA_TITLE = "title"
        const val EXTRA_DESC = "description"
        const val EXTRA_ATTEMPT = "attempt"
        const val REALERT_DELAY_MIN = 5
        const val MAX_REALERT = 3

        /** تبدیل preset سرور به دقیقه قبل از due */
        fun presetToMinutes(preset: String): Int? = when (preset) {
            "at_time" -> 0
            "5m" -> 5
            "10m" -> 10
            "30m" -> 30
            "1h" -> 60
            "3h" -> 180
            "1d" -> 1440
            "1w" -> 10080
            else -> null
        }

        /** نوبت بعدی برای هشدار تکراری */
        fun nextDueString(dueAt: String, repeatType: String): String? {
            return try {
                val cleaned = dueAt.replace('T', ' ').take(19)
                var ldt = LocalDateTime.parse(cleaned, DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))
                val now = LocalDateTime.now(ZoneId.of("Asia/Tehran"))
                var guard = 0
                do {
                    ldt = when (repeatType) {
                        "weekly" -> ldt.plusWeeks(1)
                        "monthly" -> ldt.plusMonths(1)
                        "yearly" -> ldt.plusYears(1)
                        "daily", "custom" -> ldt.plusDays(1)
                        else -> return null
                    }
                    guard++
                } while (!ldt.isAfter(now) && guard < 400)
                ldt.format(DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))
            } catch (_: Exception) {
                null
            }
        }

        fun repeatLabelFa(type: String): String = when (type) {
            "daily" -> "هر روز"
            "weekly" -> "هر هفته"
            "monthly" -> "هر ماه"
            "yearly" -> "هر سال"
            "custom" -> "تکراری"
            else -> ""
        }
    }
}
