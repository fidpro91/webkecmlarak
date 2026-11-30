<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKkPerubahan;
use App\Models\DetailKk;
use App\Models\JenisLayanan;
use App\Models\Village;
use App\Services\SimpelPermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelKkController extends Controller
{
    public function __construct(private readonly SimpelPermohonanService $service)
    {
    }

    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'KK')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.kk', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'KK')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $jenisPerubahan = $request->input('jenis_perubahan');
        $perkawinan = $request->boolean('ada_perubahan_perkawinan');
        $pendidikan = $request->boolean('ada_perubahan_pendidikan');
        $pekerjaan = $request->boolean('ada_perubahan_pekerjaan');
        $pindah = $request->boolean('ada_pindah_antar_kecamatan');

        $docRules = $this->service->buildDocumentRules($layanan, function ($syarat) use ($perkawinan, $pendidikan, $pekerjaan, $pindah) {
            return match ($syarat->kode) {
                'KK-01' => true,
                'KK-02', 'KK-03' => $perkawinan,
                'KK-04' => $pendidikan,
                'KK-05' => $pekerjaan,
                'KK-06' => $pindah,
                default => (bool) $syarat->wajib,
            };
        });

        $anggotaRequired = $jenisPerubahan !== 'kk_hilang_rusak';

        $rules = array_merge(
            $this->service->commonApplicantRules($request),
            [
                'no_kk' => ['required', 'digits:16'],
                'nama_kepala_keluarga' => ['required', 'string', 'max:120'],
                'jenis_perubahan' => ['required', 'in:perubahan_data,tambah_anggota,kurang_anggota,pecah_kk,kk_hilang_rusak'],
                'alasan_perubahan' => ['nullable', 'string', 'max:255'],
                'ada_perubahan_perkawinan' => ['nullable', 'boolean'],
                'ada_perubahan_pendidikan' => ['nullable', 'boolean'],
                'ada_perubahan_pekerjaan' => ['nullable', 'boolean'],
                'ada_pindah_antar_kecamatan' => ['nullable', 'boolean'],
                'anggota' => [$anggotaRequired ? 'required' : 'nullable', 'array', $anggotaRequired ? 'min:1' : 'min:0'],
                'anggota.*.nik' => ['required_with:anggota', 'digits:16'],
                'anggota.*.nama' => ['required_with:anggota', 'string', 'max:120'],
                'anggota.*.hubungan_keluarga' => ['required_with:anggota', 'in:kepala_keluarga,istri,suami,anak,orang_tua,mertua,famili_lain,lainnya'],
                'anggota.*.elemen_berubah' => ['required_with:anggota', 'in:status_perkawinan,pendidikan,pekerjaan,nama,tanggal_lahir,alamat,lainnya'],
                'anggota.*.nilai_lama' => ['nullable', 'string', 'max:150'],
                'anggota.*.nilai_baru' => ['nullable', 'string', 'max:150'],
            ],
            $docRules['rules']
        );

        $messages = array_merge($this->service->commonMessages(), [
            'anggota.required' => 'Minimal 1 baris anggota keluarga yang berubah wajib diisi.',
            'anggota.min' => 'Minimal 1 baris anggota keluarga yang berubah wajib diisi.',
            'anggota.*.nik.digits' => 'NIK anggota keluarga harus tepat 16 digit.',
        ]);

        $validator = Validator::make($request->all(), $rules, $messages, $docRules['attributes']);

        $validator->after(function ($v) use ($request, $jenisPerubahan) {
            if ($jenisPerubahan === 'perubahan_data') {
                foreach ($request->input('anggota', []) as $idx => $row) {
                    $lama = trim((string) ($row['nilai_lama'] ?? ''));
                    $baru = trim((string) ($row['nilai_baru'] ?? ''));
                    if ($lama === '' || $baru === '' || $lama === $baru) {
                        $v->errors()->add("anggota.{$idx}.nilai_baru", 'Nilai lama dan nilai baru anggota harus diisi serta berbeda.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir dan berkas unggahan.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $permohonan = $this->service->createApplication(
            $layanan,
            $validated,
            $request,
            function ($permohonan) use ($validated, $perkawinan, $pendidikan, $pekerjaan, $pindah) {
                DetailKk::create([
                    'permohonan_id' => $permohonan->id,
                    'no_kk' => $validated['no_kk'],
                    'nama_kepala_keluarga' => $validated['nama_kepala_keluarga'],
                    'jenis_perubahan' => $validated['jenis_perubahan'],
                    'alasan_perubahan' => $validated['alasan_perubahan'] ?? null,
                    'ada_perubahan_perkawinan' => $perkawinan,
                    'ada_perubahan_pendidikan' => $pendidikan,
                    'ada_perubahan_pekerjaan' => $pekerjaan,
                    'ada_pindah_antar_kecamatan' => $pindah,
                ]);

                foreach ($validated['anggota'] ?? [] as $row) {
                    AnggotaKkPerubahan::create([
                        'permohonan_id' => $permohonan->id,
                        'nik' => $row['nik'],
                        'nama' => $row['nama'],
                        'hubungan_keluarga' => $row['hubungan_keluarga'],
                        'elemen_berubah' => $row['elemen_berubah'],
                        'nilai_lama' => $row['nilai_lama'] ?? null,
                        'nilai_baru' => $row['nilai_baru'] ?? null,
                    ]);
                }
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Pencetakan Kartu Keluarga berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }
}

