package ir.devdasht.hey.presentation.auth

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RegisterScreen(
    onRegistered: () -> Unit,
    onBack: () -> Unit,
    vm: AuthViewModel = hiltViewModel()
) {
    val state by vm.ui.collectAsState()
    var name by remember { mutableStateOf("") }
    var mobile by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var age by remember { mutableStateOf("") }
    var city by remember { mutableStateOf("") }
    var gender by remember { mutableStateOf("prefer_not") }
    val fieldShape = RoundedCornerShape(16.dp)

    LaunchedEffect(state.success) {
        if (state.success) {
            onRegistered()
            vm.clearSuccess()
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("ثبت‌نام") },
                navigationIcon = {
                    TextButton(onClick = onBack) { Text("بازگشت") }
                }
            )
        }
    ) { padding ->
        Column(
            Modifier
                .padding(padding)
                .padding(20.dp)
                .verticalScroll(rememberScrollState())
                .imePadding()
        ) {
            Text(
                "یک‌بار اطلاعاتت را وارد کن. بعد فقط با موبایل و رمز وارد می‌شوی.",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Spacer(Modifier.height(16.dp))

            OutlinedTextField(
                name, { name = it },
                label = { Text("نام و نام خانوادگی") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = fieldShape,
                keyboardOptions = KeyboardOptions(
                    keyboardType = KeyboardType.Text,
                    imeAction = ImeAction.Next
                )
            )
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(
                mobile,
                { mobile = it.filter { c -> c.isDigit() }.take(11) },
                label = { Text("موبایل") },
                placeholder = { Text("09123456789") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = fieldShape,
                keyboardOptions = KeyboardOptions(
                    keyboardType = KeyboardType.Phone,
                    imeAction = ImeAction.Next
                )
            )
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(
                password, { password = it },
                label = { Text("رمز عبور (حداقل ۶ کاراکتر)") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = fieldShape,
                visualTransformation = PasswordVisualTransformation(),
                keyboardOptions = KeyboardOptions(
                    keyboardType = KeyboardType.Password,
                    imeAction = ImeAction.Next
                )
            )
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(
                age, { age = it.filter { c -> c.isDigit() }.take(3) },
                label = { Text("سن") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = fieldShape,
                keyboardOptions = KeyboardOptions(
                    keyboardType = KeyboardType.Number,
                    imeAction = ImeAction.Next
                )
            )
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(
                city, { city = it },
                label = { Text("شهر") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = fieldShape,
                keyboardOptions = KeyboardOptions(
                    keyboardType = KeyboardType.Text,
                    imeAction = ImeAction.Done
                )
            )
            Spacer(Modifier.height(12.dp))
            Text("جنسیت", style = MaterialTheme.typography.titleSmall)
            listOf("male" to "مرد", "female" to "زن", "prefer_not" to "ترجیح می‌دهم نگویم").forEach { (v, l) ->
                Row {
                    RadioButton(selected = gender == v, onClick = { gender = v })
                    Text(l, Modifier.padding(top = 12.dp))
                }
            }

            if (state.error != null) {
                Text(state.error!!, color = MaterialTheme.colorScheme.error)
            }

            Spacer(Modifier.height(16.dp))
            Button(
                onClick = {
                    vm.register(
                        name, mobile, password,
                        age.toIntOrNull(), gender, city.ifBlank { null }
                    )
                },
                modifier = Modifier.fillMaxWidth().height(52.dp),
                enabled = !state.loading && name.isNotBlank() && mobile.length >= 10 && password.length >= 6,
                shape = fieldShape
            ) {
                if (state.loading) CircularProgressIndicator(Modifier.size(22.dp), strokeWidth = 2.dp)
                else Text("ایجاد حساب")
            }
        }
    }
}
