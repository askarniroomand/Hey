package ir.devdasht.hey.data.remote

import com.squareup.moshi.Moshi
import com.squareup.moshi.Types
import ir.devdasht.hey.data.remote.dto.ApiResponse
import retrofit2.HttpException
import java.io.IOException
import java.net.SocketTimeoutException
import java.net.UnknownHostException

/**
 * اجرای امن فراخوانی API — پیام خطای فارسی از body سرور
 */
suspend fun <T> safeApiCall(block: suspend () -> T): Result<T> = try {
    Result.success(block())
} catch (e: HttpException) {
    Result.failure(Exception(parseHttpError(e)))
} catch (e: SocketTimeoutException) {
    Result.failure(Exception("زمان انتظار سرور تمام شد. دوباره تلاش کنید."))
} catch (e: UnknownHostException) {
    Result.failure(Exception("سرور در دسترس نیست. اینترنت یا آدرس API را بررسی کنید."))
} catch (e: IOException) {
    Result.failure(Exception("خطای شبکه: ${e.message ?: "اتصال برقرار نشد"}"))
} catch (e: Exception) {
    val msg = e.message.orEmpty()
    when {
        msg.contains("Expected BEGIN", ignoreCase = true) ||
            msg.contains("JSON", ignoreCase = true) ->
            Result.failure(Exception("پاسخ سرور نامعتبر است. ممکن است API به‌روز نباشد."))
        else -> Result.failure(Exception(msg.ifBlank { "خطای ناشناخته" }))
    }
}

private fun parseHttpError(e: HttpException): String {
    val code = e.code()
    val raw = try {
        e.response()?.errorBody()?.string()
    } catch (_: Exception) {
        null
    }
    if (!raw.isNullOrBlank()) {
        try {
            val moshi = Moshi.Builder().build()
            val type = Types.newParameterizedType(ApiResponse::class.java, Any::class.java)
            val adapter = moshi.adapter<ApiResponse<Any>>(type)
            val parsed = adapter.fromJson(raw)
            if (!parsed?.message.isNullOrBlank()) {
                return parsed!!.message!!
            }
        } catch (_: Exception) {
            // fallthrough
        }
        // simple message extract
        val m = Regex("\"message\"\\s*:\\s*\"([^\"]+)\"").find(raw)
        if (m != null) return m.groupValues[1]
    }
    return when (code) {
        401 -> "نشست منقضی شده. لطفاً دوباره وارد شوید."
        403 -> "دسترسی مجاز نیست"
        404 -> "مسیر API یافت نشد"
        422 -> "اطلاعات ارسالی ناقص یا نامعتبر است"
        429 -> "تعداد درخواست زیاد است. کمی صبر کنید"
        500, 502, 503 -> "خطای سرور ($code). بعداً تلاش کنید"
        else -> "خطای ارتباط با سرور (HTTP $code)"
    }
}
