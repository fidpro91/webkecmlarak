<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\HasilSkm;
use App\Models\JadwalPetugas;
use App\Models\JenisLayanan;
use App\Models\Pengaduan;
use App\Models\Permohonan;
use App\Models\TindakLanjut;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExecutiveDashboardController extends Controller
{
    public function index(): View
    {
        $now = now();

        // 1. Jumlah berkas per layanan & status + rata-rata waktu penyelesaian per layanan
        $layananList = JenisLayanan::orderBy('urutan')->orderBy('id')->get();
        $allPermohonan = Permohonan::select([
            'id',
            'jenis_layanan_id',
            'status',
            'diajukan_at',
            'lengkap_at',
            'target_selesai_at',
            'selesai_at',
        ])->get();

        $rekapPerLayanan = $layananList->map(function (JenisLayanan $lay) use ($allPermohonan) {
            $items = $allPermohonan->where('jenis_layanan_id', $lay->id);
            $completed = $items->whereIn('status', ['selesai', 'diambil'])->filter(fn ($p) => $p->selesai_at !== null);

            $durations = $completed->map(function ($p) {
                $start = $p->lengkap_at ?? $p->diajukan_at;
                return ($start && $p->selesai_at && $p->selesai_at->gte($start))
                    ? (int) $start->diffInMinutes($p->selesai_at)
                    : null;
            })->filter(fn ($v) => $v !== null);

            $onTime = $completed->filter(fn ($p) => !$p->target_selesai_at || $p->selesai_at->lte($p->target_selesai_at))->count();

            return [
                'kode' => $lay->kode,
                'nama' => $lay->nama,
                'standar_waktu' => $lay->standar_waktu_teks,
                'total' => $items->count(),
                'menunggu' => $items->whereIn('status', ['diajukan', 'diperiksa', 'perlu_perbaikan'])->count(),
                'proses' => $items->whereIn('status', ['lengkap', 'diparaf', 'diproses'])->count(),
                'selesai' => $items->whereIn('status', ['selesai', 'diambil'])->count(),
                'ditolak' => $items->whereIn('status', ['ditolak', 'dibatalkan'])->count(),
                'rata_menit' => $durations->isNotEmpty() ? (int) round($durations->avg()) : null,
                'tepat_waktu_pct' => $completed->count() > 0 ? round(($onTime / $completed->count()) * 100, 1) : null,
            ];
        });

        // 2 & 3. Persentase selesai tepat waktu menurut SPP & Rata-rata lama penyelesaian keseluruhan
        $completedAll = $allPermohonan->whereIn('status', ['selesai', 'diambil'])->filter(fn ($p) => $p->selesai_at !== null);
        $completedWithTarget = $completedAll->filter(fn ($p) => $p->target_selesai_at !== null);
        $onTimeCount = $completedWithTarget->filter(fn ($p) => $p->selesai_at->lte($p->target_selesai_at))->count();

        $persenTepatWaktu = $completedWithTarget->count() > 0
            ? round(($onTimeCount / $completedWithTarget->count()) * 100, 1)
            : 100.0;

        $allDurations = $completedAll->map(function ($p) {
            $start = $p->lengkap_at ?? $p->diajukan_at;
            return ($start && $p->selesai_at && $p->selesai_at->gte($start))
                ? (int) $start->diffInMinutes($p->selesai_at)
                : null;
        })->filter(fn ($v) => $v !== null);

        $rataMenitTotal = $allDurations->isNotEmpty() ? (int) round($allDurations->avg()) : 0;

        // 4. Berkas mendekati batas (<= 4 jam lagi) & melewati batas SLA, serta antrean TTD Camat/Sekcam
        $berkasMelewatiBatas = Permohonan::with(['jenisLayanan', 'pemohon'])
            ->whereNotNull('target_selesai_at')
            ->where('target_selesai_at', '<', $now)
            ->whereNotIn('status', ['selesai', 'diambil', 'ditolak', 'dibatalkan'])
            ->orderBy('target_selesai_at')
            ->limit(10)
            ->get();

        $berkasMendekatiBatas = Permohonan::with(['jenisLayanan', 'pemohon'])
            ->whereNotNull('target_selesai_at')
            ->whereBetween('target_selesai_at', [$now, $now->copy()->addHours(4)])
            ->whereNotIn('status', ['selesai', 'diambil', 'ditolak', 'dibatalkan'])
            ->orderBy('target_selesai_at')
            ->limit(10)
            ->get();

        $berkasMenungguTtd = Permohonan::with(['jenisLayanan', 'pemohon'])
            ->whereHas('jenisLayanan', fn ($q) => $q->where('perlu_ttd_camat', true))
            ->where(function ($wq) {
                $wq->whereIn('status', ['diparaf', 'diproses'])
                    ->orWhere(function ($sq) {
                        $sq->where('status', 'lengkap')
                            ->whereHas('jenisLayanan', fn ($lq) => $lq->where('perlu_paraf_kasi', false));
                    });
            })
            ->orderByDesc('diajukan_at')
            ->limit(10)
            ->get();

        // 5. Pengaduan terbuka & melewati batas tanggapan
        $pengaduanStats = [
            'terbuka' => Pengaduan::whereIn('status', ['baru', 'diproses'])->count(),
            'baru' => Pengaduan::where('status', 'baru')->count(),
            'melewati_target' => Pengaduan::whereIn('status', ['baru', 'diproses'])
                ->whereNotNull('target_tanggapan_at')
                ->where('target_tanggapan_at', '<', $now)
                ->count(),
            'selesai' => Pengaduan::whereIn('status', ['selesai', 'ditutup'])->count(),
        ];

        $pengaduanTerbukaList = Pengaduan::orderBy('target_tanggapan_at')
            ->whereIn('status', ['baru', 'diproses'])
            ->limit(5)
            ->get();

        // 6. Status tindak lanjut SKM/FKP
        $tindakLanjutStats = [
            'belum_dimulai' => TindakLanjut::where('status', 'belum_dimulai')->count(),
            'berjalan' => TindakLanjut::where('status', 'berjalan')->count(),
            'selesai' => TindakLanjut::where('status', 'selesai')->count(),
            'total' => TindakLanjut::count(),
        ];

        // 7. Petugas bertugas hari ini
        $jadwalHariIni = JadwalPetugas::with(['user', 'pengganti'])
            ->where('tanggal', Carbon::today()->format('Y-m-d'))
            ->first();

        // 8. Tren nilai IKM per periode
        $trenIkm = HasilSkm::select(
                'periode',
                DB::raw('ROUND(AVG(nilai), 2) as rata_nilai'),
                DB::raw('MAX(jumlah_responden) as responden')
            )
            ->whereNull('jenis_layanan_id')
            ->groupBy('periode')
            ->orderBy('periode')
            ->get();

        $kpi = [
            'total_berkas' => $allPermohonan->count(),
            'berkas_aktif' => $allPermohonan->whereIn('status', ['diajukan', 'diperiksa', 'perlu_perbaikan', 'lengkap', 'diparaf', 'diproses'])->count(),
            'berkas_selesai' => $completedAll->count(),
            'persen_tepat_waktu' => $persenTepatWaktu,
            'on_time_count' => $onTimeCount,
            'completed_with_target' => $completedWithTarget->count(),
            'rata_menit_total' => $rataMenitTotal,
            'melewati_sla_count' => $berkasMelewatiBatas->count(),
            'mendekati_sla_count' => $berkasMendekatiBatas->count(),
            'menunggu_ttd_count' => $berkasMenungguTtd->count(),
        ];

        return view('simpel-admin.eksekutif.index', compact(
            'kpi',
            'rekapPerLayanan',
            'berkasMelewatiBatas',
            'berkasMendekatiBatas',
            'berkasMenungguTtd',
            'pengaduanStats',
            'pengaduanTerbukaList',
            'tindakLanjutStats',
            'jadwalHariIni',
            'trenIkm'
        ));
    }
}
