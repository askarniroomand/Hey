package ir.devdasht.hey.data.local

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import javax.inject.Inject
import javax.inject.Singleton

private val Context.dataStore by preferencesDataStore("hey_prefs")

@Singleton
class TokenStore @Inject constructor(
    @ApplicationContext private val context: Context
) {
    private val accessKey = stringPreferencesKey("access_token")
    private val refreshKey = stringPreferencesKey("refresh_token")
    private val themeModeKey = stringPreferencesKey("theme_mode")
    private val themeColorKey = stringPreferencesKey("theme_color")
    private val onboardingKey = stringPreferencesKey("onboarding_done")
    private val nameKey = stringPreferencesKey("user_name")
    private val personaKey = stringPreferencesKey("persona")

    val accessToken: Flow<String?> = context.dataStore.data.map { it[accessKey] }

    suspend fun getAccessToken(): String? = context.dataStore.data.first()[accessKey]
    suspend fun getRefreshToken(): String? = context.dataStore.data.first()[refreshKey]

    suspend fun saveTokens(access: String, refresh: String) {
        context.dataStore.edit {
            it[accessKey] = access
            it[refreshKey] = refresh
        }
    }

    suspend fun clear() {
        context.dataStore.edit { it.clear() }
    }

    suspend fun saveProfileMeta(
        name: String,
        themeMode: String,
        themeColor: String,
        onboardingDone: Boolean,
        persona: String
    ) {
        context.dataStore.edit {
            it[nameKey] = name
            it[themeModeKey] = themeMode
            it[themeColorKey] = themeColor
            it[onboardingKey] = if (onboardingDone) "1" else "0"
            it[personaKey] = persona
        }
    }

    val sessionMeta: Flow<SessionMeta> = context.dataStore.data.map {
        SessionMeta(
            isLoggedIn = !it[accessKey].isNullOrBlank(),
            onboardingDone = it[onboardingKey] == "1",
            themeMode = it[themeModeKey] ?: "system",
            themeColor = it[themeColorKey] ?: "purple",
            userName = it[nameKey] ?: "",
            persona = it[personaKey] ?: "friendly"
        )
    }
}

data class SessionMeta(
    val isLoggedIn: Boolean,
    val onboardingDone: Boolean,
    val themeMode: String,
    val themeColor: String,
    val userName: String,
    val persona: String
)
