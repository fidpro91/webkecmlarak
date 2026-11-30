<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\HasilSkm;
use App\Models\JenisLayanan;
use App\Services\SimpelAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SkmController extends Controller
{
    public function index(Request $request): View
    {
        $periodeList = HasilSkm::select('periode')->distinct()->orderByDesc('periode')->pluck('periode');
        $selectedPeriode = $request->input('periode', $periodeList->first() ?? '2026-TW2');

        $unsurList = HasilSkm::with('jenisLayanan')
            ->where('periode', $selectedPeriode)
            ->whereNull('jenis_layanan_id')
            ->orderBy('unsur_kode')
            ->get();

        $rataRata = $unsurList->count() > 0 ? round($unsurList->avg('nilai'), 2) : 0;
        $totalResponden = $unsurList->max('jumlah_responden') ?? 0;

        $predikat = 'Belum Ada Data';
        if ($rataRata >= 88.31) $predikat = 'Sangat Baik (A)';
        elseif ($rataRata >= 76.61) $predikat = 'Baik (B)';
        elseif ($rataRata >= 65.00) $predikat = 'Kurang Baik (C)';
        elseif ($rataRata > 0) $predikat = 'Tidak Baik (D)';

        // Grafik Tren IKM Antar-Periode (Modul E.4 & F)
        $trenIkm = HasilSkm::select(
                'periode',
                DB::raw('ROUND(AVG(nilai), 2) as rata_nilai'),
                DB::raw('MAX(jumlah_responden) as responden')
            )
            ->whereNull('jenis_layanan_id')
            ->groupBy('periode')
            ->orderBy('periode')
            ->get();

        $layananList = JenisLayanan::orderBy('id')->get();

        return view('simpel-admin.skm.index', compact(
            'unsurList',
            'periodeList',
            'selectedPeriode',
            'rataRata',
            'totalResponden',
            'predikat',
            'trenIkm',
            'layananList'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$request->user()->canManagePengaduanAndSkm()) {
            abort(403, 'Hanya Tim SKM/Pengelola Pengaduan atau Kepala Seksi Pelayanan yang berwenang menginput nilai SKM.');
        }

        $validated = $request->validate([
            'periode' => ['required', 'string', 'max:20'],
            'unsur_kode' => ['required', 'string', 'max:5'],
            'unsur_nama' => ['required', 'string', 'max:100'],
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'jumlah_responden' => ['nullable', 'integer', 'min:1'],
            'sumber_dokumen' => ['nullable', 'string', 'max:200'],
        ]);

        $hasil = HasilSkm::updateOrCreate(
            [
                'periode' => $validated['periode'],
                'jenis_layanan_id' => null,
                'unsur_kode' => $validated['unsur_kode'],
            ],
            [
                'unsur_nama' => $validated['unsur_nama'],
                'nilai' => $validated['nilai'],
                'jumlah_responden' => $validated['jumlah_responden'] ?? null,
                'sumber_dokumen' => $validated['sumber_dokumen'] ?? null,
            ]
        );

        SimpelAuditService::log('simpan_hasil_skm', 'hasil_skm', $hasil->id, null, $validated);

        return back()->with('success', "Nilai unsur {$validated['unsur_kode']} ({$validated['unsur_nama']}) periode {$validated['periode']} berhasil disimpan.");
    }
}
