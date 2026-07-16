package ir.devdasht.hey.core.widget

import android.app.PendingIntent
import android.appwidget.AppWidgetManager
import android.appwidget.AppWidgetProvider
import android.content.Context
import android.content.Intent
import android.widget.RemoteViews
import ir.devdasht.hey.MainActivity
import ir.devdasht.hey.R
import ir.devdasht.hey.core.calendar.CalendarType
import ir.devdasht.hey.core.calendar.PersianCalendar
import java.time.LocalDate

/**
 * ویجت هشدارهای امروز — داده از SharedPreferences همگام‌شده توسط اپ
 */
class TodayRemindersWidgetReceiver : AppWidgetProvider() {
    override fun onUpdate(
        context: Context,
        appWidgetManager: AppWidgetManager,
        appWidgetIds: IntArray
    ) {
        val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        val lines = prefs.getString(KEY_LINES, null)
        val jalaliToday = PersianCalendar.formatDisplay(LocalDate.now(), CalendarType.JALALI)
        val text = when {
            !lines.isNullOrBlank() -> lines
            else -> "هشداری برای امروز ثبت نشده\n$jalaliToday"
        }

        for (id in appWidgetIds) {
            val views = RemoteViews(context.packageName, R.layout.widget_today_placeholder)
            views.setTextViewText(R.id.widget_title, "هشدارهای امروز · $jalaliToday")
            views.setTextViewText(R.id.widget_list, text)
            val open = Intent(context, MainActivity::class.java)
            val pi = PendingIntent.getActivity(
                context, 0, open,
                PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
            )
            views.setOnClickPendingIntent(R.id.widget_root, pi)
            appWidgetManager.updateAppWidget(id, views)
        }
    }

    companion object {
        const val PREFS = "hey_widget"
        const val KEY_LINES = "today_lines"

        fun updateData(context: Context, titles: List<String>) {
            val text = if (titles.isEmpty()) {
                "هشداری برای امروز نیست 🌟"
            } else {
                titles.take(5).joinToString("\n") { "• $it" }
            }
            context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
                .edit().putString(KEY_LINES, text).apply()

            val intent = Intent(context, TodayRemindersWidgetReceiver::class.java).apply {
                action = AppWidgetManager.ACTION_APPWIDGET_UPDATE
            }
            val ids = AppWidgetManager.getInstance(context)
                .getAppWidgetIds(android.content.ComponentName(context, TodayRemindersWidgetReceiver::class.java))
            intent.putExtra(AppWidgetManager.EXTRA_APPWIDGET_IDS, ids)
            context.sendBroadcast(intent)
        }
    }
}
