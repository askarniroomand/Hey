package ir.devdasht.hey.presentation.ai

import androidx.compose.animation.core.LinearEasing
import androidx.compose.animation.core.RepeatMode
import androidx.compose.animation.core.animateFloat
import androidx.compose.animation.core.infiniteRepeatable
import androidx.compose.animation.core.rememberInfiniteTransition
import androidx.compose.animation.core.tween
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Send
import androidx.compose.material.icons.filled.AlarmOn
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalFocusManager
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import ir.devdasht.hey.core.alarm.AlarmScheduler
import ir.devdasht.hey.core.calendar.PersianCalendar

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AiChatScreen(vm: AiViewModel = hiltViewModel()) {
    val state by vm.state.collectAsState()
    var input by remember { mutableStateOf("") }
    val listState = rememberLazyListState()
    val focusManager = LocalFocusManager.current
    val keyboard = LocalSoftwareKeyboardController.current

    fun doSend() {
        if (input.isNotBlank() && !state.loading) {
            val t = input.trim()
            input = ""
            focusManager.clearFocus()
            keyboard?.hide()
            vm.send(t)
        }
    }

    LaunchedEffect(state.messages.size, state.loading) {
        if (state.messages.isNotEmpty()) {
            listState.animateScrollToItem(state.messages.lastIndex)
        }
    }

    Column(
        Modifier
            .fillMaxSize()
            .imePadding()
            .navigationBarsPadding()
    ) {
        Box(
            Modifier
                .fillMaxWidth()
                .background(
                    Brush.horizontalGradient(
                        listOf(
                            MaterialTheme.colorScheme.primary,
                            MaterialTheme.colorScheme.secondary
                        )
                    )
                )
                .statusBarsPadding()
                .padding(horizontal = 16.dp, vertical = 14.dp)
        ) {
            Column {
                Text(
                    "DevDasht AI",
                    style = MaterialTheme.typography.titleLarge,
                    color = Color.White,
                    fontWeight = FontWeight.Bold
                )
                Text(
                    "ثبت · ویرایش · حذف یادآوری با حرف زدن",
                    style = MaterialTheme.typography.bodySmall,
                    color = Color.White.copy(0.9f)
                )
            }
        }

        Row(
            Modifier
                .fillMaxWidth()
                .padding(horizontal = 12.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            AssistChip(onClick = { vm.digest("day") }, label = { Text("خلاصه امروز") })
            AssistChip(onClick = { vm.digest("week") }, label = { Text("هفته") })
            AssistChip(
                onClick = { input = "فردا ساعت ۱۰ یادم بنداز جلسه دارم" },
                label = { Text("نمونه هشدار") }
            )
        }

        LazyColumn(
            state = listState,
            modifier = Modifier
                .weight(1f)
                .fillMaxWidth()
                .padding(horizontal = 12.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
            contentPadding = PaddingValues(vertical = 8.dp)
        ) {
            items(state.messages.size) { idx ->
                val msg = state.messages[idx]
                val isUser = msg.role == "user"
                Column(
                    Modifier.fillMaxWidth(),
                    horizontalAlignment = if (isUser) Alignment.End else Alignment.Start
                ) {
                    Surface(
                        shape = RoundedCornerShape(
                            topStart = 18.dp,
                            topEnd = 18.dp,
                            bottomStart = if (isUser) 18.dp else 4.dp,
                            bottomEnd = if (isUser) 4.dp else 18.dp
                        ),
                        color = if (isUser) MaterialTheme.colorScheme.primary
                        else MaterialTheme.colorScheme.surfaceVariant,
                        tonalElevation = 1.dp,
                        modifier = Modifier.widthIn(max = 320.dp)
                    ) {
                        if (msg.isTyping) {
                            TypingIndicator(Modifier.padding(horizontal = 16.dp, vertical = 14.dp))
                        } else {
                            Text(
                                msg.content,
                                Modifier.padding(14.dp),
                                color = if (isUser) MaterialTheme.colorScheme.onPrimary
                                else MaterialTheme.colorScheme.onSurfaceVariant,
                                style = MaterialTheme.typography.bodyLarge
                            )
                        }
                    }

                    msg.reminders.forEach { r ->
                        Spacer(Modifier.height(6.dp))
                        ElevatedCard(
                            colors = CardDefaults.elevatedCardColors(
                                containerColor = MaterialTheme.colorScheme.tertiaryContainer
                            ),
                            modifier = Modifier.widthIn(max = 320.dp)
                        ) {
                            Row(
                                Modifier.padding(12.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Icon(
                                    Icons.Default.AlarmOn,
                                    contentDescription = null,
                                    tint = MaterialTheme.colorScheme.primary
                                )
                                Spacer(Modifier.width(10.dp))
                                Column {
                                    Text(
                                        if (r.status == "cancelled") "🗑️ حذف شد" else "✅ هشدار",
                                        fontWeight = FontWeight.Bold,
                                        style = MaterialTheme.typography.labelLarge
                                    )
                                    Text(r.title, style = MaterialTheme.typography.titleMedium)
                                    val dueLabel = PersianCalendar.parseFlexibleDateTime(r.dueAt)?.let {
                                        PersianCalendar.formatDateTimeJalali(it)
                                    } ?: r.dueAt
                                    Text(
                                        dueLabel,
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.primary
                                    )
                                    val rep = AlarmScheduler.repeatLabelFa(r.repeatType ?: "none")
                                    if (rep.isNotBlank()) {
                                        Text(
                                            "🔁 $rep",
                                            style = MaterialTheme.typography.labelMedium,
                                            color = MaterialTheme.colorScheme.tertiary
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        if (state.error != null) {
            Text(
                state.error!!,
                color = MaterialTheme.colorScheme.error,
                modifier = Modifier.padding(horizontal = 16.dp, vertical = 4.dp)
            )
        }

        Surface(tonalElevation = 3.dp, shadowElevation = 8.dp) {
            Row(
                Modifier
                    .fillMaxWidth()
                    .padding(10.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                OutlinedTextField(
                    value = input,
                    onValueChange = { input = it },
                    modifier = Modifier.weight(1f),
                    placeholder = { Text("مثلاً: فردا ساعت ۵ برو دکتر…") },
                    maxLines = 4,
                    shape = RoundedCornerShape(18.dp),
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Send),
                    keyboardActions = KeyboardActions(onSend = { doSend() }),
                )
                Spacer(Modifier.width(8.dp))
                FilledIconButton(
                    onClick = { doSend() },
                    enabled = !state.loading && input.isNotBlank(),
                    modifier = Modifier.size(52.dp)
                ) {
                    Icon(Icons.AutoMirrored.Filled.Send, contentDescription = "ارسال")
                }
            }
        }
    }
}

@Composable
private fun TypingIndicator(modifier: Modifier = Modifier) {
    val transition = rememberInfiniteTransition(label = "typing")
    val a1 by transition.animateFloat(
        0.3f, 1f,
        infiniteRepeatable(tween(400, easing = LinearEasing), RepeatMode.Reverse),
        label = "d1"
    )
    val a2 by transition.animateFloat(
        0.3f, 1f,
        infiniteRepeatable(tween(400, 150, LinearEasing), RepeatMode.Reverse),
        label = "d2"
    )
    val a3 by transition.animateFloat(
        0.3f, 1f,
        infiniteRepeatable(tween(400, 300, LinearEasing), RepeatMode.Reverse),
        label = "d3"
    )
    Row(modifier, verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        Text("DevDasht AI", style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.primary)
        Spacer(Modifier.width(4.dp))
        Dot(a1)
        Dot(a2)
        Dot(a3)
    }
}

@Composable
private fun Dot(alpha: Float) {
    Box(
        Modifier
            .size(8.dp)
            .alpha(alpha)
            .background(MaterialTheme.colorScheme.primary, CircleShape)
    )
}
