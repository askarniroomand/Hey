package ir.devdasht.hey.core.calendar

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AccessTime
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.KeyboardArrowDown
import androidx.compose.material.icons.filled.KeyboardArrowUp
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import java.time.LocalDate
import java.time.LocalDateTime
import java.time.LocalTime

private val monthNames = listOf(
    "فروردین", "اردیبهشت", "خرداد", "تیر", "مرداد", "شهریور",
    "مهر", "آبان", "آذر", "دی", "بهمن", "اسفند"
)

@Composable
fun JalaliDateTimePicker(
    initial: LocalDateTime = LocalDateTime.now().plusHours(1),
    onConfirm: (LocalDateTime) -> Unit,
    onDismiss: () -> Unit,
) {
    val initJ = PersianCalendar.toJalali(initial.toLocalDate())
    var year by remember { mutableIntStateOf(initJ.year) }
    var month by remember { mutableIntStateOf(initJ.month) }
    var day by remember { mutableIntStateOf(initJ.day) }
    var hour by remember { mutableIntStateOf(initial.hour) }
    var minute by remember { mutableIntStateOf((initial.minute / 5) * 5) }
    var tab by remember { mutableIntStateOf(0) } // 0 date, 1 time

    val maxDay = PersianCalendar.jalaliMonthLength(year, month)
    if (day > maxDay) day = maxDay

    val previewDt = try {
        val g = PersianCalendar.fromJalali(year, month, day)
        LocalDateTime.of(g, LocalTime.of(hour, minute))
    } catch (_: Exception) {
        null
    }

    Dialog(
        onDismissRequest = onDismiss,
        properties = DialogProperties(usePlatformDefaultWidth = false)
    ) {
        Surface(
            modifier = Modifier
                .fillMaxWidth(0.94f)
                .wrapContentHeight(),
            shape = RoundedCornerShape(28.dp),
            tonalElevation = 6.dp,
            shadowElevation = 16.dp
        ) {
            Column {
                // Luxury header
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
                        .padding(20.dp)
                ) {
                    Column {
                        Text(
                            "انتخاب زمان هشدار",
                            color = Color.White,
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold
                        )
                        Spacer(Modifier.height(6.dp))
                        Text(
                            previewDt?.let { PersianCalendar.formatDateTimeJalali(it) } ?: "—",
                            color = Color.White.copy(0.95f),
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.SemiBold
                        )
                    }
                }

                // Tabs
                TabRow(
                    selectedTabIndex = tab,
                    containerColor = MaterialTheme.colorScheme.surface
                ) {
                    Tab(
                        selected = tab == 0,
                        onClick = { tab = 0 },
                        text = { Text("تاریخ شمسی") },
                        icon = { Icon(Icons.Default.CalendarMonth, null) }
                    )
                    Tab(
                        selected = tab == 1,
                        onClick = { tab = 1 },
                        text = { Text("ساعت") },
                        icon = { Icon(Icons.Default.AccessTime, null) }
                    )
                }

                Column(
                    Modifier
                        .padding(16.dp)
                        .heightIn(max = 420.dp)
                        .verticalScroll(rememberScrollState())
                ) {
                    if (tab == 0) {
                        // Year
                        Row(
                            Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            IconButton(onClick = { year-- }) {
                                Icon(Icons.Default.KeyboardArrowDown, "سال قبل")
                            }
                            Text(
                                "$year",
                                style = MaterialTheme.typography.headlineMedium,
                                fontWeight = FontWeight.Bold,
                                color = MaterialTheme.colorScheme.primary
                            )
                            IconButton(onClick = { year++ }) {
                                Icon(Icons.Default.KeyboardArrowUp, "سال بعد")
                            }
                        }
                        Spacer(Modifier.height(8.dp))
                        // Months
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            items((1..12).toList()) { m ->
                                FilterChip(
                                    selected = month == m,
                                    onClick = { month = m },
                                    label = { Text(monthNames[m - 1]) }
                                )
                            }
                        }
                        Spacer(Modifier.height(12.dp))
                        // Day grid
                        val cells = remember(year, month) {
                            val first = PersianCalendar.fromJalali(year, month, 1)
                            val offset = PersianCalendar.saturdayBasedIndex(first)
                            val len = PersianCalendar.jalaliMonthLength(year, month)
                            buildList {
                                repeat(offset) { add(0) }
                                for (d in 1..len) add(d)
                            }
                        }
                        Row(Modifier.fillMaxWidth()) {
                            listOf("ش", "ی", "د", "س", "چ", "پ", "ج").forEach {
                                Text(
                                    it,
                                    Modifier.weight(1f),
                                    textAlign = TextAlign.Center,
                                    style = MaterialTheme.typography.labelMedium,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                        Spacer(Modifier.height(6.dp))
                        LazyVerticalGrid(
                            columns = GridCells.Fixed(7),
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(((cells.size / 7 + 1) * 48).dp),
                            userScrollEnabled = false,
                            horizontalArrangement = Arrangement.spacedBy(4.dp),
                            verticalArrangement = Arrangement.spacedBy(4.dp)
                        ) {
                            items(cells) { d ->
                                if (d == 0) {
                                    Box(Modifier.aspectRatio(1f))
                                } else {
                                    val selected = d == day
                                    Box(
                                        Modifier
                                            .aspectRatio(1f)
                                            .clip(CircleShape)
                                            .background(
                                                if (selected) MaterialTheme.colorScheme.primary
                                                else Color.Transparent
                                            )
                                            .clickable { day = d },
                                        contentAlignment = Alignment.Center
                                    ) {
                                        Text(
                                            "$d",
                                            color = if (selected) Color.White
                                            else MaterialTheme.colorScheme.onSurface,
                                            fontWeight = if (selected) FontWeight.Bold else FontWeight.Normal
                                        )
                                    }
                                }
                            }
                        }
                    } else {
                        // Time picker luxury
                        Text(
                            "ساعت",
                            style = MaterialTheme.typography.titleMedium,
                            fontWeight = FontWeight.SemiBold
                        )
                        Spacer(Modifier.height(8.dp))
                        TimeWheel(
                            value = hour,
                            range = 0..23,
                            label = { "%02d".format(it) },
                            onChange = { hour = it }
                        )
                        Spacer(Modifier.height(16.dp))
                        Text(
                            "دقیقه",
                            style = MaterialTheme.typography.titleMedium,
                            fontWeight = FontWeight.SemiBold
                        )
                        Spacer(Modifier.height(8.dp))
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            items((0..55 step 5).toList()) { m ->
                                val selected = minute == m
                                Surface(
                                    onClick = { minute = m },
                                    shape = RoundedCornerShape(14.dp),
                                    color = if (selected) MaterialTheme.colorScheme.primary
                                    else MaterialTheme.colorScheme.surfaceVariant
                                ) {
                                    Text(
                                        "%02d".format(m),
                                        Modifier.padding(horizontal = 16.dp, vertical = 12.dp),
                                        color = if (selected) Color.White
                                        else MaterialTheme.colorScheme.onSurfaceVariant,
                                        fontWeight = FontWeight.SemiBold
                                    )
                                }
                            }
                        }
                        Spacer(Modifier.height(20.dp))
                        // Quick presets
                        Text("میان‌بر", style = MaterialTheme.typography.labelLarge)
                        Spacer(Modifier.height(8.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            listOf(
                                "۱ ساعت دیگر" to LocalDateTime.now().plusHours(1),
                                "فردا ۹" to LocalDate.now().plusDays(1).atTime(9, 0),
                                "فردا ۱۸" to LocalDate.now().plusDays(1).atTime(18, 0),
                            ).forEach { (label, dt) ->
                                AssistChip(
                                    onClick = {
                                        val j = PersianCalendar.toJalali(dt.toLocalDate())
                                        year = j.year
                                        month = j.month
                                        day = j.day
                                        hour = dt.hour
                                        minute = (dt.minute / 5) * 5
                                    },
                                    label = { Text(label) }
                                )
                            }
                        }
                    }
                }

                HorizontalDivider()
                Row(
                    Modifier
                        .fillMaxWidth()
                        .padding(16.dp),
                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    OutlinedButton(
                        onClick = onDismiss,
                        modifier = Modifier.weight(1f).height(50.dp),
                        shape = RoundedCornerShape(14.dp)
                    ) { Text("انصراف") }
                    Button(
                        onClick = {
                            previewDt?.let(onConfirm)
                        },
                        enabled = previewDt != null,
                        modifier = Modifier.weight(1f).height(50.dp),
                        shape = RoundedCornerShape(14.dp)
                    ) { Text("تأیید زمان") }
                }
            }
        }
    }
}

@Composable
private fun TimeWheel(
    value: Int,
    range: IntRange,
    label: (Int) -> String,
    onChange: (Int) -> Unit,
) {
    Row(
        Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.Center,
        verticalAlignment = Alignment.CenterVertically
    ) {
        FilledTonalIconButton(
            onClick = { onChange((value - 1).coerceIn(range.first, range.last)) },
            modifier = Modifier.size(52.dp)
        ) { Text("−", fontSize = 22.sp, fontWeight = FontWeight.Bold) }

        Surface(
            Modifier
                .padding(horizontal = 20.dp)
                .width(100.dp)
                .height(72.dp),
            shape = RoundedCornerShape(18.dp),
            color = MaterialTheme.colorScheme.primaryContainer
        ) {
            Box(contentAlignment = Alignment.Center) {
                Text(
                    label(value),
                    style = MaterialTheme.typography.displaySmall,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onPrimaryContainer
                )
            }
        }

        FilledTonalIconButton(
            onClick = { onChange((value + 1).coerceIn(range.first, range.last)) },
            modifier = Modifier.size(52.dp)
        ) { Text("+", fontSize = 22.sp, fontWeight = FontWeight.Bold) }
    }
}
