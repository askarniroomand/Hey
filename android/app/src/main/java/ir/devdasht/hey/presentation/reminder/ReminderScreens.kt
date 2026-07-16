package ir.devdasht.hey.presentation.reminder

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.AccessTime
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Done
import androidx.compose.material.icons.filled.Snooze
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import ir.devdasht.hey.core.calendar.JalaliDateTimePicker
import ir.devdasht.hey.core.calendar.PersianCalendar
import ir.devdasht.hey.data.remote.dto.ReminderRequest
import java.time.LocalDateTime
import java.time.format.DateTimeFormatter

private val alertPresets = listOf(
    "at_time" to "همان لحظه",
    "5m" to "۵ دقیقه قبل",
    "10m" to "۱۰ دقیقه قبل",
    "30m" to "۳۰ دقیقه قبل",
    "1h" to "۱ ساعت قبل",
    "3h" to "۳ ساعت قبل",
    "1d" to "۱ روز قبل",
    "1w" to "۱ هفته قبل",
)

private val colorHex = listOf(
    "#7C4DFF", "#2196F3", "#E91E63", "#4CAF50", "#FF9800", "#009688", "#F44336", "#9C27B0"
)
private val priorities = listOf(
    "low" to "کم", "medium" to "متوسط", "high" to "بالا", "critical" to "بحرانی"
)
private val repeats = listOf(
    "none" to "بدون تکرار",
    "daily" to "روزانه",
    "weekly" to "هفتگی",
    "monthly" to "ماهانه",
    "yearly" to "سالانه",
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ReminderListScreen(
    onBack: () -> Unit,
    onEdit: (Long) -> Unit,
    vm: ReminderViewModel = hiltViewModel()
) {
    val items by vm.items.collectAsState()
    var pendingDeleteId by remember { mutableStateOf<Long?>(null) }
    LaunchedEffect(Unit) { vm.refresh() }

    if (pendingDeleteId != null) {
        AlertDialog(
            onDismissRequest = { pendingDeleteId = null },
            title = { Text("حذف هشدار") },
            text = { Text("این هشدار برای همیشه حذف شود؟") },
            confirmButton = {
                TextButton(
                    onClick = {
                        pendingDeleteId?.let { vm.delete(it) }
                        pendingDeleteId = null
                    },
                    colors = ButtonDefaults.textButtonColors(contentColor = MaterialTheme.colorScheme.error)
                ) { Text("حذف") }
            },
            dismissButton = {
                TextButton(onClick = { pendingDeleteId = null }) { Text("انصراف") }
            }
        )
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("همه هشدارها") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "بازگشت")
                    }
                }
            )
        }
    ) { padding ->
        if (items.isEmpty()) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                Text("هشداری نیست. از + یا AI یکی بساز 🌟")
            }
            return@Scaffold
        }
        LazyColumn(
            Modifier.padding(padding).padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            items(items, key = { it.id }) { r ->
                val dueLabel = PersianCalendar.parseFlexibleDateTime(r.dueAt)?.let {
                    PersianCalendar.formatDateTimeJalali(it)
                } ?: r.dueAt
                val rep = ir.devdasht.hey.core.alarm.AlarmScheduler.repeatLabelFa(r.repeatType)
                ElevatedCard(
                    onClick = { onEdit(r.id) },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(18.dp)
                ) {
                    Row(Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
                        Box(
                            Modifier
                                .size(12.dp)
                                .clip(CircleShape)
                                .background(Color(android.graphics.Color.parseColor(r.color.ifBlank { "#7C4DFF" })))
                        )
                        Spacer(Modifier.width(12.dp))
                        Column(Modifier.weight(1f)) {
                            Text(r.title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
                            Text(dueLabel, color = MaterialTheme.colorScheme.primary)
                            Text(
                                buildString {
                                    append(r.priority)
                                    if (rep.isNotBlank()) append(" · 🔁 $rep")
                                    if (r.status.isNotBlank()) append(" · ${r.status}")
                                },
                                style = MaterialTheme.typography.bodySmall
                            )
                        }
                        IconButton(onClick = { pendingDeleteId = r.id }) {
                            Icon(
                                Icons.Default.Delete,
                                contentDescription = "حذف",
                                tint = MaterialTheme.colorScheme.error
                            )
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ReminderEditScreen(
    reminderId: Long?,
    onBack: () -> Unit,
    vm: ReminderViewModel = hiltViewModel()
) {
    val state by vm.editState.collectAsState()
    var title by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var dueAt by remember { mutableStateOf(LocalDateTime.now().plusHours(1).withSecond(0).withNano(0)) }
    var priority by remember { mutableStateOf("medium") }
    var notes by remember { mutableStateOf("") }
    var color by remember { mutableStateOf("#7C4DFF") }
    var repeatType by remember { mutableStateOf("none") }
    var location by remember { mutableStateOf("") }
    var selectedAlerts by remember { mutableStateOf(setOf("at_time", "10m")) }
    var showPicker by remember { mutableStateOf(false) }

    LaunchedEffect(reminderId) {
        if (reminderId != null) {
            vm.load(reminderId)?.let {
                title = it.title
                description = it.description.orEmpty()
                dueAt = PersianCalendar.parseFlexibleDateTime(it.dueAt) ?: dueAt
                priority = it.priority
                notes = it.notes.orEmpty()
                color = it.color
                repeatType = it.repeatType
                location = it.locationName.orEmpty()
            }
        }
    }

    LaunchedEffect(state.saved) {
        if (state.saved) onBack()
    }

    if (showPicker) {
        JalaliDateTimePicker(
            initial = dueAt,
            onConfirm = {
                dueAt = it
                showPicker = false
            },
            onDismiss = { showPicker = false }
        )
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(if (reminderId == null) "هشدار جدید" else "ویرایش هشدار")
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "بازگشت")
                    }
                }
            )
        },
        bottomBar = {
            Surface(tonalElevation = 4.dp, shadowElevation = 12.dp) {
                Button(
                    onClick = {
                        val dueStr = dueAt.format(DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))
                        val req = ReminderRequest(
                            title = title.trim(),
                            description = description.ifBlank { null },
                            notes = notes.ifBlank { null },
                            dueAt = dueStr,
                            priority = priority,
                            color = color,
                            locationName = location.ifBlank { null },
                            repeatType = repeatType,
                            alerts = selectedAlerts.toList().ifEmpty { listOf("at_time") }
                        )
                        if (reminderId == null) vm.create(req) else vm.update(reminderId, req)
                    },
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(16.dp)
                        .height(54.dp),
                    enabled = !state.loading && title.isNotBlank(),
                    shape = RoundedCornerShape(16.dp)
                ) {
                    if (state.loading) CircularProgressIndicator(Modifier.size(22.dp), strokeWidth = 2.dp)
                    else Text("ذخیره هشدار", style = MaterialTheme.typography.titleMedium)
                }
            }
        }
    ) { padding ->
        Column(
            Modifier
                .padding(padding)
                .padding(horizontal = 16.dp)
                .verticalScroll(rememberScrollState())
                .imePadding()
        ) {
            Spacer(Modifier.height(8.dp))
            OutlinedTextField(
                value = title,
                onValueChange = { title = it },
                label = { Text("عنوان هشدار") },
                placeholder = { Text("مثلاً: جلسه کاری") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = RoundedCornerShape(16.dp)
            )
            Spacer(Modifier.height(12.dp))
            OutlinedTextField(
                value = description,
                onValueChange = { description = it },
                label = { Text("توضیح") },
                modifier = Modifier.fillMaxWidth(),
                minLines = 2,
                shape = RoundedCornerShape(16.dp)
            )

            Spacer(Modifier.height(16.dp))
            // Date/time luxury card
            ElevatedCard(
                onClick = { showPicker = true },
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(22.dp)
            ) {
                Box(
                    Modifier
                        .fillMaxWidth()
                        .background(
                            Brush.linearGradient(
                                listOf(
                                    MaterialTheme.colorScheme.primary,
                                    MaterialTheme.colorScheme.secondary
                                )
                            )
                        )
                        .padding(18.dp)
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(
                            Icons.Default.AccessTime,
                            contentDescription = null,
                            tint = Color.White,
                            modifier = Modifier.size(32.dp)
                        )
                        Spacer(Modifier.width(14.dp))
                        Column {
                            Text(
                                "تاریخ و ساعت",
                                color = Color.White.copy(0.9f),
                                style = MaterialTheme.typography.labelLarge
                            )
                            Text(
                                PersianCalendar.formatDateTimeJalali(dueAt),
                                color = Color.White,
                                style = MaterialTheme.typography.headlineSmall,
                                fontWeight = FontWeight.Bold
                            )
                            Text(
                                "برای تغییر ضربه بزنید",
                                color = Color.White.copy(0.8f),
                                style = MaterialTheme.typography.bodySmall
                            )
                        }
                    }
                }
            }

            Spacer(Modifier.height(18.dp))
            SectionTitle("زمان‌های یادآوری")
            FlowChips(
                items = alertPresets,
                selected = selectedAlerts,
                onToggle = { key ->
                    selectedAlerts =
                        if (key in selectedAlerts) selectedAlerts - key else selectedAlerts + key
                }
            )

            Spacer(Modifier.height(14.dp))
            SectionTitle("اولویت")
            FlowChips(
                items = priorities,
                selected = setOf(priority),
                single = true,
                onToggle = { priority = it }
            )

            Spacer(Modifier.height(14.dp))
            SectionTitle("رنگ")
            Row(
                Modifier.horizontalScroll(rememberScrollState()),
                horizontalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                colorHex.forEach { c ->
                    val selected = color == c
                    Box(
                        Modifier
                            .size(40.dp)
                            .clip(CircleShape)
                            .background(Color(android.graphics.Color.parseColor(c)))
                            .then(
                                if (selected) Modifier.border(3.dp, MaterialTheme.colorScheme.onSurface, CircleShape)
                                else Modifier
                            )
                            .clickable { color = c }
                    )
                }
            }

            Spacer(Modifier.height(14.dp))
            SectionTitle("تکرار")
            FlowChips(
                items = repeats,
                selected = setOf(repeatType),
                single = true,
                onToggle = { repeatType = it }
            )

            Spacer(Modifier.height(12.dp))
            OutlinedTextField(
                value = location,
                onValueChange = { location = it },
                label = { Text("لوکیشن (اختیاری)") },
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(16.dp)
            )
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(
                value = notes,
                onValueChange = { notes = it },
                label = { Text("یادداشت") },
                modifier = Modifier.fillMaxWidth(),
                minLines = 2,
                shape = RoundedCornerShape(16.dp)
            )

            if (state.error != null) {
                Spacer(Modifier.height(8.dp))
                Text(state.error!!, color = MaterialTheme.colorScheme.error)
            }

            if (reminderId != null) {
                Spacer(Modifier.height(16.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedButton(
                        onClick = { vm.action(reminderId, "done") },
                        modifier = Modifier.weight(1f)
                    ) {
                        Icon(Icons.Default.Done, null)
                        Spacer(Modifier.width(6.dp))
                        Text("انجام شد")
                    }
                    OutlinedButton(
                        onClick = { vm.action(reminderId, "snooze", 10) },
                        modifier = Modifier.weight(1f)
                    ) {
                        Icon(Icons.Default.Snooze, null)
                        Spacer(Modifier.width(6.dp))
                        Text("تعویق")
                    }
                }
                Spacer(Modifier.height(8.dp))
                TextButton(
                    onClick = { vm.delete(reminderId) },
                    colors = ButtonDefaults.textButtonColors(contentColor = MaterialTheme.colorScheme.error),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Icon(Icons.Default.Delete, null)
                    Spacer(Modifier.width(6.dp))
                    Text("حذف هشدار")
                }
            }
            Spacer(Modifier.height(88.dp))
        }
    }
}

@Composable
private fun SectionTitle(text: String) {
    Text(
        text,
        style = MaterialTheme.typography.titleSmall,
        fontWeight = FontWeight.SemiBold,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.padding(bottom = 8.dp)
    )
}

@Composable
private fun FlowChips(
    items: List<Pair<String, String>>,
    selected: Set<String>,
    single: Boolean = false,
    onToggle: (String) -> Unit,
) {
    Row(
        Modifier
            .fillMaxWidth()
            .horizontalScroll(rememberScrollState()),
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        items.forEach { (key, label) ->
            FilterChip(
                selected = key in selected,
                onClick = {
                    if (single) onToggle(key)
                    else onToggle(key)
                },
                label = { Text(label) }
            )
        }
    }
}
