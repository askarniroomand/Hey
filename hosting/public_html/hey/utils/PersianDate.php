<?php
declare(strict_types=1);

namespace Hey\Utils;

/**
 * Lightweight Jalali converter for server-side display (admin).
 */
final class PersianDate
{
    public static function toJalali(string $gregorianYmd, string $sep = '/'): string
    {
        $ts = strtotime($gregorianYmd);
        if ($ts === false) {
            return $gregorianYmd;
        }
        $gy = (int) gmdate('Y', $ts);
        $gm = (int) gmdate('n', $ts);
        $gd = (int) gmdate('j', $ts);
        [$jy, $jm, $jd] = self::gregorianToJalali($gy, $gm, $gd);
        return sprintf('%04d%s%02d%s%02d', $jy, $sep, $jm, $sep, $jd);
    }

    /** @return array{0:int,1:int,2:int} */
    public static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }
}
