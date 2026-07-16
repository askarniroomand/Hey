package ir.devdasht.hey.service.workers

import android.content.Context
import androidx.hilt.work.HiltWorker
import androidx.work.CoroutineWorker
import androidx.work.ExistingWorkPolicy
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import dagger.assisted.Assisted
import dagger.assisted.AssistedInject
import ir.devdasht.hey.data.repository.ReminderRepository

@HiltWorker
class SyncPendingRemindersWorker @AssistedInject constructor(
    @Assisted context: Context,
    @Assisted params: WorkerParameters,
    private val repo: ReminderRepository,
) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        return try {
            repo.syncPending()
            Result.success()
        } catch (_: Exception) {
            Result.retry()
        }
    }

    companion object {
        private const val UNIQUE = "sync_pending_reminders"

        fun enqueue(context: Context) {
            val req = OneTimeWorkRequestBuilder<SyncPendingRemindersWorker>().build()
            WorkManager.getInstance(context)
                .enqueueUniqueWork(UNIQUE, ExistingWorkPolicy.KEEP, req)
        }
    }
}
