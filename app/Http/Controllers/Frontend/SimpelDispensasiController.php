<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CalonPengantin;
use App\Models\DetailDispensasiNikah;
use App\Models\JenisLayanan;
use App\Models\Village;
use App\Services\SimpelPermohonanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelDispensasiController extends Controller
{
    public function __construct(private readonly SimpelPermohonanService $service)
    {
    }

    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'DSN')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.dispensasi', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'DSN')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $docRules = $this->service->buildDocumentRules($layanan, fn ($syarat) => (bool) $syarat->wajib);

        $calonRules = function (string $prefix): array {
            return [
                "{$prefix}.nama" => ['required', 'string', 'max:120'],
                "{$prefix}.nik" => ['required', 'digits:16'],
                "{$prefix}.tempat_lahir" => ['required', 'string', 'max:80'],
                "{$prefix}.tanggal_lahir" => ['required', 'date', 'before:today'],
                "{$prefix}.alamat" => ['required', 'string', 'max:255'],
                "{$prefix}.nama_ayah" => ['nullable', 'string', 'max:120'],
                "{$prefix}.nama_ibu" => ['required', 'string', 'max:120'],
                "{$prefix}.no_kk" => ['required', 'digits:16'],
                "{$prefix}.status_perkawinan" => ['required', 'in:belum_kawin,cerai_hidup,cerai_mati'],
            ];
        };

        $rules = array_merge(
            $this->service->commonApplicantRules($request),
            [
                'alasan_permohonan' => ['required', 'string', 'max:255'],
                'kua_tujuan' => ['required', 'string', 'max:100'],
                'rencana_tanggal_nikah' => ['nullable', 'date'],
                'no_rekomendasi_kua' => ['nullable', 'string', 'max:60'],
                'tanggal_rekomendasi_kua' => ['nullable', 'date', 'before_or_equal:today'],
            ],
            $calonRules('perempuan'),
            $calonRules('laki_laki'),
            [
                'laki_laki.nik' => ['required', 'digits:16', 'different:perempuan.nik'],
            ],
            $docRules['rules']
        );

        $messages = array_merge($this->service->commonMessages(), [
            'perempuan.nik.digits' => 'NIK calon perempuan harus tepat 16 digit.',
            'perempuan.no_kk.digits' => 'No. KK calon perempuan harus tepat 16 digit.',
            'laki_laki.nik.digits' => 'NIK calon laki-laki harus tepat 16 digit.',
            'laki_laki.no_kk.digits' => 'No. KK calon laki-laki harus tepat 16 digit.',
            'laki_laki.nik.different' => 'NIK calon perempuan dan calon laki-laki tidak boleh sama.',
        ]);

        $validator = Validator::make($request->all(), $rules, $messages, $docRules['attributes']);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir dispensasi nikah dan 12 berkas persyaratan.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $usiaPerempuan = Carbon::parse($validated['perempuan']['tanggal_lahir'])->age;
        $usiaLaki = Carbon::parse($validated['laki_laki']['tanggal_lahir'])->age;
        $peringatanUsiaCukup = ($usiaPerempuan >= 19 && $usiaLaki >= 19);

        $catatanAwal = 'Pengajuan Rekomendasi Dispensasi Nikah dikirim melalui portal warga.';
        if ($peringatanUsiaCukup) {
            $catatanAwal .= ' Catatan sistem: kedua calon telah berusia >= 19 tahun (dispensasi mungkin tidak diperlukan).';
        }

        $permohonan = $this->service->createApplication(
            $layanan,
            $validated,
            $request,
            function ($permohonan) use ($validated) {
                DetailDispensasiNikah::create([
                    'permohonan_id' => $permohonan->id,
                    'alasan_permohonan' => $validated['alasan_permohonan'],
                    'kua_tujuan' => $validated['kua_tujuan'],
                    'rencana_tanggal_nikah' => $validated['rencana_tanggal_nikah'] ?? null,
                    'no_rekomendasi_kua' => $validated['no_rekomendasi_kua'] ?? null,
                    'tanggal_rekomendasi_kua' => $validated['tanggal_rekomendasi_kua'] ?? null,
                ]);

                foreach (['perempuan', 'laki_laki'] as $peran) {
                    $c = $validated[$peran];
                    CalonPengantin::create([
                        'permohonan_id' => $permohonan->id,
                        'peran' => $peran,
                        'nama' => $c['nama'],
                        'nik' => $c['nik'],
                        'tempat_lahir' => $c['tempat_lahir'],
                        'tanggal_lahir' => $c['tanggal_lahir'],
                        'alamat' => $c['alamat'],
                        'nama_ayah' => $c['nama_ayah'] ?? null,
                        'nama_ibu' => $c['nama_ibu'],
                        'no_kk' => $c['no_kk'],
                        'status_perkawinan' => $c['status_perkawinan'],
                    ]);
                }
            },
            $catatanAwal
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Rekomendasi Dispensasi Nikah berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'peringatan_usia_cukup' => $peringatanUsiaCukup,
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }
}

