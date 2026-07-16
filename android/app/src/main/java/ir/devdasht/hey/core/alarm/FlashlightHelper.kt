package ir.devdasht.hey.core.alarm

import android.content.Context
import android.hardware.camera2.CameraCharacteristics
import android.hardware.camera2.CameraManager
import android.os.Handler
import android.os.Looper
import dagger.hilt.android.qualifiers.ApplicationContext
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class FlashlightHelper @Inject constructor(
    @ApplicationContext private val context: Context
) {
    private val cameraManager = context.getSystemService(Context.CAMERA_SERVICE) as CameraManager
    private val handler = Handler(Looper.getMainLooper())
    private var cameraId: String? = null
    private var blinking = false
    private var torchOn = false

    init {
        cameraId = cameraManager.cameraIdList.firstOrNull { id ->
            cameraManager.getCameraCharacteristics(id)
                .get(CameraCharacteristics.FLASH_INFO_AVAILABLE) == true
        }
    }

    fun startBlinking() {
        if (cameraId == null || blinking) return
        blinking = true
        blinkLoop()
    }

    private fun blinkLoop() {
        if (!blinking) return
        try {
            torchOn = !torchOn
            cameraManager.setTorchMode(cameraId!!, torchOn)
        } catch (_: Exception) {
            stop()
            return
        }
        handler.postDelayed({ blinkLoop() }, 400)
    }

    fun stop() {
        blinking = false
        handler.removeCallbacksAndMessages(null)
        try {
            cameraId?.let { cameraManager.setTorchMode(it, false) }
        } catch (_: Exception) { }
        torchOn = false
    }
}
