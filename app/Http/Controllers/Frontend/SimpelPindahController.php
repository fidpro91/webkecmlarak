<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\AnggotaPindah;
use App\Models\DetailPindah;
use App\Models\JenisLayanan;
use App\Models\Permohonan;
use App\Models\Village;
use App\Services\SimpelPermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelPindahController extends Controller
{
    public function __construct(private readonly SimpelPermohonanService $service)
    {
    }

    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'PND')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.pindah', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'PND')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $adaPerkawinan = $request->boolean('ada_perubahan_perkawinan');
        $docRules = $this->service->buildDocumentRules($layanan, function ($syarat) use ($adaPerkawinan) {
            return match ($syarat->kode) {
                'PND-01', 'PND-02' => true,
                'PND-04' => $adaPerkawinan,
                default => (bool) $syarat->wajib,
            };
        });

        $rules = array_merge(
            $this->service->commonApplicantRules($request),
            [
                'no_kk' => ['required', 'digits:16'],
                'nama_kepala_keluarga' => ['required', 'string', 'max:120'],
                'desa_asal_id' => ['required', 'exists:villages,id'],
                'alamat_asal' => ['required', 'string', 'max:255'],
                'rt_asal' => ['nullable', 'digits_between:1,3'],
                'rw_asal' => ['nullable', 'digits_between:1,3'],
                'kabupaten_tujuan' => ['required', 'string', 'max:80'],
                'kecamatan_tujuan' => ['required', 'string', 'max:80'],
                'desa_tujuan' => ['required', 'string', 'max:80'],
                'alamat_tujuan' => ['required', 'string', 'max:255'],
                'rt_tujuan' => ['nullable', 'digits_between:1,3'],
                'rw_tujuan' => ['nullable', 'digits_between:1,3'],
                'alasan_pindah' => ['required', 'in:pekerjaan,pendidikan,keamanan,kesehatan,perumahan,keluarga,lainnya'],
                'jenis_kepindahan' => ['required', 'in:kepala_keluarga,kepala_keluarga_dan_seluruh_anggota,kepala_keluarga_dan_sebagian_anggota,anggota_keluarga'],
                'status_kk_tidak_pindah' => ['required_if:jenis_kepindahan,kepala_keluarga_dan_sebagian_anggota,anggota_keluarga', 'nullable', 'in:numpang_kk,membuat_kk_baru,nomor_kk_tetap'],
                'rencana_tanggal_pindah' => ['required', 'date'],
                'ada_perubahan_perkawinan' => ['nullable', 'boolean'],
                'anggota' => ['required', 'array', 'min:1'],
                'anggota.*.nik' => ['required', 'digits:16'],
                'anggota.*.nama' => ['required', 'string', 'max:120'],
                'anggota.*.hubungan_keluarga' => ['required', 'in:kepala_keluarga,istri,suami,anak,orang_tua,mertua,famili_lain,lainnya'],
            ],
            $docRules['rules']
        );

        $messages = array_merge($this->service->commonMessages(), [
            'anggota.required' => 'Minimal 1 anggota keluarga yang pindah wajib diisi.',
            'anggota.*.nik.digits' => 'NIK anggota pindah harus tepat 16 digit.',
        ]);

        $validator = Validator::make($request->all(), $rules, $messages, $docRules['attributes']);

        $validator->after(function ($v) use ($request) {
            $kab = strtolower(trim((string) $request->input('kabupaten_tujuan')));
            if ($kab !== '' && !str_contains($kab, 'ponorogo')) {
                $v->errors()->add('kabupaten_tujuan', 'Layanan ini khusus pindah antar kecamatan dalam Kabupaten Ponorogo. Kepindahan luar kabupaten langsung ke Dinas Dukcapil.');
            }
            $kec = strtolower(trim((string) $request->input('kecamatan_tujuan')));
            if ($kec === 'mlarak' || $kec === 'kecamatan mlarak') {
                $v->errors()->add('kecamatan_tujuan', 'Kecamatan tujuan harus kecamatan lain selain Kecamatan Mlarak.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir pindah dan berkas unggahan.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $permohonan = $this->service->createApplication(
            $layanan,
            $validated,
            $request,
            function ($permohonan) use ($validated, $adaPerkawinan) {
                DetailPindah::create([
                    'permohonan_id' => $permohonan->id,
                    'no_kk' => $validated['no_kk'],
                    'nama_kepala_keluarga' => $validated['nama_kepala_keluarga'],
                    'desa_asal_id' => (int) $validated['desa_asal_id'],
                    'alamat_asal' => $validated['alamat_asal'],
                    'rt_asal' => isset($validated['rt_asal']) && $validated['rt_asal'] !== '' ? str_pad($validated['rt_asal'], 3, '0', STR_PAD_LEFT) : null,
                    'rw_asal' => isset($validated['rw_asal']) && $validated['rw_asal'] !== '' ? str_pad($validated['rw_asal'], 3, '0', STR_PAD_LEFT) : null,
                    'kabupaten_tujuan' => $validated['kabupaten_tujuan'],
                    'kecamatan_tujuan' => $validated['kecamatan_tujuan'],
                    'desa_tujuan' => $validated['desa_tujuan'],
                    'alamat_tujuan' => $validated['alamat_tujuan'],
                    'rt_tujuan' => isset($validated['rt_tujuan']) && $validated['rt_tujuan'] !== '' ? str_pad($validated['rt_tujuan'], 3, '0', STR_PAD_LEFT) : null,
                    'rw_tujuan' => isset($validated['rw_tujuan']) && $validated['rw_tujuan'] !== '' ? str_pad($validated['rw_tujuan'], 3, '0', STR_PAD_LEFT) : null,
                    'alasan_pindah' => $validated['alasan_pindah'],
                    'jenis_kepindahan' => $validated['jenis_kepindahan'],
                    'status_kk_tidak_pindah' => $validated['status_kk_tidak_pindah'] ?? null,
                    'rencana_tanggal_pindah' => $validated['rencana_tanggal_pindah'],
                    'ada_perubahan_perkawinan' => $adaPerkawinan,
                ]);

                foreach ($validated['anggota'] as $row) {
                    AnggotaPindah::create([
                        'permohonan_id' => $permohonan->id,
                        'nik' => $row['nik'],
                        'nama' => $row['nama'],
                        'hubungan_keluarga' => $row['hubungan_keluarga'],
                    ]);
                }
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Pindah Antar Kecamatan berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'print_url' => route('simpel.pindah.f103', $permohonan->kode_lacak),
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }

    public function printF103(string $kodeLacak): View
    {
        $permohonan = Permohonan::where('kode_lacak', $kodeLacak)
            ->with(['jenisLayanan', 'pemohon.village', 'detailPindah.desaAsal', 'anggotaPindah'])
            ->firstOrFail();

        return view('frontend.simpel.f103', compact('permohonan'));
    }
}

