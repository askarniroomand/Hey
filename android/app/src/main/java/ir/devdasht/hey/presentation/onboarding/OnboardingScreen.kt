package ir.devdasht.hey.presentation.onboarding

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import ir.devdasht.hey.data.remote.dto.OnboardingRequest
import ir.devdasht.hey.presentation.auth.AuthViewModel
import ir.devdasht.hey.presentation.components.HeyLottie

private val personas = listOf(
    "friendly" to "دوستانه",
    "humor" to "طنز",
    "formal" to "رسمی",
    "gamer" to "گیمر",
    "teacher" to "استاد",
    "robot" to "ربات",
    "grandma" to "مادربزرگ",
    "boss" to "رئیس",
)

/**
 * فقط برای اولین ورود بعد از ثبت‌نام.
 * نام از ثبت‌نام پر می‌شود؛ فقط تم و شخصیت DevDasht AI را انتخاب می‌کند.
 */
@Composable
fun OnboardingScreen(
    prefillName: String = "",
    onFinished: () -> Unit,
    vm: AuthViewModel = hiltViewModel()
) {
    val state by vm.ui.collectAsState()
    var name by remember(prefillName) { mutableStateOf(prefillName) }
    var themeMode by remember { mutableStateOf("system") }
    var persona by remember { mutableStateOf("friendly") }
    var voice by remember { mutableStateOf("default_fa") }

    LaunchedEffect(state.success) {
        if (state.success) {
            onFinished()
            vm.clearSuccess()
        }
    }

    Column(
        Modifier
            .fillMaxSize()
            .padding(20.dp)
            .verticalScroll(rememberScrollState()),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        HeyLottie(assetName = "hey_welcome.json", modifier = Modifier.size(110.dp))
        Text(
            if (name.isNotBlank()) "سلام $name 🌟" else "سلام! من DevDasht AI هستم 🌟",
            style = MaterialTheme.typography.headlineMedium,
            fontWeight = FontWeight.Bold
        )
        Text(
            "فقط چند انتخاب سریع برای شخصی‌سازی دستیار",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        Spacer(Modifier.height(20.dp))

        if (name.isBlank()) {
            OutlinedTextField(
                value = name,
                onValueChange = { name = it },
                label = { Text("اسمت چیه؟") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = MaterialTheme.shapes.medium
            )
            Spacer(Modifier.height(12.dp))
        } else {
            OutlinedCard(Modifier.fillMaxWidth()) {
                Text(
                    "حساب: $name",
                    Modifier.padding(16.dp),
                    style = MaterialTheme.typography.titleMedium
                )
            }
            Spacer(Modifier.height(12.dp))
        }

        Text("تم ظاهری", style = MaterialTheme.typography.titleSmall, modifier = Modifier.fillMaxWidth())
        Spacer(Modifier.height(6.dp))
        Row(
            Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            listOf("light" to "روشن", "dark" to "تیره", "system" to "سیستم").forEach { (v, l) ->
                FilterChip(
                    selected = themeMode == v,
                    onClick = { themeMode = v },
                    label = { Text(l) }
                )
            }
        }

        Spacer(Modifier.height(16.dp))
        Text("شخصیت DevDasht AI", style = MaterialTheme.typography.titleSmall, modifier = Modifier.fillMaxWidth())
        Spacer(Modifier.height(6.dp))
        // wrap chips simply
        personas.chunked(4).forEach { row ->
            Row(
                Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(6.dp)
            ) {
                row.forEach { (v, l) ->
                    FilterChip(
                        selected = persona == v,
                        onClick = { persona = v },
                        label = { Text(l) }
                    )
                }
            }
            Spacer(Modifier.height(4.dp))
        }

        Spacer(Modifier.height(12.dp))
        Text("صدای دستیار", style = MaterialTheme.typography.titleSmall, modifier = Modifier.fillMaxWidth())
        Spacer(Modifier.height(6.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            listOf("default_fa" to "پیش‌فرض", "soft_fa" to "ملایم", "energetic_fa" to "پرانرژی").forEach { (v, l) ->
                FilterChip(
                    selected = voice == v,
                    onClick = { voice = v },
                    label = { Text(l) }
                )
            }
        }

        if (state.error != null) {
            Spacer(Modifier.height(8.dp))
            Text(state.error!!, color = MaterialTheme.colorScheme.error)
        }

        Spacer(Modifier.height(28.dp))
        Button(
            onClick = {
                vm.completeOnboarding(
                    OnboardingRequest(
                        fullName = name.trim().ifBlank { "کاربر" },
                        age = 25,
                        gender = "prefer_not",
                        themeMode = themeMode,
                        assistantPersona = persona,
                        assistantVoice = voice
                    )
                )
            },
            modifier = Modifier.fillMaxWidth().height(54.dp),
            enabled = !state.loading && name.isNotBlank(),
            shape = MaterialTheme.shapes.medium
        ) {
            if (state.loading) CircularProgressIndicator(Modifier.size(22.dp), strokeWidth = 2.dp)
            else Text("شروع با DevDasht AI")
        }
    }
}
