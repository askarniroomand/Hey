package ir.devdasht.hey.presentation.calendar

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowLeft
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import ir.devdasht.hey.core.calendar.CalendarType
import ir.devdasht.hey.core.calendar.PersianCalendar
import ir.devdasht.hey.data.local.entity.ReminderEntity
import ir.devdasht.hey.presentation.reminder.ReminderViewModel
import java.time.LocalDate

private enum class ViewMode { MONTH, WEEK, DAY }

@Composable
fun CalendarScreen(
    onOpenReminder: (Long?) -> Unit,
    vm: ReminderViewModel = hiltViewModel()
) {
    val list by vm.items.collectAsState()
    var calendarType by remember { mutableStateOf(CalendarType.JALALI) }
    var viewMode by remember { mutableStateOf(ViewMode.MONTH) }

    val todayJ = remember { PersianCalendar.todayJalali() }
    var jy by remember { mutableIntStateOf(todayJ.year) }
    var jm by remember { mutableIntStateOf(todayJ.month) }
    var selected by remember { mutableStateOf(LocalDate.now()) }

    LaunchedEffect(Unit) { vm.refresh() }

    val monthCells = remember(jy, jm) { PersianCalendar.monthGridJalali(jy, jm) }
    val weekCells = remember(selected) { PersianCalendar.weekGrid(selected) }

    val dayReminders = remember(list, selected) {
        list.filter { r ->
            val dt = PersianCalendar.parseFlexibleDateTime(r.dueAt) ?: return@filter false
            dt.toLocalDate() == selected
        }
    }

    val reminderDates = remember(list) {
        list.mapNotNull { r ->
            PersianCalendar.parseFlexibleDateTime(r.dueAt)?.toLocalDate()
        }.toSet()
    }

    Column(
        Modifier
            .fillMaxSize()
            .padding(16.dp)
    ) {
        Text("تقویم", style = MaterialTheme.typography.headlineMedium)
        Spacer(Modifier.height(8.dp))

        Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
            listOf(
                CalendarType.JALALI to "شمسی",
                CalendarType.GREGORIAN to "میلادی",
                CalendarType.HIJRI to "قمری"
            ).forEach { (t, label) ->
                FilterChip(
                    selected = calendarType == t,
                    onClick = { calendarType = t },
                    label = { Text(label) }
                )
            }
        }
        Spacer(Modifier.height(4.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
            ViewMode.entries.forEach { mode ->
                FilterChip(
                    selected = viewMode == mode,
                    onClick = { viewMode = mode },
                    label = {
                        Text(
                            when (mode) {
                                ViewMode.MONTH -> "ماه"
                                ViewMode.WEEK -> "هفته"
                                ViewMode.DAY -> "روز"
                            }
                        )
                    }
                )
            }
        }

        Spacer(Modifier.height(12.dp))

        if (viewMode == ViewMode.MONTH) {
            Row(
                Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                IconButton(onClick = {
                    if (jm == 12) {
                        jy++
                        jm = 1
                    } else jm++
                }) {
                    Icon(Icons.AutoMirrored.Filled.KeyboardArrowLeft, contentDescription = "ماه بعد")
                }

                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    val title = when (calendarType) {
                        CalendarType.JALALI -> PersianCalendar.JalaliDate(jy, jm, 1).title()
                        CalendarType.GREGORIAN -> {
                            val g = PersianCalendar.fromJalali(jy, jm, 1)
                            "${g.month} / ${g.year}"
                        }
                        CalendarType.HIJRI -> {
                            val h = PersianCalendar.toHijri(PersianCalendar.fromJalali(jy, jm, 15))
                            h.title()
                        }
                    }
                    Text(title, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                    Text(
                        PersianCalendar.formatDisplay(selected, calendarType),
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.primary
                    )
                }

                IconButton(onClick = {
                    if (jm == 1) {
                        jy--
                        jm = 12
                    } else jm--
                }) {
                    Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = "ماه قبل")
                }
            }

            Spacer(Modifier.height(8.dp))
            Row(Modifier.fillMaxWidth()) {
                PersianCalendar.weekDayLabels().forEach { d ->
                    Text(
                        d,
                        modifier = Modifier.weight(1f),
                        textAlign = TextAlign.Center,
                        style = MaterialTheme.typography.labelLarge,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
            Spacer(Modifier.height(4.dp))

            LazyVerticalGrid(
                columns = GridCells.Fixed(7),
                modifier = Modifier
                    .fillMaxWidth()
                    .heightIn(max = 320.dp),
                userScrollEnabled = false,
                verticalArrangement = Arrangement.spacedBy(4.dp),
                horizontalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                items(monthCells) { cell ->
                    DayCell(
                        cell = cell,
                        calendarType = calendarType,
                        selected = cell.gregorian == selected,
                        hasReminder = cell.gregorian in reminderDates,
                        onClick = {
                            selected = cell.gregorian
                            val j = cell.jalali
                            jy = j.year
                            jm = j.month
                        }
                    )
                }
            }
        }

        if (viewMode == ViewMode.WEEK) {
            Text("هفته جاری", style = MaterialTheme.typography.titleMedium)
            Spacer(Modifier.height(8.dp))
            Row(
                Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                weekCells.forEach { cell ->
                    Column(
                        Modifier
                            .weight(1f)
                            .clip(RoundedCornerShape(12.dp))
                            .background(
                                if (cell.gregorian == selected) MaterialTheme.colorScheme.primary
                                else MaterialTheme.colorScheme.surfaceVariant
                            )
                            .clickable { selected = cell.gregorian }
                            .padding(8.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Text(
                            PersianCalendar.weekDayLabels()[cell.weekdayIndex],
                            color = if (cell.gregorian == selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                            fontSize = 12.sp
                        )
                        Text(
                            dayLabel(cell, calendarType),
                            color = if (cell.gregorian == selected) Color.White else MaterialTheme.colorScheme.onSurface,
                            fontWeight = FontWeight.Bold
                        )
                    }
                }
            }
        }

        if (viewMode == ViewMode.DAY) {
            Card(
                Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer)
            ) {
                Column(Modifier.padding(16.dp)) {
                    Text(
                        PersianCalendar.formatDisplay(selected, calendarType),
                        style = MaterialTheme.typography.titleLarge
                    )
                    Text(
                        "میلادی: $selected · قمری: ${PersianCalendar.toHijri(selected).format()}",
                        style = MaterialTheme.typography.bodySmall
                    )
                }
            }
        }

        Spacer(Modifier.height(16.dp))
        Row(
            Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                "هشدارهای ${PersianCalendar.formatDisplay(selected, calendarType)}",
                style = MaterialTheme.typography.titleMedium
            )
            TextButton(onClick = { onOpenReminder(null) }) { Text("جدید") }
        }

        LazyColumn(
            verticalArrangement = Arrangement.spacedBy(8.dp),
            modifier = Modifier.weight(1f)
        ) {
            if (dayReminders.isEmpty()) {
                item {
                    Text(
                        "برای این روز هشداری نیست.",
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(vertical = 12.dp)
                    )
                }
            }
            items(dayReminders, key = { it.id }) { r ->
                ReminderDayCard(r) { onOpenReminder(r.id) }
            }
        }
    }
}

@Composable
private fun DayCell(
    cell: PersianCalendar.CalendarDay,
    calendarType: CalendarType,
    selected: Boolean,
    hasReminder: Boolean,
    onClick: () -> Unit,
) {
    val label = dayLabel(cell, calendarType)
    val bg = when {
        selected -> MaterialTheme.colorScheme.primary
        cell.isToday -> MaterialTheme.colorScheme.secondaryContainer
        else -> Color.Transparent
    }
    val fg = when {
        selected -> Color.White
        !cell.isCurrentMonth -> MaterialTheme.colorScheme.onSurface.copy(alpha = 0.3f)
        else -> MaterialTheme.colorScheme.onSurface
    }

    Box(
        Modifier
            .aspectRatio(1f)
            .clip(RoundedCornerShape(10.dp))
            .background(bg)
            .then(
                if (cell.isToday && !selected) {
                    Modifier.border(1.dp, MaterialTheme.colorScheme.primary, RoundedCornerShape(10.dp))
                } else {
                    Modifier
                }
            )
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text(
                label,
                color = fg,
                fontSize = 13.sp,
                fontWeight = if (cell.isToday) FontWeight.Bold else FontWeight.Normal
            )
            if (hasReminder) {
                Box(
                    Modifier
                        .size(5.dp)
                        .clip(CircleShape)
                        .background(if (selected) Color.White else MaterialTheme.colorScheme.primary)
                )
            }
        }
    }
}

private fun dayLabel(cell: PersianCalendar.CalendarDay, type: CalendarType): String = when (type) {
    CalendarType.JALALI -> cell.jalali.day.toString()
    CalendarType.GREGORIAN -> cell.gregorian.dayOfMonth.toString()
    CalendarType.HIJRI -> cell.hijri.day.toString()
}

@Composable
private fun ReminderDayCard(r: ReminderEntity, onClick: () -> Unit) {
    val time = PersianCalendar.parseFlexibleDateTime(r.dueAt)?.let {
        "%02d:%02d".format(it.hour, it.minute)
    } ?: r.dueAt

    Card(
        onClick = onClick,
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(14.dp)
    ) {
        Row(
            Modifier.padding(14.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            androidx.compose.material3.Surface(
                color = MaterialTheme.colorScheme.primaryContainer,
                shape = RoundedCornerShape(10.dp)
            ) {
                Text(
                    time,
                    Modifier.padding(horizontal = 10.dp, vertical = 6.dp),
                    fontWeight = FontWeight.Bold
                )
            }
            Spacer(Modifier.width(12.dp))
            Column(Modifier.weight(1f)) {
                Text(r.title, style = MaterialTheme.typography.titleMedium)
                Text(
                    r.status,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}
