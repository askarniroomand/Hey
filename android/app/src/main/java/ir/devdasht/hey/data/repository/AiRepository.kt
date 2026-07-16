package ir.devdasht.hey.data.repository

import ir.devdasht.hey.data.remote.api.HeyApi
import ir.devdasht.hey.data.remote.dto.AiChatRequest
import ir.devdasht.hey.data.remote.dto.ParseReminderRequest
import ir.devdasht.hey.data.remote.safeApiCall
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class AiRepository @Inject constructor(
    private val api: HeyApi
) {
    suspend fun chat(message: String, conversationId: Long? = null) = safeApiCall {
        val res = api.aiChat(AiChatRequest(message, conversationId))
        require(res.success && res.data != null) { res.message ?: "خطای DevDasht AI" }
        res.data!!
    }

    suspend fun parseReminder(text: String) = safeApiCall {
        val res = api.parseReminder(ParseReminderRequest(text))
        require(res.success) { res.message ?: "خطا" }
        res.data
    }

    suspend fun digest(period: String) = safeApiCall {
        val res = api.digest(period)
        require(res.success) { res.message ?: "خطا" }
        res.data
    }

    suspend fun digestSummary(period: String): Result<String> = digest(period).map { data ->
        data?.summary ?: "خلاصه‌ای موجود نیست."
    }
}
