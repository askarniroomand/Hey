package ir.devdasht.hey.core.navigation

import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.SmartToy
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import ir.devdasht.hey.R
import ir.devdasht.hey.presentation.ai.AiChatScreen
import ir.devdasht.hey.presentation.auth.ForgotPasswordScreen
import ir.devdasht.hey.presentation.auth.LoginScreen
import ir.devdasht.hey.presentation.auth.RegisterScreen
import ir.devdasht.hey.presentation.auth.SessionState
import ir.devdasht.hey.presentation.calendar.CalendarScreen
import ir.devdasht.hey.presentation.home.HomeScreen
import ir.devdasht.hey.presentation.onboarding.OnboardingScreen
import ir.devdasht.hey.presentation.profile.ProfileScreen
import ir.devdasht.hey.presentation.reminder.ReminderEditScreen
import ir.devdasht.hey.presentation.reminder.ReminderListScreen

sealed class Route(val path: String) {
    data object Login : Route("login")
    data object ForgotPassword : Route("forgot_password")
    data object Register : Route("register")
    data object Onboarding : Route("onboarding")
    data object Main : Route("main")
    data object Home : Route("home")
    data object Calendar : Route("calendar")
    data object Ai : Route("ai")
    data object Profile : Route("profile")
    data object ReminderList : Route("reminders")
    data object ReminderEdit : Route("reminders/edit?id={id}") {
        fun create(id: Long? = null) =
            if (id == null) "reminders/edit" else "reminders/edit?id=$id"
    }
}

private data class Tab(val route: String, val labelRes: Int, val icon: ImageVector)

@Composable
fun HeyNavGraph(session: SessionState) {
    val start = when {
        !session.isLoggedIn -> Route.Login.path
        !session.onboardingDone -> Route.Onboarding.path
        else -> Route.Main.path
    }
    val navController = rememberNavController()

    NavHost(navController = navController, startDestination = start) {
        composable(Route.Login.path) {
            LoginScreen(
                onLoggedIn = { onboardingDone ->
                    val dest = if (onboardingDone) Route.Main.path else Route.Onboarding.path
                    navController.navigate(dest) {
                        popUpTo(Route.Login.path) { inclusive = true }
                    }
                },
                onRegister = { navController.navigate(Route.Register.path) },
                onForgotPassword = { navController.navigate(Route.ForgotPassword.path) }
            )
        }
        composable(Route.ForgotPassword.path) {
            ForgotPasswordScreen(onBack = { navController.popBackStack() })
        }
        composable(Route.Register.path) {
            RegisterScreen(
                onRegistered = {
                    navController.navigate(Route.Onboarding.path) {
                        popUpTo(Route.Login.path) { inclusive = true }
                    }
                },
                onBack = { navController.popBackStack() }
            )
        }
        composable(Route.Onboarding.path) {
            OnboardingScreen(
                prefillName = session.userName,
                onFinished = {
                    navController.navigate(Route.Main.path) {
                        popUpTo(0) { inclusive = true }
                    }
                }
            )
        }
        composable(Route.Main.path) {
            MainScaffold(
                onOpenReminder = { id -> navController.navigate(Route.ReminderEdit.create(id)) },
                onOpenList = { navController.navigate(Route.ReminderList.path) }
            )
        }
        composable(Route.ReminderList.path) {
            ReminderListScreen(
                onBack = { navController.popBackStack() },
                onEdit = { id -> navController.navigate(Route.ReminderEdit.create(id)) }
            )
        }
        composable("reminders/edit") {
            ReminderEditScreen(reminderId = null, onBack = { navController.popBackStack() })
        }
        composable("reminders/edit?id={id}") { entry ->
            val id = entry.arguments?.getString("id")?.toLongOrNull()
            ReminderEditScreen(reminderId = id, onBack = { navController.popBackStack() })
        }
    }
}

@Composable
private fun MainScaffold(
    onOpenReminder: (Long?) -> Unit,
    onOpenList: () -> Unit,
) {
    val tabs = listOf(
        Tab(Route.Home.path, R.string.nav_home, Icons.Default.Home),
        Tab(Route.Calendar.path, R.string.nav_calendar, Icons.Default.CalendarMonth),
        Tab(Route.Ai.path, R.string.nav_ai, Icons.Default.SmartToy),
        Tab(Route.Profile.path, R.string.nav_profile, Icons.Default.Person),
    )
    val navController = rememberNavController()
    val backStack by navController.currentBackStackEntryAsState()
    val current = backStack?.destination?.route

    Scaffold(
        bottomBar = {
            NavigationBar {
                tabs.forEach { tab ->
                    NavigationBarItem(
                        selected = current == tab.route,
                        onClick = {
                            navController.navigate(tab.route) {
                                popUpTo(navController.graph.findStartDestination().id) {
                                    saveState = true
                                }
                                launchSingleTop = true
                                restoreState = true
                            }
                        },
                        icon = { Icon(tab.icon, contentDescription = null) },
                        label = { Text(stringResource(tab.labelRes)) }
                    )
                }
            }
        },
        floatingActionButton = {
            if (current == Route.Home.path || current == Route.Calendar.path) {
                ExtendedFloatingActionButton(
                    onClick = { onOpenReminder(null) },
                    icon = { Icon(Icons.Default.Add, contentDescription = null) },
                    text = { Text("هشدار جدید") }
                )
            }
        }
    ) { padding ->
        NavHost(
            navController = navController,
            startDestination = Route.Home.path,
            modifier = Modifier.padding(padding)
        ) {
            composable(Route.Home.path) {
                HomeScreen(
                    onOpenList = onOpenList,
                    onOpenReminder = onOpenReminder,
                    onOpenAi = {
                        navController.navigate(Route.Ai.path) { launchSingleTop = true }
                    }
                )
            }
            composable(Route.Calendar.path) {
                CalendarScreen(onOpenReminder = onOpenReminder)
            }
            composable(Route.Ai.path) { AiChatScreen() }
            composable(Route.Profile.path) { ProfileScreen() }
        }
    }
}
