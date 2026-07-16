package ir.devdasht.hey

import ir.devdasht.hey.core.calendar.PersianCalendar
import org.junit.Assert.*
import org.junit.Test
import java.time.LocalDate

class PersianCalendarTest {

    @Test
    fun `nowruz 1403 is 2024-03-20`() {
        val j = PersianCalendar.toJalali(LocalDate.of(2024, 3, 20))
        assertEquals(1403, j.year)
        assertEquals(1, j.month)
        assertEquals(1, j.day)
    }

    @Test
    fun `fromJalali round trip`() {
        val g = PersianCalendar.fromJalali(1403, 1, 1)
        assertEquals(LocalDate.of(2024, 3, 20), g)
        val j = PersianCalendar.toJalali(g)
        assertEquals(1403, j.year)
        assertEquals(1, j.month)
        assertEquals(1, j.day)
    }

    @Test
    fun `month grid has complete weeks`() {
        val cells = PersianCalendar.monthGridJalali(1403, 1)
        assertTrue(cells.size >= 28)
        assertEquals(0, cells.size % 7)
    }

    @Test
    fun `saturday based index for known saturday`() {
        // 2024-03-23 is Saturday
        val d = LocalDate.of(2024, 3, 23)
        assertEquals(0, PersianCalendar.saturdayBasedIndex(d))
    }

    @Test
    fun `week grid has 7 days`() {
        val week = PersianCalendar.weekGrid(LocalDate.of(2024, 3, 20))
        assertEquals(7, week.size)
        assertEquals(0, week.first().weekdayIndex)
    }

    @Test
    fun `jalali month length farvardin is 31`() {
        assertEquals(31, PersianCalendar.jalaliMonthLength(1403, 1))
    }

    @Test
    fun `parse flexible datetime`() {
        val dt = PersianCalendar.parseFlexibleDateTime("2026-07-17 09:30:00")
        assertNotNull(dt)
        assertEquals(9, dt!!.hour)
        assertEquals(30, dt.minute)
    }

    @Test
    fun `hijri conversion returns positive values`() {
        val h = PersianCalendar.toHijri(LocalDate.of(2024, 3, 20))
        assertTrue(h.year > 1400)
        assertTrue(h.month in 1..12)
        assertTrue(h.day in 1..30)
    }
}
