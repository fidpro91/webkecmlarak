<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DetailLegalisasi;
use App\Models\JenisLayanan;
use App\Models\Village;
use App\Services\SimpelPermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelLegalisasiController extends Controller
{
    public function __construct(private readonly SimpelPermohonanService $service)
    {
    }

    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'LGS')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.legalisasi', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'LGS')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $docRules = $this->service->buildDocumentRules($layanan, fn ($syarat) => (bool) $syarat->wajib);

        $rules = array_merge(
            $this->service->commonApplicantRules($request, pengantarWajib: true),
            [
                'jenis_dokumen' => ['required', 'in:daftar_susunan_keluarga_model_c,lainnya'],
                'nama_pns' => ['required', 'string', 'max:120'],
                'nip' => ['required', 'regex:/^[0-9]{8,20}$/'],
                'instansi_pns' => ['required', 'string', 'max:150'],
                'no_kk' => ['required', 'digits:16'],
                'tujuan_legalisasi' => ['required', 'in:pengajuan_pensiun,tunjangan_keluarga,administrasi_kepegawaian,lainnya'],
                'jumlah_lembar' => ['required', 'integer', 'min:1', 'max:50'],
                'keterangan_dokumen' => ['nullable', 'string', 'max:255'],
            ],
            $docRules['rules']
        );

        $messages = array_merge($this->service->commonMessages(), [
            'nip.regex' => 'NIP PNS harus berupa angka (8 hingga 20 digit).',
            'desa_pengantar_id.required' => 'Desa penerbit surat pengantar wajib dipilih untuk layanan Legalisasi.',
            'no_surat_pengantar_desa.required' => 'Nomor surat pengantar desa wajib diisi.',
            'tanggal_surat_pengantar.required' => 'Tanggal surat pengantar desa wajib diisi.',
        ]);

        $validator = Validator::make($request->all(), $rules, $messages, $docRules['attributes']);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir legalisasi dan berkas unggahan.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $permohonan = $this->service->createApplication(
            $layanan,
            $validated,
            $request,
            function ($permohonan) use ($validated) {
                DetailLegalisasi::create([
                    'permohonan_id' => $permohonan->id,
                    'jenis_dokumen' => $validated['jenis_dokumen'],
                    'nama_pns' => $validated['nama_pns'],
                    'nip' => $validated['nip'],
                    'instansi_pns' => $validated['instansi_pns'],
                    'no_kk' => $validated['no_kk'],
                    'tujuan_legalisasi' => $validated['tujuan_legalisasi'],
                    'jumlah_lembar' => (int) $validated['jumlah_lembar'],
                    'keterangan_dokumen' => $validated['keterangan_dokumen'] ?? null,
                ]);
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Legalisasi Daftar Susunan Keluarga Model C PNS berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }
}

