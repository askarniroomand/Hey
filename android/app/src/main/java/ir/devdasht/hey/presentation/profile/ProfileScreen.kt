package ir.devdasht.hey.presentation.profile

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Logout
import androidx.compose.material.icons.filled.AutoAwesome
import androidx.compose.material.icons.filled.NotificationsActive
import androidx.compose.material.icons.filled.Palette
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.SupportAgent
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import ir.devdasht.hey.core.permissions.PermissionHelper
import ir.devdasht.hey.core.support.SupportContacts
import ir.devdasht.hey.core.theme.ThemeColors
import ir.devdasht.hey.data.local.TokenStore
import ir.devdasht.hey.data.repository.AuthRepository
import android.content.Intent
import android.net.Uri
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch
import javax.inject.Inject

@HiltViewModel
class ProfileViewModel @Inject constructor(
    private val tokenStore: TokenStore,
    private val authRepository: AuthRepository,
) : ViewModel() {
    var name by mutableStateOf("")
        private set
    var persona by mutableStateOf("friendly")
        private set
    var themeMode by mutableStateOf("system")
        private set
    var themeColor by mutableStateOf("purple")
        private set
    var calendarType by mutableStateOf("jalali")
        private set
    var ttsEnabled by mutableStateOf(true)
        private set
    var vibrateEnabled by mutableStateOf(true)
        private set
    var flashEnabled by mutableStateOf(true)
        private set
    var message by mutableStateOf<String?>(null)
        private set
    var loggedOut by mutableStateOf(false)
        private set

    private val personas = listOf(
        "friendly" to "دوستانه", "humor" to "طنز", "formal" to "رسمی", "gamer" to "گیمر",
        "teacher" to "استاد", "robot" to "ربات", "grandma" to "مادربزرگ", "boss" to "رئیس"
    )
    fun personaOptions() = personas

    init {
        viewModelScope.launch {
            val m = tokenStore.sessionMeta.first()
            name = m.userName
            persona = m.persona
            themeMode = m.themeMode
            themeColor = m.themeColor
        }
    }

    fun updateLocal(
        themeMode: String? = null,
        themeColor: String? = null,
        persona: String? = null,
        calendarType: String? = null,
        tts: Boolean? = null,
        vibrate: Boolean? = null,
        flash: Boolean? = null,
    ) {
        themeMode?.let { this.themeMode = it }
        themeColor?.let { this.themeColor = it }
        persona?.let { this.persona = it }
        calendarType?.let { this.calendarType = it }
        tts?.let { ttsEnabled = it }
        vibrate?.let { vibrateEnabled = it }
        flash?.let { flashEnabled = it }
    }

    fun saveSettings() {
        viewModelScope.launch {
            tokenStore.saveProfileMeta(
                name = name.ifBlank { "کاربر" },
                themeMode = themeMode,
                themeColor = themeColor,
                onboardingDone = true,
                persona = persona
            )
            message = "تنظیمات ذخیره شد"
        }
    }

    fun logout() {
        viewModelScope.launch {
            authRepository.logout()
            loggedOut = true
        }
    }
}

@Composable
fun ProfileScreen(vm: ProfileViewModel = hiltViewModel()) {
    val context = LocalContext.current

    Column(
        Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
    ) {
        // Luxury header
        Box(
            Modifier
                .fillMaxWidth()
                .background(
                    Brush.verticalGradient(
                        listOf(
                            MaterialTheme.colorScheme.primary,
                            MaterialTheme.colorScheme.secondary
                        )
                    )
                )
                .padding(top = 28.dp, bottom = 36.dp, start = 20.dp, end = 20.dp)
        ) {
            Column(horizontalAlignment = Alignment.CenterHorizontally, modifier = Modifier.fillMaxWidth()) {
                Box(
                    Modifier
                        .size(92.dp)
                        .clip(CircleShape)
                        .background(Color.White.copy(0.2f))
                        .border(2.dp, Color.White.copy(0.7f), CircleShape),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        Icons.Default.Person,
                        contentDescription = null,
                        tint = Color.White,
                        modifier = Modifier.size(48.dp)
                    )
                }
                Spacer(Modifier.height(12.dp))
                Text(
                    vm.name.ifBlank { "کاربر Hey" },
                    color = Color.White,
                    style = MaterialTheme.typography.headlineMedium,
                    fontWeight = FontWeight.Bold
                )
                Text(
                    "Hey · powered by DevDasht AI",
                    color = Color.White.copy(0.9f),
                    style = MaterialTheme.typography.bodyMedium
                )
            }
        }

        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
            LuxurySection(icon = Icons.Default.Palette, title = "ظاهر لوکس") {
                Text("حالت تم", style = MaterialTheme.typography.labelLarge)
                Spacer(Modifier.height(6.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    listOf("light" to "روشن", "dark" to "تیره", "system" to "سیستم").forEach { (v, l) ->
                        FilterChip(
                            selected = vm.themeMode == v,
                            onClick = { vm.updateLocal(themeMode = v) },
                            label = { Text(l) }
                        )
                    }
                }
                Spacer(Modifier.height(12.dp))
                Text("رنگ برند", style = MaterialTheme.typography.labelLarge)
                Spacer(Modifier.height(8.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    ThemeColors.forEach { seed ->
                        val selected = vm.themeColor == seed.name
                        Box(
                            Modifier
                                .size(36.dp)
                                .clip(CircleShape)
                                .background(seed.primary)
                                .then(
                                    if (selected) Modifier.border(3.dp, MaterialTheme.colorScheme.onSurface, CircleShape)
                                    else Modifier
                                )
                                .clickable { vm.updateLocal(themeColor = seed.name) }
                        )
                    }
                }
            }

            LuxurySection(icon = Icons.Default.AutoAwesome, title = "شخصیت DevDasht AI") {
                vm.personaOptions().chunked(4).forEach { row ->
                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        row.forEach { (v, l) ->
                            FilterChip(
                                selected = vm.persona == v,
                                onClick = { vm.updateLocal(persona = v) },
                                label = { Text(l) }
                            )
                        }
                    }
                    Spacer(Modifier.height(4.dp))
                }
            }

            LuxurySection(icon = Icons.Default.NotificationsActive, title = "هشدار و اعلان") {
                SettingSwitch("خواندن با صدا (TTS)", vm.ttsEnabled) { vm.updateLocal(tts = it) }
                SettingSwitch("ویبره", vm.vibrateEnabled) { vm.updateLocal(vibrate = it) }
                SettingSwitch("چشمک فلش", vm.flashEnabled) { vm.updateLocal(flash = it) }
                Spacer(Modifier.height(8.dp))
                OutlinedButton(
                    onClick = {
                        if (!PermissionHelper.hasNotifications(context)) {
                            // activity request happens in MainActivity; open settings fallback
                            PermissionHelper.openExactAlarmSettings(context)
                        }
                        if (!PermissionHelper.canScheduleExactAlarms(context)) {
                            PermissionHelper.openExactAlarmSettings(context)
                        }
                        if (!PermissionHelper.isIgnoringBatteryOptimizations(context)) {
                            PermissionHelper.requestIgnoreBatteryOptimizations(context)
                        }
                    },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(14.dp)
                ) { Text("تنظیم دسترسی اعلان و بک‌گراند") }
            }

            LuxurySection(icon = Icons.Default.SupportAgent, title = "پشتیبانی") {
                Text("بازیابی حساب و پشتیبانی تیم DevDasht")
                Spacer(Modifier.height(8.dp))
                Button(
                    onClick = {
                        context.startActivity(
                            Intent(Intent.ACTION_VIEW, Uri.parse(SupportContacts.TELEGRAM_URL))
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(14.dp)
                ) { Text("تلگرام @${SupportContacts.TELEGRAM_ID}") }
            }

            Button(
                onClick = vm::saveSettings,
                modifier = Modifier.fillMaxWidth().height(52.dp),
                shape = RoundedCornerShape(16.dp)
            ) { Text("ذخیره تنظیمات") }

            if (vm.message != null) {
                Text(vm.message!!, color = MaterialTheme.colorScheme.primary)
            }

            OutlinedButton(
                onClick = vm::logout,
                modifier = Modifier.fillMaxWidth().height(50.dp),
                shape = RoundedCornerShape(16.dp),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.error)
            ) {
                Icon(Icons.AutoMirrored.Filled.Logout, null)
                Spacer(Modifier.width(8.dp))
                Text("خروج از حساب")
            }
            if (vm.loggedOut) {
                Text(
                    "خارج شدید. یک‌بار اپ را ببندید و دوباره باز کنید.",
                    color = MaterialTheme.colorScheme.error
                )
            }
            Spacer(Modifier.height(24.dp))
        }
    }
}

@Composable
private fun LuxurySection(
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    title: String,
    content: @Composable ColumnScope.() -> Unit
) {
    ElevatedCard(
        shape = RoundedCornerShape(22.dp),
        modifier = Modifier.fillMaxWidth()
    ) {
        Column(Modifier.padding(16.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = MaterialTheme.colorScheme.primaryContainer
                ) {
                    Icon(
                        icon,
                        contentDescription = null,
                        modifier = Modifier.padding(10.dp),
                        tint = MaterialTheme.colorScheme.primary
                    )
                }
                Spacer(Modifier.width(12.dp))
                Text(title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
            }
            Spacer(Modifier.height(14.dp))
            content()
        }
    }
}

@Composable
private fun SettingSwitch(label: String, checked: Boolean, onChange: (Boolean) -> Unit) {
    Row(
        Modifier.fillMaxWidth().padding(vertical = 4.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(label)
        Switch(checked = checked, onCheckedChange = onChange)
    }
}
