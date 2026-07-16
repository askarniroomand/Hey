package ir.devdasht.hey.presentation.reminder

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import ir.devdasht.hey.data.local.entity.ReminderEntity
import ir.devdasht.hey.data.remote.dto.ReminderRequest
import ir.devdasht.hey.data.repository.ReminderRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class EditState(
    val loading: Boolean = false,
    val error: String? = null,
    val saved: Boolean = false
)

@HiltViewModel
class ReminderViewModel @Inject constructor(
    private val repo: ReminderRepository
) : ViewModel() {
    val items = repo.observeAll().stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())
    private val _edit = MutableStateFlow(EditState())
    val editState = _edit.asStateFlow()

    fun refresh() {
        viewModelScope.launch { repo.refresh() }
    }

    suspend fun load(id: Long): ReminderEntity? = repo.getLocal(id)

    fun create(req: ReminderRequest) {
        viewModelScope.launch {
            _edit.update { EditState(loading = true) }
            repo.create(req)
                .onSuccess { _edit.update { EditState(saved = true) } }
                .onFailure { e -> _edit.update { EditState(error = e.message ?: "خطا در ذخیره") } }
        }
    }

    fun update(id: Long, req: ReminderRequest) {
        viewModelScope.launch {
            _edit.update { EditState(loading = true) }
            repo.update(id, req)
                .onSuccess { _edit.update { EditState(saved = true) } }
                .onFailure { e -> _edit.update { EditState(error = e.message ?: "خطا در به‌روزرسانی") } }
        }
    }

    fun delete(id: Long) {
        viewModelScope.launch {
            repo.delete(id)
                .onSuccess {
                    // از لیست هم حذف می‌شود (observeAll)
                    _edit.update { EditState(saved = true) }
                }
                .onFailure { e -> _edit.update { EditState(error = e.message) } }
        }
    }

    fun action(id: Long, action: String, snooze: Int? = null) {
        viewModelScope.launch {
            repo.action(id, action, snooze)
                .onSuccess { _edit.update { EditState(saved = true) } }
                .onFailure { e -> _edit.update { EditState(error = e.message) } }
        }
    }
}
