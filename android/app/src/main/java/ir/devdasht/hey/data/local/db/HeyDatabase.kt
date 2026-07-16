package ir.devdasht.hey.data.local.db

import androidx.room.Database
import androidx.room.RoomDatabase
import ir.devdasht.hey.data.local.dao.ReminderDao
import ir.devdasht.hey.data.local.entity.ReminderEntity

@Database(
    entities = [ReminderEntity::class],
    version = 1,
    exportSchema = false
)
abstract class HeyDatabase : RoomDatabase() {
    abstract fun reminderDao(): ReminderDao
}
