<?php

namespace App\Services;

use App\Models\DokumenPermohonan;
use App\Models\JenisLayanan;
use App\Models\Pemohon;
use App\Models\Permohonan;
use App\Models\RiwayatStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SimpelPermohonanService
{
    /**
     * Aturan validasi data umum pemohon untuk semua layanan Simpel.
     *
     * @return array<string, array<int, string>>
     */
    public function commonApplicantRules(Request $request, bool $pengantarWajib = false): array
    {
        $desaRules = ['required', 'string'];
        if ($request->input('desa_pilihan') !== 'luar_mlarak') {
            $desaRules[] = 'exists:villages,id';
        }

        $pengantarDesaRule = $pengantarWajib ? ['required', 'exists:villages,id'] : ['nullable', 'exists:villages,id'];
        $noPengantarRule = $pengantarWajib ? ['required', 'string', 'max:60'] : ['nullable', 'string', 'max:60'];
        $tglPengantarRule = $pengantarWajib ? ['required', 'date', 'before_or_equal:today'] : ['nullable', 'date', 'before_or_equal:today'];

        return [
            'nik' => ['required', 'digits:16'],
            'nama' => ['required', 'string', 'max:120'],
            'no_hp' => ['required', 'string', 'min:9', 'max:20', 'regex:/^(\+62|62|08)[0-9]{7,15}$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'desa_pilihan' => $desaRules,
            'desa_lain' => ['required_if:desa_pilihan,luar_mlarak', 'nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'digits_between:1,3'],
            'rw' => ['nullable', 'digits_between:1,3'],
            'hubungan_pemohon' => ['required', 'in:diri_sendiri,keluarga,kuasa,perangkat_desa'],
            'desa_pengantar_id' => $pengantarDesaRule,
            'no_surat_pengantar_desa' => $noPengantarRule,
            'tanggal_surat_pengantar' => $tglPengantarRule,
            'catatan_pemohon' => ['nullable', 'string', 'max:1000'],
            'setuju_data_pribadi' => ['accepted'],
        ];
    }

    /**
     * Pesan validasi standar untuk data umum dan NIK/KK/NIP 16 digit.
     *
     * @return array<string, string>
     */
    public function commonMessages(): array
    {
        return [
            'nik.digits' => 'NIK pemohon harus tepat 16 digit angka.',
            'no_hp.regex' => 'Format Nomor HP/WhatsApp harus diawali 08 atau +62.',
            'no_kk.digits' => 'Nomor KK harus tepat 16 digit angka.',
            'setuju_data_pribadi.accepted' => 'Anda wajib menyetujui pemrosesan data pribadi terlebih dahulu.',
        ];
    }

    /**
     * Bangun aturan dan atribut validasi untuk unggahan dokumen persyaratan layanan.
     *
     * @return array{rules: array<string, array<int, string>>, attributes: array<string, string>}
     */
    public function buildDocumentRules(JenisLayanan $layanan, callable $isRequiredCallback): array
    {
        $rules = [];
        $attributes = [];

        foreach ($layanan->persyaratan as $syarat) {
            $fieldKey = 'dokumen.' . $syarat->kode;
            $required = (bool) $isRequiredCallback($syarat);
            $rules[$fieldKey] = [
                $required ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:' . ($syarat->maks_ukuran_kb ?: 2048),
            ];
            $attributes[$fieldKey] = 'Berkas ' . $syarat->kode . ' (' . $syarat->nama . ')';
        }

        return compact('rules', 'attributes');
    }

    /**
     * Simpan permohonan layanan baru beserta pemohon, berkas privat, riwayat awal, dan detail khas layanan.
     */
    public function createApplication(
        JenisLayanan $layanan,
        array $validated,
        Request $request,
        callable $detailCreator,
        ?string $catatanAwal = null,
        string $kanal = 'online',
        ?int $petugasLoketId = null
    ): Permohonan {
        return DB::transaction(function () use ($layanan, $validated, $request, $detailCreator, $catatanAwal, $kanal, $petugasLoketId) {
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

            $statusAwal = $kanal === 'loket' ? 'diperiksa' : 'diajukan';

            $permohonan = Permohonan::create([
                'nomor_registrasi' => $nomorRegistrasi,
                'kode_lacak' => Permohonan::generateKodeLacak(),
                'periode' => $periode,
                'no_urut' => $nextNo,
                'jenis_layanan_id' => $layanan->id,
                'pemohon_id' => $pemohon->id,
                'hubungan_pemohon' => $validated['hubungan_pemohon'],
                'kanal_pengajuan' => $kanal,
                'status' => $statusAwal,
                'petugas_pemeriksa_id' => $kanal === 'loket' ? $petugasLoketId : null,
                'desa_pengantar_id' => !empty($validated['desa_pengantar_id']) ? (int) $validated['desa_pengantar_id'] : null,
                'no_surat_pengantar_desa' => $validated['no_surat_pengantar_desa'] ?? null,
                'tanggal_surat_pengantar' => $validated['tanggal_surat_pengantar'] ?? null,
                'catatan_pemohon' => $validated['catatan_pemohon'] ?? null,
                'diajukan_at' => now(),
            ]);

            $detailCreator($permohonan);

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

            RiwayatStatus::create([
                'permohonan_id' => $permohonan->id,
                'status_dari' => null,
                'status_ke' => $statusAwal,
                'catatan' => $catatanAwal ?: ($kanal === 'loket' ? 'Pendaftaran langsung via Loket PATEN.' : 'Pengajuan layanan ' . $layanan->nama . ' dikirim melalui portal warga.'),
                'pelaku_tipe' => $kanal === 'loket' ? 'petugas' : 'pemohon',
                'user_id' => $kanal === 'loket' ? $petugasLoketId : null,
                'tampil_ke_pemohon' => true,
                'created_at' => now(),
            ]);

            SimpelNotificationService::notifyPermohonan($permohonan, 'registrasi');

            return $permohonan;
        });
    }

    /**
     * Unggah ulang dokumen perbaikan untuk semua jenis layanan ketika status perlu_perbaikan.
     */
    public function resubmitRejectedDocuments(Permohonan $permohonan, Request $request, $rejectedDocs): void
    {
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
    }
}

