package ir.devdasht.hey.presentation.ai

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import ir.devdasht.hey.core.alarm.AlarmScheduler
import ir.devdasht.hey.data.local.dao.ReminderDao
import ir.devdasht.hey.data.local.entity.ReminderEntity
import ir.devdasht.hey.data.remote.dto.ReminderDto
import ir.devdasht.hey.data.repository.AiRepository
import ir.devdasht.hey.data.repository.ReminderRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class ChatMessage(
    val role: String,
    val content: String,
    val reminders: List<ReminderDto> = emptyList(),
    val isTyping: Boolean = false,
)

data class AiUiState(
    val messages: List<ChatMessage> = listOf(
        ChatMessage(
            "assistant",
            "سلام! من DevDasht AI هستم 🌟\nهر چی بگی برات یادآوری ثبت، ویرایش یا حذف می‌کنم.\nمثلاً: «فردا ساعت ۵ برو دکتر»"
        )
    ),
    val conversationId: Long? = null,
    val loading: Boolean = false,
    val error: String? = null,
)

@HiltViewModel
class AiViewModel @Inject constructor(
    private val repo: AiRepository,
    private val reminderDao: ReminderDao,
    private val alarmScheduler: AlarmScheduler,
    private val reminderRepository: ReminderRepository,
) : ViewModel() {
    private val _state = MutableStateFlow(AiUiState())
    val state = _state.asStateFlow()

    fun send(text: String) {
        viewModelScope.launch {
            _state.update {
                it.copy(
                    messages = it.messages + ChatMessage("user", text) + ChatMessage(
                        role = "assistant",
                        content = "در حال نوشتن…",
                        isTyping = true
                    ),
                    loading = true,
                    error = null
                )
            }
            repo.chat(text, _state.value.conversationId)
                .onSuccess { data ->
                    val created = data.createdReminders.orEmpty()
                    val updated = data.updatedReminders.orEmpty()
                    val deleted = data.deletedReminders.orEmpty()

                    created.forEach { persistAndSchedule(it) }
                    updated.forEach { persistAndSchedule(it) }
                    deleted.forEach { r ->
                        alarmScheduler.cancel(r.id)
                        reminderDao.delete(r.id)
                    }
                    runCatching { reminderRepository.refresh() }

                    val cards = created + updated
                    _state.update { st ->
                        val withoutTyping = st.messages.filterNot { it.isTyping }
                        st.copy(
                            loading = false,
                            conversationId = data.conversationId ?: st.conversationId,
                            messages = withoutTyping + ChatMessage(
                                role = "assistant",
                                content = data.reply ?: "...",
                                reminders = cards
                            )
                        )
                    }
                }
                .onFailure { e ->
                    _state.update { st ->
                        st.copy(
                            loading = false,
                            error = e.message,
                            messages = st.messages.filterNot { it.isTyping } + ChatMessage(
                                "assistant",
                                "متأسفم، الان نتونستم جواب بدم. دوباره امتحان کن."
                            )
                        )
                    }
                }
        }
    }

    fun digest(period: String) {
        viewModelScope.launch {
            _state.update {
                it.copy(
                    loading = true,
                    error = null,
                    messages = it.messages + ChatMessage(
                        "assistant",
                        "در حال نوشتن…",
                        isTyping = true
                    )
                )
            }
            repo.digestSummary(period)
                .onSuccess { summary ->
                    _state.update { st ->
                        st.copy(
                            loading = false,
                            messages = st.messages.filterNot { it.isTyping } +
                                ChatMessage("assistant", summary)
                        )
                    }
                }
                .onFailure { e ->
                    _state.update { st ->
                        st.copy(
                            loading = false,
                            error = e.message,
                            messages = st.messages.filterNot { it.isTyping }
                        )
                    }
                }
        }
    }

    fun analyze() {
        send("لطفاً رفتار و عادت‌های فراموشی من را تحلیل کن و پیشنهاد بده.")
    }

    private suspend fun persistAndSchedule(r: ReminderDto) {
        val entity = ReminderEntity(
            id = r.id,
            uuid = r.uuid ?: r.id.toString(),
            title = r.title,
            description = r.description,
            notes = r.notes,
            dueAt = r.dueAt,
            priority = r.priority ?: "medium",
            color = r.color ?: "#7C4DFF",
            icon = r.icon ?: "alarm",
            status = r.status ?: "pending",
            categoryId = r.categoryId,
            locationName = r.locationName,
            repeatType = r.repeatType ?: "none",
            source = r.source ?: "ai",
            updatedAt = r.dueAt,
            pendingSync = false
        )
        reminderDao.upsert(entity)
        if (entity.status == "pending" || entity.status == "snoozed") {
            val offsets = r.alerts.orEmpty().mapNotNull { alert ->
                when (alert.offsetType) {
                    "at_time" -> 0
                    "minutes" -> alert.offsetValue
                    "hours" -> alert.offsetValue?.times(60)
                    "days" -> alert.offsetValue?.times(1440)
                    "weeks" -> alert.offsetValue?.times(10080)
                    else -> null
                }
            }.ifEmpty { listOf(0, 10) }
            alarmScheduler.cancel(entity.id)
            alarmScheduler.schedule(entity, offsets)
        } else {
            alarmScheduler.cancel(entity.id)
        }
    }
}
