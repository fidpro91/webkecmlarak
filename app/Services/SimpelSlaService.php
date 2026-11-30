<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\Pengaturan;
use Carbon\Carbon;

class SimpelSlaService
{
    /**
     * Cek apakah suatu tanggal adalah hari kerja (bukan Sabtu/Minggu dan bukan hari_libur).
     */
    public static function isWorkingDay(Carbon $date, ?array $holidayDates = null): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        $holidays = $holidayDates ?? HariLibur::pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
            ->all();

        return !in_array($date->format('Y-m-d'), $holidays, true);
    }

    /**
     * Tambahkan sejumlah hari kerja dari waktu awal dengan melewati akhir pekan & hari_libur.
     */
    public static function addWorkingDays(Carbon $from, int $workingDays): Carbon
    {
        $holidays = HariLibur::pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
            ->all();

        $cursor = $from->copy();
        $added = 0;
        $safety = 0;

        while ($added < max(1, $workingDays) && $safety < 366) {
            $cursor->addDay();
            $safety++;
            if (self::isWorkingDay($cursor, $holidays)) {
                $added++;
            }
        }

        return $cursor;
    }

    /**
     * Hitung target_selesai_at berdasarkan lengkap_at, standar_waktu_menit, pengaturan jam layanan, & hari_libur.
     */
    public static function calculateTargetSelesai(Carbon $lengkapAt, int $standarWaktuMenit): Carbon
    {
        $mode = Pengaturan::get('mode_hitung_sla', 'jam_kalender');

        if ($mode !== 'jam_kerja') {
            $target = $lengkapAt->copy()->addMinutes(max(1, $standarWaktuMenit));
            $holidays = HariLibur::pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
                ->all();

            // Bila jatuh tepat di hari libur resmi pada layanan >= 24 jam, geser ke hari berikutnya
            if ($standarWaktuMenit >= 1440) {
                $guard = 0;
                while (!self::isWorkingDay($target, $holidays) && $guard < 30) {
                    $target->addDay();
                    $guard++;
                }
            }

            return $target;
        }

        // Mode jam_kerja: hitung menit efektif di dalam jam buka s.d. jam tutup loket pada hari kerja
        $jamBuka = Pengaturan::get('jam_buka_loket', '08:00') ?: '08:00';
        $jamTutup = Pengaturan::get('jam_tutup_loket', '15:00') ?: '15:00';
        [$bukaH, $bukaM] = array_map('intval', explode(':', substr($jamBuka, 0, 5)));
        [$tutupH, $tutupM] = array_map('intval', explode(':', substr($jamTutup, 0, 5)));

        $dailyMinutes = max(60, ($tutupH * 60 + $tutupM) - ($bukaH * 60 + $bukaM));
        // Konversi standar 1440 menit (1 hari SPP) menjadi 1 hari kerja penuh bila mode jam_kerja aktif
        $remaining = $standarWaktuMenit >= 1440
            ? intdiv($standarWaktuMenit, 1440) * $dailyMinutes + ($standarWaktuMenit % 1440)
            : max(1, $standarWaktuMenit);

        $holidays = HariLibur::pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
            ->all();

        $cursor = $lengkapAt->copy();
        $safety = 0;

        while ($remaining > 0 && $safety < 366) {
            $safety++;
            if (!self::isWorkingDay($cursor, $holidays)) {
                $cursor->addDay()->setTime($bukaH, $bukaM, 0);
                continue;
            }

            $dayStart = $cursor->copy()->setTime($bukaH, $bukaM, 0);
            $dayEnd = $cursor->copy()->setTime($tutupH, $tutupM, 0);

            if ($cursor->lt($dayStart)) {
                $cursor = $dayStart->copy();
            }

            if ($cursor->gte($dayEnd)) {
                $cursor->addDay()->setTime($bukaH, $bukaM, 0);
                continue;
            }

            $availableToday = (int) $cursor->diffInMinutes($dayEnd);
            if ($remaining <= $availableToday) {
                $cursor->addMinutes($remaining);
                $remaining = 0;
            } else {
                $remaining -= $availableToday;
                $cursor->addDay()->setTime($bukaH, $bukaM, 0);
            }
        }

        return $cursor;
    }
}
