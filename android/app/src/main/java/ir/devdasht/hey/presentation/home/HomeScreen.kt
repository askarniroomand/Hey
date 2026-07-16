package ir.devdasht.hey.presentation.home

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AutoAwesome
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material3.*
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import coil.compose.AsyncImage
import ir.devdasht.hey.core.alarm.AlarmScheduler
import ir.devdasht.hey.core.calendar.CalendarType
import ir.devdasht.hey.core.calendar.PersianCalendar
import ir.devdasht.hey.data.remote.dto.AdDto
import ir.devdasht.hey.presentation.components.ShimmerBox
import java.time.LocalDate

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(
    onOpenList: () -> Unit,
    onOpenReminder: (Long?) -> Unit,
    onOpenAi: () -> Unit,
    vm: HomeViewModel = hiltViewModel()
) {
    val state by vm.state.collectAsState()
    var pendingDeleteId by remember { mutableStateOf<Long?>(null) }
    val context = LocalContext.current

    LaunchedEffect(Unit) { vm.refresh() }

    if (pendingDeleteId != null) {
        AlertDialog(
            onDismissRequest = { pendingDeleteId = null },
            title = { Text("حذف هشدار") },
            text = { Text("این هشدار حذف شود؟") },
            confirmButton = {
                TextButton(
                    onClick = {
                        pendingDeleteId?.let { vm.deleteReminder(it) }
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

    state.interstitial?.let { ad ->
        AlertDialog(
            onDismissRequest = { vm.dismissInterstitial() },
            title = { Text(ad.title ?: "پیشنهاد") },
            text = {
                Column {
                    if (!ad.imageUrl.isNullOrBlank()) {
                        AsyncImage(
                            model = ad.imageUrl,
                            contentDescription = ad.title,
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(140.dp)
                                .clip(RoundedCornerShape(12.dp)),
                            contentScale = ContentScale.Crop
                        )
                        Spacer(Modifier.height(8.dp))
                    }
                    if (!ad.content.isNullOrBlank()) {
                        Text(ad.content!!)
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = {
                    vm.onAdClick(ad)
                    ad.clickUrl?.takeIf { it.isNotBlank() }?.let { url ->
                        runCatching {
                            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
                        }
                    }
                    vm.dismissInterstitial()
                }) { Text("مشاهده") }
            },
            dismissButton = {
                TextButton(onClick = { vm.dismissInterstitial() }) { Text("بستن") }
            }
        )
    }

    PullToRefreshBox(isRefreshing = state.loading, onRefresh = vm::refresh) {
        LazyColumn(
            Modifier.fillMaxSize().padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            item {
                Box(
                    Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(24.dp))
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
                            "سلام ${state.userName.ifBlank { "دوست من" }} 👋",
                            style = MaterialTheme.typography.headlineMedium,
                            color = Color.White
                        )
                        Text(
                            "DevDasht AI کنارت هست تا هیچی فراموش نشه",
                            color = Color.White.copy(alpha = 0.9f)
                        )
                        Text(
                            PersianCalendar.formatDisplay(LocalDate.now(), CalendarType.JALALI),
                            color = Color.White.copy(alpha = 0.85f),
                            style = MaterialTheme.typography.bodySmall
                        )
                        Spacer(Modifier.height(12.dp))
                        FilledTonalButton(onClick = onOpenAi) {
                            Icon(Icons.Default.AutoAwesome, null)
                            Spacer(Modifier.width(8.dp))
                            Text("ثبت با هوش مصنوعی")
                        }
                    }
                }
            }

            // تبلیغات پنل مدیریت
            items(state.ads, key = { "ad-${it.id}" }) { ad ->
                AdBannerCard(
                    ad = ad,
                    onOpen = {
                        vm.onAdClick(ad)
                        ad.clickUrl?.takeIf { it.isNotBlank() }?.let { url ->
                            runCatching {
                                context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
                            }
                        }
                    },
                    onClose = { /* فقط نمایشی؛ بستن محلی */ }
                )
            }

            item {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    StatChip("امروز", state.today, Modifier.weight(1f))
                    StatChip("فردا", state.tomorrow, Modifier.weight(1f))
                    StatChip("هفته", state.week, Modifier.weight(1f))
                    StatChip("عقب‌افتاده", state.overdue, Modifier.weight(1f), highlight = true)
                }
            }

            item {
                Row(
                    Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text("نزدیک‌ترین‌ها", style = MaterialTheme.typography.titleLarge)
                    TextButton(onClick = onOpenList) { Text("همه") }
                }
            }

            if (state.error != null) {
                item { Text(state.error!!, color = MaterialTheme.colorScheme.error) }
            }

            if (state.loading && state.upcoming.isEmpty()) {
                items(3) { ShimmerBox(height = 88.dp) }
            }

            items(state.upcoming, key = { it.id }) { item ->
                val dueLabel = PersianCalendar.parseFlexibleDateTime(item.dueAt)?.let {
                    PersianCalendar.formatDateTimeJalali(it)
                } ?: item.dueAt
                val rep = AlarmScheduler.repeatLabelFa(item.repeatType)
                Card(
                    Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(16.dp)
                ) {
                    Row(
                        Modifier.padding(horizontal = 8.dp, vertical = 8.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(
                            Modifier
                                .weight(1f)
                                .clickable { onOpenReminder(item.id) }
                                .padding(8.dp)
                        ) {
                            Text(item.title, style = MaterialTheme.typography.titleLarge)
                            if (!item.description.isNullOrBlank()) {
                                Text(item.description!!, style = MaterialTheme.typography.bodyMedium)
                            }
                            Text(
                                dueLabel,
                                style = MaterialTheme.typography.labelLarge,
                                color = MaterialTheme.colorScheme.primary
                            )
                            if (rep.isNotBlank()) {
                                Text(
                                    "🔁 $rep",
                                    style = MaterialTheme.typography.labelMedium,
                                    color = MaterialTheme.colorScheme.tertiary
                                )
                            }
                        }
                        IconButton(onClick = { pendingDeleteId = item.id }) {
                            Icon(
                                Icons.Default.Delete,
                                contentDescription = "حذف",
                                tint = MaterialTheme.colorScheme.error
                            )
                        }
                    }
                }
            }

            if (state.upcoming.isEmpty() && !state.loading) {
                item {
                    Text(
                        "هنوز هشداری نداری. با دکمه + یا DevDasht AI یکی بساز!",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        }
    }
}

@Composable
private fun AdBannerCard(
    ad: AdDto,
    onOpen: () -> Unit,
    onClose: () -> Unit,
) {
    ElevatedCard(
        onClick = onOpen,
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.elevatedCardColors(
            containerColor = MaterialTheme.colorScheme.secondaryContainer
        )
    ) {
        Column {
            if (!ad.imageUrl.isNullOrBlank()) {
                AsyncImage(
                    model = ad.imageUrl,
                    contentDescription = ad.title,
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(120.dp),
                    contentScale = ContentScale.Crop
                )
            }
            Row(
                Modifier.padding(14.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Column(Modifier.weight(1f)) {
                    Text(
                        "تبلیغ",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.primary
                    )
                    Text(
                        ad.title ?: "",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold
                    )
                    if (!ad.content.isNullOrBlank()) {
                        Text(
                            ad.content!!,
                            style = MaterialTheme.typography.bodySmall,
                            maxLines = 2
                        )
                    }
                }
                IconButton(onClick = onClose) {
                    Icon(Icons.Default.Close, contentDescription = "بستن")
                }
            }
        }
    }
}

@Composable
private fun StatChip(
    label: String,
    value: Int,
    modifier: Modifier = Modifier,
    highlight: Boolean = false
) {
    Surface(
        modifier = modifier,
        shape = RoundedCornerShape(16.dp),
        color = if (highlight) MaterialTheme.colorScheme.errorContainer
        else MaterialTheme.colorScheme.surfaceVariant,
        tonalElevation = 1.dp
    ) {
        Column(
            Modifier.padding(vertical = 12.dp, horizontal = 6.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                "$value",
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold
            )
            Text(label, style = MaterialTheme.typography.labelMedium)
        }
    }
}
