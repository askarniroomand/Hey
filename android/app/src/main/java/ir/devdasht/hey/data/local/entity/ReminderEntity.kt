package ir.devdasht.hey.data.local.entity

import androidx.room.Entity
import androidx.room.PrimaryKey

@Entity(tableName = "reminders")
data class ReminderEntity(
    @PrimaryKey val id: Long,
    val uuid: String,
    val title: String,
    val description: String?,
    val notes: String?,
    val dueAt: String,
    val priority: String,
    val color: String,
    val icon: String,
    val status: String,
    val categoryId: Long?,
    val locationName: String?,
    val repeatType: String,
    val source: String,
    val updatedAt: String,
    val pendingSync: Boolean = false,
)
