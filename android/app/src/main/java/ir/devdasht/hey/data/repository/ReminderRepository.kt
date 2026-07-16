package ir.devdasht.hey.data.repository

import ir.devdasht.hey.core.alarm.AlarmScheduler
import ir.devdasht.hey.data.local.dao.ReminderDao
import ir.devdasht.hey.data.local.entity.ReminderEntity
import ir.devdasht.hey.data.remote.api.HeyApi
import ir.devdasht.hey.data.remote.dto.ActionRequest
import ir.devdasht.hey.data.remote.dto.ReminderDto
import ir.devdasht.hey.data.remote.dto.ReminderRequest
import ir.devdasht.hey.data.remote.safeApiCall
import kotlinx.coroutines.flow.Flow
import java.time.LocalDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.UUID
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class ReminderRepository @Inject constructor(
    private val api: HeyApi,
    private val dao: ReminderDao,
    private val alarmScheduler: AlarmScheduler,
) {
    fun observeAll(): Flow<List<ReminderEntity>> = dao.observeAll()
    fun observeToday(): Flow<List<ReminderEntity>> = dao.observeToday()

    suspend fun refresh(): Result<Unit> = safeApiCall {
        val res = api.reminders(perPage = 100)
        require(res.success) { res.message ?: "خطا در دریافت هشدارها" }
        // keep local pending offline rows (negative ids)
        val pending = dao.pendingSync().filter { it.id < 0 }
        val list = res.data.orEmpty().map { it.toEntity() }
        dao.upsertAll(list)
        pending.forEach { dao.upsert(it) }
        (list + pending)
            .filter { it.status == "pending" || it.status == "snoozed" }
            .forEach { alarmScheduler.schedule(it, listOf(0, 10)) }
        syncPending()
    }

    suspend fun getLocal(id: Long) = dao.getById(id)

    /**
     * Offline-first: همیشه اول محلی ذخیره + آلارم، بعد در صورت آنلاین بودن sync.
     */
    suspend fun create(req: ReminderRequest): Result<ReminderEntity> {
        val localId = nextLocalId()
        val uuid = UUID.randomUUID().toString()
        val now = nowTehran()
        val local = ReminderEntity(
            id = localId,
            uuid = uuid,
            title = req.title,
            description = req.description,
            notes = req.notes,
            dueAt = req.dueAt,
            priority = req.priority,
            color = req.color,
            icon = req.icon,
            status = "pending",
            categoryId = req.categoryId,
            locationName = req.locationName,
            repeatType = req.repeatType,
            source = req.source,
            updatedAt = now,
            pendingSync = true,
        )
        dao.upsert(local)
        val offsets = req.alerts.mapNotNull { AlarmScheduler.presetToMinutes(it) }.ifEmpty { listOf(0) }
        alarmScheduler.schedule(local, offsets)

        // try server in background of this call
        val remote = runCatching {
            val res = api.createReminder(req)
            require(res.success && res.data != null) { res.message ?: "خطا در ذخیره هشدار" }
            res.data!!.toEntity()
        }.getOrNull()

        if (remote != null) {
            alarmScheduler.cancel(localId)
            dao.delete(localId)
            dao.upsert(remote)
            alarmScheduler.schedule(remote, offsets)
            return Result.success(remote)
        }
        return Result.success(local)
    }

    suspend fun update(id: Long, req: ReminderRequest): Result<ReminderEntity> {
        val existing = dao.getById(id)
        val now = nowTehran()
        val local = (existing ?: ReminderEntity(
            id = id,
            uuid = UUID.randomUUID().toString(),
            title = req.title,
            description = req.description,
            notes = req.notes,
            dueAt = req.dueAt,
            priority = req.priority,
            color = req.color,
            icon = req.icon,
            status = "pending",
            categoryId = req.categoryId,
            locationName = req.locationName,
            repeatType = req.repeatType,
            source = req.source,
            updatedAt = now,
            pendingSync = true,
        )).copy(
            title = req.title,
            description = req.description,
            notes = req.notes,
            dueAt = req.dueAt,
            priority = req.priority,
            color = req.color,
            icon = req.icon,
            categoryId = req.categoryId,
            locationName = req.locationName,
            repeatType = req.repeatType,
            updatedAt = now,
            pendingSync = id < 0 || existing?.pendingSync == true,
        )
        dao.upsert(local)
        val offsets = req.alerts.mapNotNull { AlarmScheduler.presetToMinutes(it) }.ifEmpty { listOf(0) }
        alarmScheduler.cancel(id)
        alarmScheduler.schedule(local, offsets)

        if (id > 0) {
            val remote = runCatching {
                val res = api.updateReminder(id, req)
                require(res.success && res.data != null) { res.message ?: "خطا در به‌روزرسانی" }
                res.data!!.toEntity()
            }.getOrNull()
            if (remote != null) {
                dao.upsert(remote)
                alarmScheduler.cancel(id)
                alarmScheduler.schedule(remote, offsets)
                return Result.success(remote)
            }
            // mark pending for later sync
            dao.upsert(local.copy(pendingSync = true))
        }
        return Result.success(local.copy(pendingSync = true))
    }

    suspend fun delete(id: Long): Result<Unit> {
        alarmScheduler.cancel(id)
        val existing = dao.getById(id)
        if (id < 0 || existing?.pendingSync == true) {
            dao.delete(id)
            return Result.success(Unit)
        }
        dao.delete(id)
        runCatching {
            val res = api.deleteReminder(id)
            require(res.success) { res.message ?: "خطا در حذف" }
        }
        return Result.success(Unit)
    }

    suspend fun action(id: Long, action: String, snoozeMin: Int? = null): Result<Unit> = safeApiCall {
        val local = dao.getById(id)
        // اگر آفلاین و تکراری: نوبت بعد را محلی جلو ببر
        if (action == "done" && local != null && local.repeatType != "none" && local.repeatType.isNotBlank()) {
            val next = AlarmScheduler.nextDueString(local.dueAt, local.repeatType)
            if (next != null) {
                val advanced = local.copy(dueAt = next, status = "pending", pendingSync = local.id > 0)
                dao.upsert(advanced)
                alarmScheduler.cancel(id)
                alarmScheduler.schedule(advanced, listOf(0, 10))
            }
        }

        val res = runCatching {
            api.reminderAction(id, ActionRequest(action, snoozeMin))
        }.getOrNull()

        if (res != null && res.success && res.data != null) {
            val entity = res.data!!.toEntity()
            dao.upsert(entity)
            alarmScheduler.cancel(id)
            if (entity.status == "pending" || entity.status == "snoozed") {
                alarmScheduler.schedule(entity, listOf(0, 10))
            }
        } else if (action == "done" && (local == null || local.repeatType == "none")) {
            alarmScheduler.cancel(id)
            local?.let { dao.upsert(it.copy(status = "done")) }
        } else if (action == "snooze" && local != null) {
            // fallback local snooze
            alarmScheduler.cancel(id)
            val trigger = System.currentTimeMillis() + (snoozeMin ?: 10) * 60_000L
            // schedule via temporary due: keep entity, reschedule at delay via scheduleReAlert pattern
            alarmScheduler.scheduleReAlert(id, local.title, local.description, snoozeMin ?: 10, 0)
            dao.upsert(local.copy(status = "snoozed"))
        }
    }

    suspend fun dashboard() = safeApiCall {
        val res = api.dashboard()
        require(res.success && res.data != null) { res.message ?: "خطا در داشبورد" }
        res.data!!
    }

    /** همگام‌سازی ردیف‌های offline (id منفی یا pendingSync) */
    suspend fun syncPending() {
        val pending = dao.pendingSync()
        for (item in pending) {
            if (item.id < 0) {
                val req = ReminderRequest(
                    title = item.title,
                    description = item.description,
                    notes = item.notes,
                    dueAt = item.dueAt,
                    priority = item.priority,
                    color = item.color,
                    icon = item.icon,
                    categoryId = item.categoryId,
                    locationName = item.locationName,
                    repeatType = item.repeatType,
                    source = item.source,
                )
                runCatching {
                    val res = api.createReminder(req)
                    if (res.success && res.data != null) {
                        val remote = res.data!!.toEntity()
                        alarmScheduler.cancel(item.id)
                        dao.delete(item.id)
                        dao.upsert(remote)
                        alarmScheduler.schedule(remote, listOf(0, 10))
                    }
                }
            } else {
                val req = ReminderRequest(
                    title = item.title,
                    description = item.description,
                    notes = item.notes,
                    dueAt = item.dueAt,
                    priority = item.priority,
                    color = item.color,
                    icon = item.icon,
                    categoryId = item.categoryId,
                    locationName = item.locationName,
                    repeatType = item.repeatType,
                    source = item.source,
                )
                runCatching {
                    val res = api.updateReminder(item.id, req)
                    if (res.success && res.data != null) {
                        dao.upsert(res.data!!.toEntity())
                    }
                }
            }
        }
    }

    private suspend fun nextLocalId(): Long {
        val minId = dao.minId() ?: 0L
        return if (minId < 0) minId - 1 else -1L
    }

    private fun nowTehran(): String =
        LocalDateTime.now(ZoneId.of("Asia/Tehran"))
            .format(DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))

    private fun ReminderDto.toEntity() = ReminderEntity(
        id = id,
        uuid = uuid ?: id.toString(),
        title = title,
        description = description,
        notes = notes,
        dueAt = dueAt,
        priority = priority ?: "medium",
        color = color ?: "#7C4DFF",
        icon = icon ?: "alarm",
        status = status ?: "pending",
        categoryId = categoryId,
        locationName = locationName,
        repeatType = repeatType ?: "none",
        source = source ?: "manual",
        updatedAt = dueAt,
        pendingSync = false
    )
}
