package ir.devdasht.hey

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.core.view.WindowCompat
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import dagger.hilt.android.AndroidEntryPoint
import ir.devdasht.hey.core.navigation.HeyNavGraph
import ir.devdasht.hey.core.permissions.PermissionHelper
import ir.devdasht.hey.core.theme.HeyTheme
import ir.devdasht.hey.presentation.auth.SessionViewModel
import ir.devdasht.hey.service.AdminBroadcastSync
import ir.devdasht.hey.service.DeviceRegistrar
import javax.inject.Inject

@AndroidEntryPoint
class MainActivity : ComponentActivity() {

    @Inject lateinit var deviceRegistrar: DeviceRegistrar
    @Inject lateinit var broadcastSync: AdminBroadcastSync

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        WindowCompat.getInsetsController(window, window.decorView).isAppearanceLightStatusBars = true
        window.decorView.layoutDirection = android.view.View.LAYOUT_DIRECTION_RTL

        // اعلان + آلارم دقیق + بک‌گراند
        if (!PermissionHelper.hasNotifications(this)) {
            PermissionHelper.requestNotifications(this)
        }
        if (!PermissionHelper.canScheduleExactAlarms(this)) {
            PermissionHelper.openExactAlarmSettings(this)
        }

        setContent {
            val sessionVm: SessionViewModel = hiltViewModel()
            val session by sessionVm.state.collectAsStateWithLifecycle()

            LaunchedEffect(session.isLoggedIn) {
                if (session.isLoggedIn) {
                    runCatching { deviceRegistrar.registerIfLoggedIn() }
                    runCatching { broadcastSync.sync() }
                    if (!PermissionHelper.isIgnoringBatteryOptimizations(this@MainActivity)) {
                        PermissionHelper.requestIgnoreBatteryOptimizations(this@MainActivity)
                    }
                }
            }

            HeyTheme(themeMode = session.themeMode, themeColor = session.themeColor) {
                Surface(
                    modifier = Modifier.fillMaxSize(),
                    color = MaterialTheme.colorScheme.background
                ) {
                    if (!session.hydrated) {
                        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                            CircularProgressIndicator()
                        }
                    } else {
                        HeyNavGraph(session = session)
                    }
                }
            }
        }
    }
}
