package ir.devdasht.hey.core.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

enum class ThemeMode { Light, Dark, System }

data class ThemeColorSeed(val name: String, val primary: Color, val secondary: Color)

val ThemeColors = listOf(
    ThemeColorSeed("purple", Color(0xFF7C4DFF), Color(0xFF00BCD4)),
    ThemeColorSeed("blue", Color(0xFF2196F3), Color(0xFF00BCD4)),
    ThemeColorSeed("teal", Color(0xFF009688), Color(0xFF4CAF50)),
    ThemeColorSeed("pink", Color(0xFFE91E63), Color(0xFFFF9800)),
    ThemeColorSeed("orange", Color(0xFFFF5722), Color(0xFFFFC107)),
)

@Composable
fun HeyTheme(
    themeMode: String = "system",
    themeColor: String = "purple",
    content: @Composable () -> Unit
) {
    val seed = ThemeColors.find { it.name == themeColor } ?: ThemeColors.first()
    val dark = when (themeMode.lowercase()) {
        "light" -> false
        "dark" -> true
        else -> isSystemInDarkTheme()
    }

    val colors = if (dark) {
        darkColorScheme(
            primary = seed.primary,
            secondary = seed.secondary,
            tertiary = seed.secondary,
            background = Color(0xFF121212),
            surface = Color(0xFF1E1E1E),
        )
    } else {
        lightColorScheme(
            primary = seed.primary,
            secondary = seed.secondary,
            tertiary = seed.secondary,
            background = Color(0xFFF4F6FB),
            surface = Color.White,
        )
    }

    MaterialTheme(
        colorScheme = colors,
        typography = HeyTypography,
        content = content
    )
}
