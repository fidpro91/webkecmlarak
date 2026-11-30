<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DetailSktm;
use App\Models\JenisLayanan;
use App\Models\Village;
use App\Services\SimpelPermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelSktmController extends Controller
{
    public function __construct(private readonly SimpelPermohonanService $service)
    {
    }

    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'SKTM')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.sktm', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'SKTM')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $docRules = $this->service->buildDocumentRules($layanan, fn ($syarat) => (bool) $syarat->wajib);

        $rules = array_merge(
            $this->service->commonApplicantRules($request, pengantarWajib: true),
            [
                'nama_subjek' => ['required', 'string', 'max:120'],
                'nik_subjek' => ['required', 'digits:16'],
                'hubungan_dengan_pemohon' => ['required', 'in:diri_sendiri,anak,orang_tua,pasangan,lainnya'],
                'alamat_subjek' => ['required', 'string', 'max:255'],
                'tujuan_penggunaan' => ['required', 'in:pendidikan,kesehatan,bantuan_sosial,bantuan_hukum,administrasi_lain,lainnya'],
                'instansi_tujuan' => ['nullable', 'string', 'max:150'],
                'keterangan_tujuan' => ['nullable', 'string', 'max:255'],
            ],
            $docRules['rules']
        );

        $messages = array_merge($this->service->commonMessages(), [
            'nik_subjek.digits' => 'NIK pihak yang dimohonkan harus tepat 16 digit.',
            'desa_pengantar_id.required' => 'Desa penerbit surat pengantar wajib dipilih untuk layanan SKTM.',
            'no_surat_pengantar_desa.required' => 'Nomor surat pengantar desa wajib diisi.',
            'tanggal_surat_pengantar.required' => 'Tanggal surat pengantar desa wajib diisi.',
        ]);

        $validator = Validator::make($request->all(), $rules, $messages, $docRules['attributes']);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir SKTM dan berkas unggahan.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $permohonan = $this->service->createApplication(
            $layanan,
            $validated,
            $request,
            function ($permohonan) use ($validated) {
                DetailSktm::create([
                    'permohonan_id' => $permohonan->id,
                    'nama_subjek' => $validated['nama_subjek'],
                    'nik_subjek' => $validated['nik_subjek'],
                    'hubungan_dengan_pemohon' => $validated['hubungan_dengan_pemohon'],
                    'alamat_subjek' => $validated['alamat_subjek'],
                    'tujuan_penggunaan' => $validated['tujuan_penggunaan'],
                    'instansi_tujuan' => $validated['instansi_tujuan'] ?? null,
                    'keterangan_tujuan' => $validated['keterangan_tujuan'] ?? null,
                ]);
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Rekomendasi SKTM berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }
}

