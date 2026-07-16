package ir.devdasht.hey.presentation.auth

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import ir.devdasht.hey.data.remote.dto.OnboardingRequest
import ir.devdasht.hey.data.repository.AuthRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class AuthUiState(
    val loading: Boolean = false,
    val error: String? = null,
    val success: Boolean = false,
    val onboardingDone: Boolean = false,
    val userName: String = "",
)

@HiltViewModel
class AuthViewModel @Inject constructor(
    private val repo: AuthRepository
) : ViewModel() {
    private val _ui = MutableStateFlow(AuthUiState())
    val ui = _ui.asStateFlow()

    fun login(mobile: String, password: String) {
        viewModelScope.launch {
            _ui.update { AuthUiState(loading = true) }
            repo.login(mobile.trim(), password)
                .onSuccess { result ->
                    _ui.update {
                        AuthUiState(
                            success = true,
                            onboardingDone = result.onboardingDone,
                            userName = result.userName
                        )
                    }
                }
                .onFailure { e -> _ui.update { AuthUiState(error = e.message) } }
        }
    }

    fun register(
        name: String, mobile: String, password: String,
        age: Int?, gender: String?, city: String?
    ) {
        viewModelScope.launch {
            _ui.update { AuthUiState(loading = true) }
            repo.register(name.trim(), mobile.trim(), password, age, gender, city)
                .onSuccess { result ->
                    _ui.update {
                        AuthUiState(
                            success = true,
                            onboardingDone = false,
                            userName = result.userName
                        )
                    }
                }
                .onFailure { e -> _ui.update { AuthUiState(error = e.message) } }
        }
    }

    fun completeOnboarding(req: OnboardingRequest) {
        viewModelScope.launch {
            _ui.update { it.copy(loading = true, error = null, success = false) }
            repo.onboarding(req)
                .onSuccess {
                    _ui.update {
                        AuthUiState(success = true, onboardingDone = true, userName = req.fullName)
                    }
                }
                .onFailure { e ->
                    _ui.update { AuthUiState(error = e.message) }
                }
        }
    }

    fun clearSuccess() {
        _ui.update { it.copy(success = false) }
    }
}
