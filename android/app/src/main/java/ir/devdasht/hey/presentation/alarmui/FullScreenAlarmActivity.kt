package ir.devdasht.hey.presentation.alarmui

import android.media.AudioAttributes
import android.media.MediaPlayer
import android.media.RingtoneManager
import android.os.Build
import android.os.Bundle
import android.os.CountDownTimer
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import android.view.WindowManager
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import dagger.hilt.android.AndroidEntryPoint
import ir.devdasht.hey.core.alarm.AlarmScheduler
import ir.devdasht.hey.core.alarm.FlashlightHelper
import ir.devdasht.hey.core.theme.HeyTheme
import ir.devdasht.hey.core.tts.TtsHelper
import ir.devdasht.hey.data.repository.ReminderRepository
import kotlinx.coroutines.launch
import javax.inject.Inject

@AndroidEntryPoint
class FullScreenAlarmActivity : ComponentActivity() {

    @Inject lateinit var tts: TtsHelper
    @Inject lateinit var repo: ReminderRepository
    @Inject lateinit var flashlight: FlashlightHelper
    @Inject lateinit var alarmScheduler: AlarmScheduler

    private var mediaPlayer: MediaPlayer? = null
    private var vibrator: Vibrator? = null
    private var handled = false
    private var countDown: CountDownTimer? = null

    private var reminderId: Long = -1L
    private var title: String = "هشدار"
    private var desc: String? = null
    private var attempt: Int = 0

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true)
            setTurnScreenOn(true)
        }
        window.addFlags(
            WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON or
                WindowManager.LayoutParams.FLAG_ALLOW_LOCK_WHILE_SCREEN_ON
        )

        reminderId = intent.getLongExtra(AlarmScheduler.EXTRA_ID, -1L)
        title = intent.getStringExtra(AlarmScheduler.EXTRA_TITLE) ?: "هشدار"
        desc = intent.getStringExtra(AlarmScheduler.EXTRA_DESC)
        attempt = intent.getIntExtra(AlarmScheduler.EXTRA_ATTEMPT, 0)

        startAlarmEffects()
        val speakPrefix = if (attempt > 0) "یادآوری مجدد. " else "یادآوری. "
        tts.speak(speakPrefix + title)

        // اگر تا ۶۰ ثانیه پاسخ نداد → re-alert و بسته شدن
        countDown = object : CountDownTimer(60_000, 1000) {
            override fun onTick(millisUntilFinished: Long) {}
            override fun onFinish() {
                if (!handled) {
                    scheduleMissedReAlert()
                    stopAlarmEffects()
                    finish()
                }
            }
        }.start()

        setContent {
            HeyTheme {
                val scope = rememberCoroutineScope()
                var remaining by remember { mutableIntStateOf(60) }
                LaunchedEffect(Unit) {
                    while (remaining > 0 && !handled) {
                        kotlinx.coroutines.delay(1000)
                        remaining--
                    }
                }

                FullScreenAlarmContent(
                    title = title,
                    description = desc,
                    attempt = attempt,
                    remainingSec = remaining,
                    onDone = {
                        handled = true
                        scope.launch {
                            if (reminderId > 0) {
                                // action خودش برای تکراری‌ها نوبت بعد را زمان‌بندی می‌کند
                                repo.action(reminderId, "done")
                            }
                            stopAlarmEffects()
                            finish()
                        }
                    },
                    onSnooze = { minutes ->
                        handled = true
                        scope.launch {
                            if (reminderId > 0) {
                                repo.action(reminderId, "snooze", minutes)
                            }
                            stopAlarmEffects()
                            finish()
                        }
                    },
                    onDismiss = {
                        handled = true
                        scheduleMissedReAlert()
                        stopAlarmEffects()
                        finish()
                    }
                )
            }
        }
    }

    private fun scheduleMissedReAlert() {
        if (reminderId <= 0) return
        // ثبت missed در سرور (best-effort) + زمان‌بندی مجدد محلی
        Thread {
            try {
                // fire-and-forget via blocking call off main — repository is suspend so use runBlocking light
                kotlinx.coroutines.runBlocking {
                    repo.action(reminderId, "missed")
                }
            } catch (_: Exception) { }
        }.start()

        alarmScheduler.scheduleReAlert(
            reminderId = reminderId,
            title = title,
            description = desc,
            delayMinutes = AlarmScheduler.REALERT_DELAY_MIN,
            attempt = attempt + 1
        )
    }

    private fun startAlarmEffects() {
        try {
            val uri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM)
                ?: RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
            mediaPlayer = MediaPlayer().apply {
                setDataSource(this@FullScreenAlarmActivity, uri)
                setAudioAttributes(
                    AudioAttributes.Builder()
                        .setUsage(AudioAttributes.USAGE_ALARM)
                        .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                        .build()
                )
                isLooping = true
                prepare()
                start()
            }
        } catch (_: Exception) { }

        vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            getSystemService(VibratorManager::class.java).defaultVibrator
        } else {
            @Suppress("DEPRECATION")
            getSystemService(VIBRATOR_SERVICE) as Vibrator
        }
        vibrator?.vibrate(
            VibrationEffect.createWaveform(longArrayOf(0, 600, 250, 600, 250, 800), 0)
        )

        flashlight.startBlinking()
    }

    private fun stopAlarmEffects() {
        countDown?.cancel()
        try {
            mediaPlayer?.stop()
            mediaPlayer?.release()
        } catch (_: Exception) { }
        mediaPlayer = null
        vibrator?.cancel()
        flashlight.stop()
        tts.stop()
    }

    override fun onDestroy() {
        if (!handled) {
            // بستن ناگهانی بدون پاسخ → re-alert
            scheduleMissedReAlert()
        }
        stopAlarmEffects()
        super.onDestroy()
    }
}

@Composable
private fun FullScreenAlarmContent(
    title: String,
    description: String?,
    attempt: Int,
    remainingSec: Int,
    onDone: () -> Unit,
    onSnooze: (Int) -> Unit,
    onDismiss: () -> Unit,
) {
    var showSnooze by remember { mutableStateOf(false) }

    Box(
        Modifier
            .fillMaxSize()
            .background(
                Brush.verticalGradient(listOf(Color(0xFF7C4DFF), Color(0xFF00BCD4)))
            ),
        contentAlignment = Alignment.Center
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally,
            modifier = Modifier.padding(24.dp)
        ) {
            Text(
                if (attempt > 0) "🔔 یادآوری مجدد (${attempt + 1})" else "⏰ هشدار Hey",
                color = Color.White,
                style = MaterialTheme.typography.titleLarge
            )
            Spacer(Modifier.height(8.dp))
            Text(
                "پاسخ خودکار تا $remainingSec ثانیه",
                color = Color.White.copy(0.85f),
                style = MaterialTheme.typography.bodyMedium
            )
            Spacer(Modifier.height(20.dp))
            Text(
                title,
                color = Color.White,
                style = MaterialTheme.typography.displayLarge,
                fontWeight = FontWeight.Bold
            )
            if (!description.isNullOrBlank()) {
                Spacer(Modifier.height(8.dp))
                Text(description, color = Color.White.copy(0.9f), style = MaterialTheme.typography.bodyLarge)
            }
            Spacer(Modifier.height(36.dp))

            Button(
                onClick = onDone,
                modifier = Modifier.fillMaxWidth().height(56.dp),
                shape = RoundedCornerShape(16.dp),
                colors = ButtonDefaults.buttonColors(containerColor = Color.White, contentColor = Color(0xFF5E35B1))
            ) { Text("انجام شد ✓", fontWeight = FontWeight.Bold) }

            Spacer(Modifier.height(10.dp))
            OutlinedButton(
                onClick = { showSnooze = true },
                modifier = Modifier.fillMaxWidth().height(52.dp),
                shape = RoundedCornerShape(16.dp),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White)
            ) { Text("تعویق (Snooze)") }

            Spacer(Modifier.height(10.dp))
            TextButton(onClick = onDismiss) {
                Text("بعداً یادآوری کن", color = Color.White.copy(0.9f))
            }

            Spacer(Modifier.height(16.dp))
            Text("DevDasht AI مواظبت هست 🌟", color = Color.White.copy(0.8f))
        }
    }

    if (showSnooze) {
        AlertDialog(
            onDismissRequest = { showSnooze = false },
            title = { Text("چقدر تعویق؟") },
            text = {
                Column {
                    listOf(5, 10, 15, 30, 60).forEach { m ->
                        TextButton(onClick = {
                            showSnooze = false
                            onSnooze(m)
                        }) { Text("$m دقیقه") }
                    }
                }
            },
            confirmButton = {},
            dismissButton = {
                TextButton(onClick = { showSnooze = false }) { Text("بستن") }
            }
        )
    }
}
