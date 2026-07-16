package ir.devdasht.hey.core.calendar

import java.time.DayOfWeek
import java.time.LocalDate
import java.time.LocalDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import kotlin.math.floor

/**
 * تبدیل و ابزارهای تقویم شمسی / میلادی / قمری (سبک، بدون وابستگی خارجی)
 */
object PersianCalendar {

    private val tehran: ZoneId = ZoneId.of("Asia/Tehran")
    private val jalaliMonths = listOf(
        "فروردین", "اردیبهشت", "خرداد", "تیر", "مرداد", "شهریور",
        "مهر", "آبان", "آذر", "دی", "بهمن", "اسفند"
    )
    private val weekDaysFa = listOf("ش", "ی", "د", "س", "چ", "پ", "ج") // شنبه اول

    data class JalaliDate(val year: Int, val month: Int, val day: Int) {
        fun format(sep: String = "/"): String =
            "%04d%s%02d%s%02d".format(year, sep, month, sep, day)

        fun monthName(): String = jalaliMonths.getOrElse(month - 1) { "$month" }

        fun title(): String = "${monthName()} $year"
    }

    data class HijriDate(val year: Int, val month: Int, val day: Int) {
        private val months = listOf(
            "محرم", "صفر", "ربیع‌الاول", "ربیع‌الثانی", "جمادی‌الاول", "جمادی‌الثانی",
            "رجب", "شعبان", "رمضان", "شوال", "ذی‌القعده", "ذی‌الحجه"
        )
        fun format(sep: String = "/"): String =
            "%04d%s%02d%s%02d".format(year, sep, month, sep, day)
        fun monthName(): String = months.getOrElse(month - 1) { "$month" }
        fun title(): String = "${monthName()} $year"
    }

    data class CalendarDay(
        val gregorian: LocalDate,
        val jalali: JalaliDate,
        val hijri: HijriDate,
        val isCurrentMonth: Boolean,
        val isToday: Boolean,
        val weekdayIndex: Int, // 0=شنبه
    )

    fun todayJalali(): JalaliDate = toJalali(LocalDate.now(tehran))

    fun toJalali(date: LocalDate): JalaliDate {
        val (jy, jm, jd) = gregorianToJalali(date.year, date.monthValue, date.dayOfMonth)
        return JalaliDate(jy, jm, jd)
    }

    fun toHijri(date: LocalDate): HijriDate {
        // Approximation based on Julian day — good enough for UI display
        val jd = toJulianDay(date.year, date.monthValue, date.dayOfMonth)
        val l = jd - 1948440 + 10632
        val n = floor((l - 1) / 10631.0).toInt()
        val l2 = l - 10631 * n + 354
        val j = (floor((10985 - l2) / 5316.0).toInt() *
            floor((50 * l2) / 17719.0).toInt()) +
            (floor(l2 / 5670.0).toInt() * floor((43 * l2) / 15238.0).toInt())
        val l3 = l2 - (floor((30 - j) / 15.0).toInt() * floor((17719 * j) / 50.0).toInt()) -
            (floor(j / 16.0).toInt() * floor((15238 * j) / 43.0).toInt()) + 29
        val m = floor((24 * l3) / 709.0).toInt()
        val d = l3 - floor((709 * m) / 24.0).toInt()
        val y = 30 * n + j - 30
        return HijriDate(y, m, d)
    }

    fun fromJalali(jy: Int, jm: Int, jd: Int): LocalDate {
        val (gy, gm, gd) = jalaliToGregorian(jy, jm, jd)
        return LocalDate.of(gy, gm, gd)
    }

    fun weekDayLabels(): List<String> = weekDaysFa

    /** ایندکس روز هفته با شنبه = 0 */
    fun saturdayBasedIndex(date: LocalDate): Int {
        // Java: MON=1 ... SUN=7 → convert to Sat=0
        return when (date.dayOfWeek) {
            DayOfWeek.SATURDAY -> 0
            DayOfWeek.SUNDAY -> 1
            DayOfWeek.MONDAY -> 2
            DayOfWeek.TUESDAY -> 3
            DayOfWeek.WEDNESDAY -> 4
            DayOfWeek.THURSDAY -> 5
            DayOfWeek.FRIDAY -> 6
        }
    }

    fun monthGridJalali(jy: Int, jm: Int): List<CalendarDay> {
        val first = fromJalali(jy, jm, 1)
        val daysInMonth = jalaliMonthLength(jy, jm)
        val startOffset = saturdayBasedIndex(first)
        val cells = mutableListOf<CalendarDay>()
        val today = LocalDate.now(tehran)

        // leading days from previous month
        for (i in startOffset downTo 1) {
            val d = first.minusDays(i.toLong())
            cells += dayOf(d, isCurrentMonth = false, today)
        }
        for (day in 1..daysInMonth) {
            val d = fromJalali(jy, jm, day)
            cells += dayOf(d, isCurrentMonth = true, today)
        }
        // trailing to fill 6 weeks (42) or at least complete week
        while (cells.size % 7 != 0 || cells.size < 35) {
            val d = cells.last().gregorian.plusDays(1)
            cells += dayOf(d, isCurrentMonth = false, today)
            if (cells.size >= 42) break
        }
        return cells
    }

    fun weekGrid(center: LocalDate = LocalDate.now(tehran)): List<CalendarDay> {
        val idx = saturdayBasedIndex(center)
        val start = center.minusDays(idx.toLong())
        val today = LocalDate.now(tehran)
        return (0..6).map { dayOf(start.plusDays(it.toLong()), true, today) }
    }

    fun formatDisplay(date: LocalDate, type: CalendarType): String = when (type) {
        CalendarType.JALALI -> {
            val j = toJalali(date)
            "${j.day} ${j.monthName()} ${j.year}"
        }
        CalendarType.GREGORIAN -> date.format(DateTimeFormatter.ofPattern("yyyy/MM/dd"))
        CalendarType.HIJRI -> {
            val h = toHijri(date)
            "${h.day} ${h.monthName()} ${h.year}"
        }
    }

    fun formatDateTimeJalali(dateTime: LocalDateTime): String {
        val j = toJalali(dateTime.toLocalDate())
        return "%s %02d:%02d".format(j.format(), dateTime.hour, dateTime.minute)
    }

    fun parseFlexibleDateTime(input: String): LocalDateTime? = try {
        val cleaned = input.replace('T', ' ').trim().take(19)
        when {
            cleaned.length >= 19 -> LocalDateTime.parse(cleaned, DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))
            cleaned.length >= 16 -> LocalDateTime.parse(cleaned, DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm"))
            cleaned.length == 10 -> LocalDate.parse(cleaned).atStartOfDay()
            else -> null
        }
    } catch (_: Exception) {
        null
    }

    private fun dayOf(d: LocalDate, isCurrentMonth: Boolean, today: LocalDate) = CalendarDay(
        gregorian = d,
        jalali = toJalali(d),
        hijri = toHijri(d),
        isCurrentMonth = isCurrentMonth,
        isToday = d == today,
        weekdayIndex = saturdayBasedIndex(d)
    )

    fun jalaliMonthLength(jy: Int, jm: Int): Int {
        if (jm <= 6) return 31
        if (jm <= 11) return 30
        return if (isJalaliLeap(jy)) 30 else 29
    }

    fun isJalaliLeap(jy: Int): Boolean {
        val breaks = listOf(
            -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210,
            1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178
        )
        val bl = breaks.size
        var jp = breaks[0]
        var jump = 0
        var leapJ = -14
        var jy2 = jy
        if (jy2 < jp || jy2 >= breaks[bl - 1]) {
            // fallback
            val r = jy2 % 33
            return r in listOf(1, 5, 9, 13, 17, 22, 26, 30)
        }
        for (i in 1 until bl) {
            val jm = breaks[i]
            jump = jm - jp
            if (jy2 < jm) break
            leapJ += jump / 33 * 8 + (jump % 33) / 4
            jp = jm
        }
        var n = jy2 - jp
        if (jump - n < 6) n = n - jump + ((jump + 4) / 33) * 33
        var leap = (((n + 1) % 33) - 1) % 4
        if (leap == -1) leap = 4
        return leap == 0
    }

    fun gregorianToJalali(gy: Int, gm: Int, gd: Int): IntArray {
        val gDm = intArrayOf(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334)
        val gy2 = if (gm > 2) gy + 1 else gy
        var days = 355666 + 365 * gy + (gy2 + 3) / 4 - (gy2 + 99) / 100 + (gy2 + 399) / 400 + gd + gDm[gm - 1]
        var jy = -1595 + 33 * (days / 12053)
        days %= 12053
        jy += 4 * (days / 1461)
        days %= 1461
        if (days > 365) {
            jy += (days - 1) / 365
            days = (days - 1) % 365
        }
        val jm: Int
        val jd: Int
        if (days < 186) {
            jm = 1 + days / 31
            jd = 1 + days % 31
        } else {
            jm = 7 + (days - 186) / 30
            jd = 1 + (days - 186) % 30
        }
        return intArrayOf(jy, jm, jd)
    }

    fun jalaliToGregorian(jy: Int, jm: Int, jd: Int): IntArray {
        val jy2 = jy + 1595
        var days = -355668 + 365 * jy2 + (jy2 / 33) * 8 + ((jy2 % 33) + 3) / 4 + jd +
            if (jm < 7) (jm - 1) * 31 else (jm - 7) * 30 + 186
        var gy = 400 * (days / 146097)
        days %= 146097
        if (days > 36524) {
            gy += 100 * (--days / 36524)
            days %= 36524
            if (days >= 365) days++
        }
        gy += 4 * (days / 1461)
        days %= 1461
        if (days > 365) {
            gy += (days - 1) / 365
            days = (days - 1) % 365
        }
        val gd = days + 1
        val salA = intArrayOf(
            0, 31,
            if ((gy % 4 == 0 && gy % 100 != 0) || gy % 400 == 0) 29 else 28,
            31, 30, 31, 30, 31, 31, 30, 31, 30, 31
        )
        var gm = 0
        var v = gd
        while (gm < 12 && v > salA[gm + 1]) {
            gm++
            v -= salA[gm]
        }
        return intArrayOf(gy, gm + 1, v)
    }

    private fun toJulianDay(year: Int, month: Int, day: Int): Int {
        val a = (14 - month) / 12
        val y = year + 4800 - a
        val m = month + 12 * a - 3
        return day + (153 * m + 2) / 5 + 365 * y + y / 4 - y / 100 + y / 400 - 32045
    }
}

enum class CalendarType { JALALI, GREGORIAN, HIJRI }
