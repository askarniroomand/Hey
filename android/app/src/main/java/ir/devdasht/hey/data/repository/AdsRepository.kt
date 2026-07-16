package ir.devdasht.hey.data.repository

import ir.devdasht.hey.data.remote.api.HeyApi
import ir.devdasht.hey.data.remote.dto.AdDto
import ir.devdasht.hey.data.remote.dto.AdEventRequest
import ir.devdasht.hey.data.remote.safeApiCall
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class AdsRepository @Inject constructor(
    private val api: HeyApi,
) {
    suspend fun load(placement: String = "home"): Result<List<AdDto>> = safeApiCall {
        val res = api.ads(placement)
        require(res.success) { res.message ?: "خطا در دریافت تبلیغات" }
        res.data.orEmpty()
    }

    suspend fun track(adId: Long, event: String) {
        runCatching {
            api.adEvent(AdEventRequest(adId = adId, event = event))
        }
    }
}
