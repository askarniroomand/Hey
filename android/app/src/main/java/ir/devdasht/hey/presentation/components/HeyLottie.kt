package ir.devdasht.hey.presentation.components

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.size
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.airbnb.lottie.compose.LottieAnimation
import com.airbnb.lottie.compose.LottieCompositionSpec
import com.airbnb.lottie.compose.LottieConstants
import com.airbnb.lottie.compose.animateLottieCompositionAsState
import com.airbnb.lottie.compose.rememberLottieComposition

/**
 * پخش Lottie از assets. اگر فایل نباشد، placeholder نشان می‌دهد.
 */
@Composable
fun HeyLottie(
    assetName: String,
    modifier: Modifier = Modifier,
    iterations: Int = LottieConstants.IterateForever,
) {
    val compositionResult = rememberLottieComposition(LottieCompositionSpec.Asset(assetName))
    val composition by compositionResult
    val progress by animateLottieCompositionAsState(
        composition = composition,
        iterations = iterations,
        isPlaying = composition != null
    )

    Box(modifier = modifier, contentAlignment = Alignment.Center) {
        if (composition != null) {
            LottieAnimation(
                composition = composition,
                progress = { progress },
                modifier = Modifier.fillMaxWidth()
            )
        } else {
            // fallback visual when asset missing
            Text("✨", style = MaterialTheme.typography.displayLarge)
        }
    }
}

@Composable
fun HeyWelcomeLottie(modifier: Modifier = Modifier.size(160.dp)) {
    HeyLottie(assetName = "hey_welcome.json", modifier = modifier)
}
