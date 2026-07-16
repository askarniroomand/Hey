package ir.devdasht.hey

import ir.devdasht.hey.core.alarm.AlarmScheduler
import org.junit.Assert.*
import org.junit.Test

class AlarmSchedulerTest {

    @Test
    fun `preset to minutes mapping`() {
        assertEquals(0, AlarmScheduler.presetToMinutes("at_time"))
        assertEquals(5, AlarmScheduler.presetToMinutes("5m"))
        assertEquals(10, AlarmScheduler.presetToMinutes("10m"))
        assertEquals(30, AlarmScheduler.presetToMinutes("30m"))
        assertEquals(60, AlarmScheduler.presetToMinutes("1h"))
        assertEquals(180, AlarmScheduler.presetToMinutes("3h"))
        assertEquals(1440, AlarmScheduler.presetToMinutes("1d"))
        assertEquals(10080, AlarmScheduler.presetToMinutes("1w"))
        assertNull(AlarmScheduler.presetToMinutes("custom"))
    }

    @Test
    fun `realert constants are sane`() {
        assertTrue(AlarmScheduler.REALERT_DELAY_MIN >= 1)
        assertTrue(AlarmScheduler.MAX_REALERT >= 1)
        assertTrue(AlarmScheduler.MAX_REALERT <= 10)
    }
}
