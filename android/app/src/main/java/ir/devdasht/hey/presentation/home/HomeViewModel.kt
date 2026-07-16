package ir.devdasht.hey.presentation.home

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import dagger.hilt.android.qualifiers.ApplicationContext
import ir.devdasht.hey.core.calendar.PersianCalendar
import ir.devdasht.hey.core.widget.TodayRemindersWidgetReceiver
import ir.devdasht.hey.data.local.TokenStore
import ir.devdasht.hey.data.local.entity.ReminderEntity
import ir.devdasht.hey.data.remote.dto.AdDto
import ir.devdasht.hey.data.repository.AdsRepository
import ir.devdasht.hey.data.repository.ReminderRepository
import ir.devdasht.hey.service.AdminBroadcastSync
import ir.devdasht.hey.service.DeviceRegistrar
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import java.time.LocalDate
import javax.inject.Inject

data class HomeState(
    val loading: Boolean = false,
    val userName: String = "",
    val today: Int = 0,
    val tomorrow: Int = 0,
    val week: Int = 0,
    val overdue: Int = 0,
    val upcoming: List<ReminderEntity> = emptyList(),
    val ads: List<AdDto> = emptyList(),
    val interstitial: AdDto? = null,
    val error: String? = null,
)

@HiltViewModel
class HomeViewModel @Inject constructor(
    private val repo: ReminderRepository,
    private val adsRepo: AdsRepository,
    private val tokenStore: TokenStore,
    private val deviceRegistrar: DeviceRegistrar,
    private val broadcastSync: AdminBroadcastSync,
    @ApplicationContext private val context: Context,
) : ViewModel() {
    private val _state = MutableStateFlow(HomeState())
    val state = _state.asStateFlow()

    private val impressed = mutableSetOf<Long>()

    init {
        viewModelScope.launch {
            val meta = tokenStore.sessionMeta.first()
            _state.update { it.copy(userName = meta.userName) }
        }
        viewModelScope.launch {
            repo.observeAll().collect { list ->
                _state.update {
                    it.copy(
                        upcoming = list.filter { r ->
                            r.status != "done" && r.status != "cancelled"
                        }.take(10)
                    )
                }
                val today = LocalDate.now()
                val titles = list.filter {
                    val d = PersianCalendar.parseFlexibleDateTime(it.dueAt)?.toLocalDate()
                    d == today && it.status != "done" && it.status != "cancelled"
                }.map { it.title }
                TodayRemindersWidgetReceiver.updateData(context, titles)
            }
        }
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            // دستگاه + اعلان‌های پنل + یادآورها + تبلیغات
            runCatching { deviceRegistrar.registerIfLoggedIn() }
            runCatching { broadcastSync.sync() }
            repo.refresh()
            adsRepo.load("home")
                .onSuccess { ads ->
                    val banners = ads.filter {
                        val t = (it.type ?: "banner").lowercase()
                        t == "banner" || t == "native" || t.isBlank()
                    }
                    val inter = ads.firstOrNull {
                        (it.type ?: "").lowercase() == "interstitial"
                    }
                    _state.update {
                        it.copy(
                            ads = banners,
                            interstitial = inter
                        )
                    }
                    banners.firstOrNull()?.id?.let { trackImpression(it) }
                    inter?.id?.let { trackImpression(it) }
                }
            repo.dashboard()
                .onSuccess { d ->
                    _state.update {
                        it.copy(
                            loading = false,
                            today = d.counts?.today ?: 0,
                            tomorrow = d.counts?.tomorrow ?: 0,
                            week = d.counts?.week ?: 0,
                            overdue = d.counts?.overdue ?: 0,
                        )
                    }
                }
                .onFailure { e ->
                    _state.update { it.copy(loading = false, error = e.message) }
                }
        }
    }

    fun trackImpression(adId: Long) {
        if (adId <= 0 || adId in impressed) return
        impressed.add(adId)
        viewModelScope.launch { adsRepo.track(adId, "impression") }
    }

    fun onAdClick(ad: AdDto) {
        val id = ad.id ?: return
        viewModelScope.launch { adsRepo.track(id, "click") }
    }

    fun dismissInterstitial() {
        _state.update { it.copy(interstitial = null) }
    }

    fun deleteReminder(id: Long) {
        viewModelScope.launch {
            repo.delete(id)
            refresh()
        }
    }
}
