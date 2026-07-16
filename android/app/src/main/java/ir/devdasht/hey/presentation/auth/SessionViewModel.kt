package ir.devdasht.hey.presentation.auth

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import ir.devdasht.hey.data.local.TokenStore
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.onStart
import kotlinx.coroutines.flow.stateIn
import javax.inject.Inject

data class SessionState(
    val isLoggedIn: Boolean = false,
    val onboardingDone: Boolean = false,
    val themeMode: String = "system",
    val themeColor: String = "purple",
    val userName: String = "",
    val hydrated: Boolean = false,
)

@HiltViewModel
class SessionViewModel @Inject constructor(
    tokenStore: TokenStore
) : ViewModel() {
    val state: StateFlow<SessionState> = tokenStore.sessionMeta
        .map {
            SessionState(
                isLoggedIn = it.isLoggedIn,
                onboardingDone = it.onboardingDone,
                themeMode = it.themeMode,
                themeColor = it.themeColor,
                userName = it.userName,
                hydrated = true,
            )
        }
        .onStart {
            // keep initial unhydrated until first DataStore emission via map
        }
        .stateIn(
            viewModelScope,
            SharingStarted.Eagerly,
            SessionState(hydrated = false)
        )

    fun refresh() { /* DataStore flow auto-updates */ }
}
