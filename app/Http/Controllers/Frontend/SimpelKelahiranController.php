<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DetailKelahiran;
use App\Models\DokumenPermohonan;
use App\Models\JenisLayanan;
use App\Models\Pemohon;
use App\Models\Permohonan;
use App\Models\RiwayatStatus;
use App\Models\Village;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SimpelKelahiranController extends Controller
{
    public function create(): View
    {
        $layanan = JenisLayanan::where('kode', 'KLH')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $villages = Village::orderBy('nama')->get();

        return view('frontend.simpel.kelahiran', compact('layanan', 'villages'));
    }

    public function store(Request $request): JsonResponse
    {
        $layanan = JenisLayanan::where('kode', 'KLH')
            ->with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->firstOrFail();

        $rules = [
            // Data umum pemohon
            'nik' => ['required', 'digits:16'],
            'nama' => ['required', 'string', 'max:120'],
            'no_hp' => ['required', 'string', 'min:9', 'max:20', 'regex:/^(\+62|62|08)[0-9]{7,15}$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'desa_pilihan' => ['required', 'string'],
            'desa_lain' => ['required_if:desa_pilihan,luar_mlarak', 'nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'digits_between:1,3'],
            'rw' => ['nullable', 'digits_between:1,3'],
            'hubungan_pemohon' => ['required', 'in:diri_sendiri,keluarga,kuasa,perangkat_desa'],
            'desa_pengantar_id' => ['nullable', 'exists:villages,id'],
            'no_surat_pengantar_desa' => ['nullable', 'string', 'max:60'],
            'tanggal_surat_pengantar' => ['nullable', 'date', 'before_or_equal:today'],
            'catatan_pemohon' => ['nullable', 'string', 'max:1000'],
            'setuju_data_pribadi' => ['accepted'],

            // Data khas layanan KLH
            'nama_bayi' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['required', 'string', 'max:80'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jam_lahir' => ['nullable', 'date_format:H:i'],
            'anak_ke' => ['required', 'integer', 'min:1', 'max:30'],
            'berat_gram' => ['nullable', 'integer', 'min:300', 'max:8000'],
            'panjang_cm' => ['nullable', 'integer', 'min:20', 'max:80'],
            'tempat_dilahirkan' => ['required', 'in:rumah_sakit,puskesmas,praktik_bidan,rumah,lainnya'],
            'penolong_kelahiran' => ['required', 'in:dokter,bidan,dukun,lainnya'],
            'no_kk' => ['required', 'digits:16'],
            'nama_ibu' => ['required', 'string', 'max:120'],
            'nik_ibu' => ['required', 'digits:16'],
            'status_perkawinan_ortu' => ['required', 'in:tercatat,belum_tercatat'],
            'no_akta_perkawinan' => ['required_if:status_perkawinan_ortu,tercatat', 'nullable', 'string', 'max:60'],
            'nama_ayah' => ['required_if:status_perkawinan_ortu,tercatat', 'nullable', 'string', 'max:120'],
            'nik_ayah' => ['required_if:status_perkawinan_ortu,tercatat', 'nullable', 'digits:16'],
            'no_surat_nakes' => ['nullable', 'string', 'max:60'],
            'tanggal_surat_nakes' => ['nullable', 'date', 'before_or_equal:today'],
            'saksi1_nama' => ['required', 'string', 'max:120'],
            'saksi1_nik' => ['required', 'digits:16'],
            'saksi2_nama' => ['required', 'string', 'max:120'],
            'saksi2_nik' => ['required', 'digits:16', 'different:saksi1_nik'],
        ];

        $messages = [
            'nik.digits' => 'NIK pemohon harus tepat 16 digit angka.',
            'no_hp.regex' => 'Format Nomor HP/WhatsApp harus diawali 08 atau +62.',
            'no_kk.digits' => 'Nomor KK orang tua harus tepat 16 digit angka.',
            'nik_ibu.digits' => 'NIK ibu harus tepat 16 digit angka.',
            'nik_ayah.digits' => 'NIK ayah harus tepat 16 digit angka.',
            'saksi1_nik.digits' => 'NIK saksi 1 harus tepat 16 digit angka.',
            'saksi2_nik.digits' => 'NIK saksi 2 harus tepat 16 digit angka.',
            'saksi2_nik.different' => 'Saksi 1 dan Saksi 2 tidak boleh menggunakan NIK yang sama.',
            'setuju_data_pribadi.accepted' => 'Anda wajib menyetujui pemrosesan data pribadi terlebih dahulu.',
        ];

        $attributes = [];
        $statusPerkawinan = $request->input('status_perkawinan_ortu');

        foreach ($layanan->persyaratan as $syarat) {
            $fieldKey = 'dokumen.' . $syarat->kode;
            $isRequired = $syarat->wajib || ($syarat->kode === 'KLH-05' && $statusPerkawinan === 'tercatat');
            $rules[$fieldKey] = [
                $isRequired ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:' . $syarat->maks_ukuran_kb,
            ];
            $attributes[$fieldKey] = 'Berkas ' . $syarat->kode . ' (' . $syarat->nama . ')';
        }

        if ($request->input('desa_pilihan') !== 'luar_mlarak') {
            $rules['desa_pilihan'][] = 'exists:villages,id';
        }

        $validator = Validator::make($request->all(), $rules, $messages, $attributes);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon periksa kembali isian formulir dan berkas unggahan.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $batasBulan = (int) (\App\Models\Pengaturan::get('batas_usia_bayi_bulan', '12') ?: 12);
        $melewatiBatasUsia = Carbon::parse($validated['tanggal_lahir'])->diffInMonths(now()) > $batasBulan;

        $permohonan = DB::transaction(function () use ($request, $validated, $layanan, $melewatiBatasUsia) {
            $nikHash = Pemohon::hashNik($validated['nik']);
            $villageId = $validated['desa_pilihan'] !== 'luar_mlarak' ? (int) $validated['desa_pilihan'] : null;
            $desaLain = $validated['desa_pilihan'] === 'luar_mlarak' ? ($validated['desa_lain'] ?? null) : null;

            $pemohon = Pemohon::updateOrCreate(
                ['nik_hash' => $nikHash],
                [
                    'nik' => $validated['nik'],
                    'nama' => $validated['nama'],
                    'no_hp' => $validated['no_hp'],
                    'email' => $validated['email'] ?? null,
                    'alamat' => $validated['alamat'],
                    'rt' => isset($validated['rt']) && $validated['rt'] !== '' ? str_pad($validated['rt'], 3, '0', STR_PAD_LEFT) : null,
                    'rw' => isset($validated['rw']) && $validated['rw'] !== '' ? str_pad($validated['rw'], 3, '0', STR_PAD_LEFT) : null,
                    'village_id' => $villageId,
                    'desa_lain' => $desaLain,
                    'setuju_data_pribadi_at' => now(),
                ]
            );

            $periode = now()->format('Ym');
            $lastNo = Permohonan::withTrashed()
                ->where('jenis_layanan_id', $layanan->id)
                ->where('periode', $periode)
                ->lockForUpdate()
                ->max('no_urut') ?? 0;

            $nextNo = $lastNo + 1;
            $nomorRegistrasi = sprintf('SLY-%s-%s-%04d', $layanan->kode, $periode, $nextNo);

            $permohonan = Permohonan::create([
                'nomor_registrasi' => $nomorRegistrasi,
                'kode_lacak' => Permohonan::generateKodeLacak(),
                'periode' => $periode,
                'no_urut' => $nextNo,
                'jenis_layanan_id' => $layanan->id,
                'pemohon_id' => $pemohon->id,
                'hubungan_pemohon' => $validated['hubungan_pemohon'],
                'kanal_pengajuan' => 'online',
                'status' => 'diajukan',
                'desa_pengantar_id' => $validated['desa_pengantar_id'] ?? null,
                'no_surat_pengantar_desa' => $validated['no_surat_pengantar_desa'] ?? null,
                'tanggal_surat_pengantar' => $validated['tanggal_surat_pengantar'] ?? null,
                'catatan_pemohon' => $validated['catatan_pemohon'] ?? null,
                'diajukan_at' => now(),
            ]);

            DetailKelahiran::create([
                'permohonan_id' => $permohonan->id,
                'nama_bayi' => $validated['nama_bayi'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tempat_lahir' => $validated['tempat_lahir'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'jam_lahir' => $validated['jam_lahir'] ?? null,
                'anak_ke' => (int) $validated['anak_ke'],
                'berat_gram' => isset($validated['berat_gram']) && $validated['berat_gram'] !== '' ? (int) $validated['berat_gram'] : null,
                'panjang_cm' => isset($validated['panjang_cm']) && $validated['panjang_cm'] !== '' ? (int) $validated['panjang_cm'] : null,
                'tempat_dilahirkan' => $validated['tempat_dilahirkan'],
                'penolong_kelahiran' => $validated['penolong_kelahiran'],
                'no_kk' => $validated['no_kk'],
                'nama_ibu' => $validated['nama_ibu'],
                'nik_ibu' => $validated['nik_ibu'],
                'nama_ayah' => $validated['nama_ayah'] ?? null,
                'nik_ayah' => $validated['nik_ayah'] ?? null,
                'status_perkawinan_ortu' => $validated['status_perkawinan_ortu'],
                'no_akta_perkawinan' => $validated['no_akta_perkawinan'] ?? null,
                'no_surat_nakes' => $validated['no_surat_nakes'] ?? null,
                'tanggal_surat_nakes' => $validated['tanggal_surat_nakes'] ?? null,
                'saksi1_nama' => $validated['saksi1_nama'],
                'saksi1_nik' => $validated['saksi1_nik'],
                'saksi2_nama' => $validated['saksi2_nama'],
                'saksi2_nik' => $validated['saksi2_nik'],
                'melewati_batas_usia' => $melewatiBatasUsia,
            ]);

            $uploadedFiles = $request->file('dokumen', []);
            foreach ($layanan->persyaratan as $syarat) {
                $file = $uploadedFiles[$syarat->kode] ?? null;
                if (!$file) {
                    continue;
                }

                $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $filename = $syarat->kode . '_v1_' . Str::uuid() . '.' . $ext;
                $folder = 'simpel_dokumen/' . $periode . '/' . $nomorRegistrasi;
                $storedPath = Storage::disk('local')->putFileAs($folder, $file, $filename);

                DokumenPermohonan::create([
                    'permohonan_id' => $permohonan->id,
                    'persyaratan_id' => $syarat->id,
                    'versi' => 1,
                    'nama_file_asli' => Str::limit($file->getClientOriginalName(), 200, ''),
                    'path_file' => $storedPath,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'ukuran_kb' => max(1, (int) ceil($file->getSize() / 1024)),
                    'checksum_sha256' => hash_file('sha256', $file->getRealPath()),
                    'status_verifikasi' => 'menunggu',
                ]);
            }

            $catatanAwal = 'Pengajuan pencatatan kelahiran dikirim melalui portal warga.';
            if ($melewatiBatasUsia) {
                $catatanAwal .= ' Catatan sistem: usia anak > 12 bulan (perlu keputusan petugas).';
            }

            RiwayatStatus::create([
                'permohonan_id' => $permohonan->id,
                'status_dari' => null,
                'status_ke' => 'diajukan',
                'catatan' => $catatanAwal,
                'pelaku_tipe' => 'pemohon',
                'user_id' => null,
                'tampil_ke_pemohon' => true,
                'created_at' => now(),
            ]);

            return $permohonan;
        });

        \App\Services\SimpelNotificationService::notifyPermohonan($permohonan, 'registrasi');

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan Pencatatan Kelahiran berhasil dikirim!',
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'melewati_batas_usia' => $melewatiBatasUsia,
                'print_url' => route('simpel.kelahiran.f201', $permohonan->kode_lacak),
                'track_url' => route('simpel.index', ['tab' => 'lacak', 'kode' => $permohonan->nomor_registrasi]),
            ],
        ], 201);
    }

    public function printF201(string $kodeLacak): View
    {
        $permohonan = Permohonan::where('kode_lacak', $kodeLacak)
            ->with(['jenisLayanan', 'pemohon.village', 'desaPengantar', 'detailKelahiran'])
            ->firstOrFail();

        return view('frontend.simpel.f201', compact('permohonan'));
    }

    public function resubmitDocuments(Request $request, string $kodeLacak): JsonResponse
    {
        $permohonan = Permohonan::where('kode_lacak', $kodeLacak)
            ->with(['dokumen.persyaratan'])
            ->firstOrFail();

        if ($permohonan->status !== 'perlu_perbaikan') {
            return response()->json([
                'success' => false,
                'message' => 'Perbaikan dokumen hanya dapat dilakukan saat status permohonan Perlu Perbaikan.',
            ], 422);
        }

        $rejectedDocs = $permohonan->dokumen
            ->groupBy('persyaratan_id')
            ->map(fn ($group) => $group->sortByDesc('versi')->first())
            ->filter(fn ($doc) => $doc->status_verifikasi === 'tidak_sesuai');

        if ($rejectedDocs->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada berkas yang perlu diunggah ulang.',
            ], 422);
        }

        $rules = [];
        foreach ($rejectedDocs as $doc) {
            $kode = $doc->persyaratan->kode;
            $rules['dokumen.' . $kode] = [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:' . ($doc->persyaratan->maks_ukuran_kb ?: 2048),
            ];
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon unggah ulang semua berkas yang diminta perbaikan dengan format PDF/JPG/PNG maksimal 2 MB.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::transaction(function () use ($request, $permohonan, $rejectedDocs) {
            $files = $request->file('dokumen', []);
            foreach ($rejectedDocs as $doc) {
                $syarat = $doc->persyaratan;
                $file = $files[$syarat->kode] ?? null;
                if (!$file) {
                    continue;
                }

                $nextVersion = $doc->versi + 1;
                $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $filename = $syarat->kode . '_v' . $nextVersion . '_' . Str::uuid() . '.' . $ext;
                $folder = 'simpel_dokumen/' . $permohonan->periode . '/' . $permohonan->nomor_registrasi;
                $storedPath = Storage::disk('local')->putFileAs($folder, $file, $filename);

                DokumenPermohonan::create([
                    'permohonan_id' => $permohonan->id,
                    'persyaratan_id' => $syarat->id,
                    'versi' => $nextVersion,
                    'nama_file_asli' => Str::limit($file->getClientOriginalName(), 200, ''),
                    'path_file' => $storedPath,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'ukuran_kb' => max(1, (int) ceil($file->getSize() / 1024)),
                    'checksum_sha256' => hash_file('sha256', $file->getRealPath()),
                    'status_verifikasi' => 'menunggu',
                ]);
            }

            $oldStatus = $permohonan->status;
            $permohonan->update(['status' => 'diajukan']);

            RiwayatStatus::create([
                'permohonan_id' => $permohonan->id,
                'status_dari' => $oldStatus,
                'status_ke' => 'diajukan',
                'catatan' => 'Pemohon mengunggah ulang berkas perbaikan.',
                'pelaku_tipe' => 'pemohon',
                'user_id' => null,
                'tampil_ke_pemohon' => true,
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Berkas perbaikan berhasil dikirim ulang untuk diperiksa petugas.',
        ]);
    }
}

