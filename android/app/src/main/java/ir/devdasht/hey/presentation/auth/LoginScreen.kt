package ir.devdasht.hey.presentation.auth

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import ir.devdasht.hey.presentation.components.HeyLottie

@Composable
fun LoginScreen(
    onLoggedIn: (onboardingDone: Boolean) -> Unit,
    onRegister: () -> Unit,
    onForgotPassword: () -> Unit = {},
    vm: AuthViewModel = hiltViewModel()
) {
    val state by vm.ui.collectAsState()
    var mobile by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }

    LaunchedEffect(state.success) {
        if (state.success) {
            onLoggedIn(state.onboardingDone)
            vm.clearSuccess()
        }
    }

    Column(
        Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .imePadding()
            .padding(horizontal = 24.dp, vertical = 32.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center
    ) {
        HeyLottie(assetName = "hey_welcome.json", modifier = Modifier.size(120.dp))
        Spacer(Modifier.height(8.dp))
        Text(
            "Hey",
            style = MaterialTheme.typography.displayLarge,
            color = MaterialTheme.colorScheme.primary,
            fontWeight = FontWeight.Bold
        )
        Text(
            "دستیار هوشمند DevDasht",
            style = MaterialTheme.typography.bodyLarge,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        Spacer(Modifier.height(28.dp))

        OutlinedTextField(
            value = mobile,
            onValueChange = { mobile = it.filter { c -> c.isDigit() }.take(11) },
            label = { Text("شماره موبایل") },
            placeholder = { Text("09123456789") },
            modifier = Modifier.fillMaxWidth(),
            keyboardOptions = KeyboardOptions(
                keyboardType = KeyboardType.Phone,
                imeAction = ImeAction.Next
            ),
            singleLine = true,
            shape = RoundedCornerShapeField
        )
        Spacer(Modifier.height(12.dp))
        OutlinedTextField(
            value = password,
            onValueChange = { password = it },
            label = { Text("رمز عبور") },
            modifier = Modifier.fillMaxWidth(),
            visualTransformation = PasswordVisualTransformation(),
            keyboardOptions = KeyboardOptions(
                keyboardType = KeyboardType.Password,
                imeAction = ImeAction.Done
            ),
            singleLine = true,
            shape = RoundedCornerShapeField
        )

        if (state.error != null) {
            Spacer(Modifier.height(10.dp))
            Text(state.error!!, color = MaterialTheme.colorScheme.error)
        }

        TextButton(
            onClick = onForgotPassword,
            modifier = Modifier.align(Alignment.End)
        ) { Text("رمز عبور را فراموش کرده‌ام") }

        Spacer(Modifier.height(8.dp))
        Button(
            onClick = { vm.login(mobile, password) },
            modifier = Modifier.fillMaxWidth().height(54.dp),
            enabled = !state.loading && mobile.length >= 10 && password.isNotBlank(),
            shape = RoundedCornerShapeField
        ) {
            if (state.loading) {
                CircularProgressIndicator(
                    Modifier.size(22.dp),
                    strokeWidth = 2.dp,
                    color = MaterialTheme.colorScheme.onPrimary
                )
            } else {
                Text("ورود", style = MaterialTheme.typography.titleMedium)
            }
        }
        Spacer(Modifier.height(8.dp))
        OutlinedButton(
            onClick = onRegister,
            modifier = Modifier.fillMaxWidth().height(50.dp),
            shape = RoundedCornerShapeField
        ) { Text("ثبت‌نام حساب جدید") }
    }
}

private val RoundedCornerShapeField = androidx.compose.foundation.shape.RoundedCornerShape(16.dp)
