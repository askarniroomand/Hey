package ir.devdasht.hey.service.workers

import android.content.Context
import androidx.hilt.work.HiltWorker
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import dagger.assisted.Assisted
import dagger.assisted.AssistedInject
import ir.devdasht.hey.core.alarm.AlarmScheduler
import ir.devdasht.hey.data.local.dao.ReminderDao
import kotlinx.coroutines.flow.first

@HiltWorker
class RescheduleAlarmsWorker @AssistedInject constructor(
    @Assisted context: Context,
    @Assisted params: WorkerParameters,
    private val dao: ReminderDao,
    private val scheduler: AlarmScheduler,
) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        val all = dao.observeAll().first()
        all.filter { it.status == "pending" || it.status == "snoozed" }
            .forEach { scheduler.schedule(it) }
        return Result.success()
    }
}
