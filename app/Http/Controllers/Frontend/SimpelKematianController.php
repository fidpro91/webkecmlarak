<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DetailKematian;
use App\Models\JenisLayanan;
use App\Models\Village;
use App\Services\SimpelPermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelKematianController extends Controller
{
    public function __construct(private readonly SimpelPermohonanService $service)
    {
    }

    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'KMT')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.kematian', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'KMT')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $docRules = $this->service->buildDocumentRules($layanan, fn ($syarat) => (bool) $syarat->wajib);

        $tanggalMeninggalRules = ['required', 'date', 'before_or_equal:today'];
        if ($request->filled('tanggal_lahir')) {
            $tanggalMeninggalRules[] = 'after_or_equal:tanggal_lahir';
        }

        $rules = array_merge(
            $this->service->commonApplicantRules($request),
            [
                'nama_almarhum' => ['required', 'string', 'max:120'],
                'nik_almarhum' => ['required', 'digits:16'],
                'no_kk' => ['required', 'digits:16'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'tempat_lahir' => ['nullable', 'string', 'max:80'],
                'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
                'tanggal_meninggal' => $tanggalMeninggalRules,
                'jam_meninggal' => ['nullable', 'date_format:H:i'],
                'tempat_meninggal' => ['required', 'in:rumah_sakit,puskesmas,rumah,tempat_kerja,jalan,lainnya'],
                'alamat_tempat_meninggal' => ['nullable', 'string', 'max:255'],
                'penerbit_surat_kematian' => ['required', 'in:rumah_sakit,puskesmas,dokter,paramedis,kepala_desa,lainnya'],
                'no_surat_kematian' => ['nullable', 'string', 'max:60'],
                'tanggal_surat_kematian' => ['nullable', 'date', 'before_or_equal:today'],
                'nama_pelapor' => ['required', 'string', 'max:120'],
                'nik_pelapor' => ['required', 'digits:16'],
                'hubungan_pelapor' => ['required', 'string', 'max:60'],
                'saksi1_nama' => ['required', 'string', 'max:120'],
                'saksi1_nik' => ['required', 'digits:16'],
                'saksi2_nama' => ['required', 'string', 'max:120'],
                'saksi2_nik' => ['required', 'digits:16', 'different:saksi1_nik'],
            ],
            $docRules['rules']
        );

        $messages = array_merge($this->service->commonMessages(), [
            'nik_almarhum.digits' => 'NIK almarhum/almarhumah harus tepat 16 digit.',
            'nik_pelapor.digits' => 'NIK pelapor harus tepat 16 digit.',
            'saksi1_nik.digits' => 'NIK saksi 1 harus tepat 16 digit.',
            'saksi2_nik.digits' => 'NIK saksi 2 harus tepat 16 digit.',
            'saksi2_nik.different' => 'NIK Saksi 1 dan Saksi 2 tidak boleh sama.',
            'tanggal_meninggal.after_or_equal' => 'Tanggal meninggal tidak boleh sebelum tanggal lahir.',
        ]);

        $validator = Validator::make($request->all(), $rules, $messages, $docRules['attributes']);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir pencatatan kematian.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $permohonan = $this->service->createApplication(
            $layanan,
            $validated,
            $request,
            function ($permohonan) use ($validated) {
                DetailKematian::create([
                    'permohonan_id' => $permohonan->id,
                    'nama_almarhum' => $validated['nama_almarhum'],
                    'nik_almarhum' => $validated['nik_almarhum'],
                    'no_kk' => $validated['no_kk'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                    'tanggal_meninggal' => $validated['tanggal_meninggal'],
                    'jam_meninggal' => $validated['jam_meninggal'] ?? null,
                    'tempat_meninggal' => $validated['tempat_meninggal'],
                    'alamat_tempat_meninggal' => $validated['alamat_tempat_meninggal'] ?? null,
                    'penerbit_surat_kematian' => $validated['penerbit_surat_kematian'],
                    'no_surat_kematian' => $validated['no_surat_kematian'] ?? null,
                    'tanggal_surat_kematian' => $validated['tanggal_surat_kematian'] ?? null,
                    'nama_pelapor' => $validated['nama_pelapor'],
                    'nik_pelapor' => $validated['nik_pelapor'],
                    'hubungan_pelapor' => $validated['hubungan_pelapor'],
                    'saksi1_nama' => $validated['saksi1_nama'],
                    'saksi1_nik' => $validated['saksi1_nik'],
                    'saksi2_nama' => $validated['saksi2_nama'],
                    'saksi2_nik' => $validated['saksi2_nik'],
                ]);
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Pencatatan Kematian berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }
}

