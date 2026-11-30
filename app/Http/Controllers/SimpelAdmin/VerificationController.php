<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\DokumenPermohonan;
use App\Models\JenisLayanan;
use App\Models\Permohonan;
use App\Models\RiwayatStatus;
use App\Models\WaNotificationTemplate;
use App\Services\SimpelAuditService;
use App\Services\SimpelNotificationService;
use App\Services\SimpelSlaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Permohonan::with([
            'jenisLayanan',
            'pemohon.village',
            'detailKelahiran',
            'detailKk',
            'detailPindah',
            'detailKematian',
            'detailDispensasiNikah',
            'detailSktm',
            'detailLegalisasi',
            'dokumen',
        ]);

        if ($request->filled('layanan') && $request->layanan !== 'semua') {
            $kode = strtoupper(trim($request->layanan));
            $query->whereHas('jenisLayanan', fn ($lq) => $lq->where('kode', $kode));
        }

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status', $request->status);
        }

        if ($request->filled('antrean') && $request->antrean !== 'semua') {
            match ($request->antrean) {
                'paraf_kasi' => $query->where('status', 'lengkap')
                    ->whereHas('jenisLayanan', fn ($q) => $q->where('perlu_paraf_kasi', true)),
                'ttd_camat' => $query->whereHas('jenisLayanan', fn ($q) => $q->where('perlu_ttd_camat', true))
                    ->where(function ($wq) {
                        $wq->whereIn('status', ['diparaf', 'diproses'])
                            ->orWhere(function ($sq) {
                                $sq->where('status', 'lengkap')
                                    ->whereHas('jenisLayanan', fn ($lq) => $lq->where('perlu_paraf_kasi', false));
                            });
                    }),
                'sla_terlewati' => $query->whereNotNull('target_selesai_at')->where('target_selesai_at', '<', now())->whereNotIn('status', ['selesai', 'diambil', 'ditolak', 'dibatalkan']),
                default => null,
            };
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_registrasi', 'like', "%{$search}%")
                    ->orWhereHas('pemohon', fn ($pq) => $pq->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('detailKelahiran', fn ($dq) => $dq->where('nama_bayi', 'like', "%{$search}%"))
                    ->orWhereHas('detailKk', fn ($dq) => $dq->where('nama_kepala_keluarga', 'like', "%{$search}%"))
                    ->orWhereHas('detailPindah', fn ($dq) => $dq->where('kecamatan_tujuan', 'like', "%{$search}%"))
                    ->orWhereHas('detailKematian', fn ($dq) => $dq->where('nama_almarhum', 'like', "%{$search}%"))
                    ->orWhereHas('detailSktm', fn ($dq) => $dq->where('nama_subjek', 'like', "%{$search}%"))
                    ->orWhereHas('detailLegalisasi', fn ($dq) => $dq->where('nama_pns', 'like', "%{$search}%"));
            });
        }

        $permohonanList = $query->orderByDesc('diajukan_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $layananList = JenisLayanan::orderBy('id')->get();

        $ttdCamatCount = Permohonan::whereHas('jenisLayanan', fn ($q) => $q->where('perlu_ttd_camat', true))
            ->where(function ($wq) {
                $wq->whereIn('status', ['diparaf', 'diproses'])
                    ->orWhere(function ($sq) {
                        $sq->where('status', 'lengkap')
                            ->whereHas('jenisLayanan', fn ($lq) => $lq->where('perlu_paraf_kasi', false));
                    });
            })
            ->count();

        $stats = [
            'total' => Permohonan::count(),
            'antrean' => Permohonan::whereIn('status', ['diajukan', 'diperiksa'])->count(),
            'perbaikan' => Permohonan::where('status', 'perlu_perbaikan')->count(),
            'proses' => Permohonan::whereIn('status', ['lengkap', 'diparaf', 'diproses'])->count(),
            'selesai' => Permohonan::whereIn('status', ['selesai', 'diambil'])->count(),
            'paraf_kasi' => Permohonan::where('status', 'lengkap')->whereHas('jenisLayanan', fn ($q) => $q->where('perlu_paraf_kasi', true))->count(),
            'ttd_camat' => $ttdCamatCount,
            'sla_terlewati' => Permohonan::whereNotNull('target_selesai_at')->where('target_selesai_at', '<', now())->whereNotIn('status', ['selesai', 'diambil', 'ditolak', 'dibatalkan'])->count(),
        ];

        return view('simpel-admin.dashboard', compact('permohonanList', 'stats', 'layananList'));
    }

    public function show(Permohonan $permohonan): View
    {
        $permohonan->load([
            'jenisLayanan.persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan'),
            'pemohon.village',
            'desaPengantar',
            'detailKelahiran',
            'detailKk',
            'anggotaKkPerubahan',
            'detailPindah.desaAsal',
            'anggotaPindah',
            'detailKematian',
            'detailDispensasiNikah',
            'calonPengantin',
            'detailSktm',
            'detailLegalisasi',
            'dokumen.persyaratan',
            'dokumen.verifikator',
            'riwayatStatus.user',
            'notifikasiLogs.pengirim',
            'petugasPemeriksa',
            'petugasProses',
        ]);

        $dokumenBySyarat = $permohonan->dokumen
            ->groupBy('persyaratan_id')
            ->map(fn ($group) => $group->sortByDesc('versi')->values());

        $waTemplates = [
            'diterima' => WaNotificationTemplate::getByKode('diterima')?->isi_template ?? '',
            'tidak_lengkap' => WaNotificationTemplate::getByKode('tidak_lengkap')?->isi_template ?? '',
            'ditolak' => WaNotificationTemplate::getByKode('ditolak')?->isi_template ?? '',
        ];

        return view('simpel-admin.permohonan.show', compact('permohonan', 'dokumenBySyarat', 'waTemplates'));
    }

    public function verifyDocument(Request $request, DokumenPermohonan $dokumen): JsonResponse
    {
        $user = $request->user();
        if (!$user->canVerifyLoketDocuments()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Petugas Pelayanan atau Kepala Seksi Pelayanan yang berwenang memverifikasi berkas persyaratan.',
            ], 403);
        }

        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:sesuai,tidak_sesuai'],
            'catatan_verifikasi' => ['required_if:status_verifikasi,tidak_sesuai', 'nullable', 'string', 'max:255'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan wajib diisi apabila berkas dinyatakan tidak sesuai.',
        ]);

        $permohonan = DB::transaction(function () use ($dokumen, $validated, $user) {
            $dokumen->update([
                'status_verifikasi' => $validated['status_verifikasi'],
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_at' => now(),
            ]);

            $permohonan = $dokumen->permohonan()->lockForUpdate()->first();
            if ($permohonan && $permohonan->status === 'diajukan') {
                $permohonan->update([
                    'status' => 'diperiksa',
                    'petugas_pemeriksa_id' => $user->id,
                ]);

                RiwayatStatus::create([
                    'permohonan_id' => $permohonan->id,
                    'status_dari' => 'diajukan',
                    'status_ke' => 'diperiksa',
                    'catatan' => 'Pemeriksaan berkas persyaratan dimulai oleh petugas.',
                    'pelaku_tipe' => 'petugas',
                    'user_id' => $user->id,
                    'tampil_ke_pemohon' => true,
                    'created_at' => now(),
                ]);
            }

            return $permohonan->fresh();
        });

        SimpelAuditService::log('verifikasi_dokumen', 'dokumen_permohonan', $dokumen->id, null, [
            'status_verifikasi' => $dokumen->status_verifikasi,
            'catatan_verifikasi' => $dokumen->catatan_verifikasi,
            'permohonan_id' => $dokumen->permohonan_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => $validated['status_verifikasi'] === 'sesuai'
                ? 'Berkas ditandai Sesuai.'
                : 'Berkas ditandai Tidak Sesuai beserta catatan perbaikan.',
            'dokumen' => [
                'id' => $dokumen->id,
                'status_verifikasi' => $dokumen->status_verifikasi,
                'catatan_verifikasi' => $dokumen->catatan_verifikasi,
            ],
            'permohonan_status' => $permohonan?->status,
            'permohonan_status_label' => $permohonan?->status_label,
        ]);
    }

    public function updateStatus(Request $request, Permohonan $permohonan): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diperiksa,perlu_perbaikan,lengkap,diparaf,diproses,selesai,diambil,ditolak'],
            'catatan' => ['required_if:status,perlu_perbaikan', 'nullable', 'string', 'max:255'],
            'nomor_dokumen_hasil' => ['nullable', 'string', 'max:80'],
            'alasan_penolakan' => ['required_if:status,ditolak', 'nullable', 'string', 'max:255'],
        ], [
            'catatan.required_if' => 'Catatan perbaikan wajib diisi saat mengembalikan berkas.',
            'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $newStatus = $validated['status'];
        $user = $request->user();

        // Pembatasan Hak Akses Spesifik Berdasarkan Peran (Tabel 2 & Tabel 3 Rancangan)
        if ($newStatus === 'diparaf' && !$user->canParafKasi()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Kepala Seksi Pelayanan Masyarakat yang berwenang memberikan Paraf Kasi.',
            ], 403);
        }

        if ($user->canSignCamat()) {
            if (!in_array($newStatus, ['diproses', 'selesai', 'ditolak'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Peran Camat/Sekretaris Kecamatan khusus untuk penandatanganan dokumen (TTD) atau penolakan berkas, bukan pemeriksaan awal loket.',
                ], 403);
            }
            $permohonan->loadMissing('jenisLayanan');
            if (!$permohonan->jenisLayanan?->perlu_ttd_camat && $newStatus !== 'ditolak') {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan ini tidak memerlukan tanda tangan Camat/Sekcam.',
                ], 422);
            }
        } elseif (!$user->canVerifyLoketDocuments()) {
            return response()->json([
                'success' => false,
                'message' => 'Peran Anda tidak memiliki wewenang mengubah status permohonan layanan.',
            ], 403);
        }

        if ($newStatus === 'lengkap') {
            $permohonan->load([
                'jenisLayanan.persyaratan',
                'detailKelahiran',
                'detailKk',
                'detailPindah',
                'dokumen',
            ]);
            $latestBySyarat = $permohonan->dokumen
                ->groupBy('persyaratan_id')
                ->map(fn ($g) => $g->sortByDesc('versi')->first());

            // Check no latest uploaded doc is rejected or pending
            $pendingOrRejected = $latestBySyarat->filter(fn ($d) => $d->status_verifikasi !== 'sesuai');
            if ($pendingOrRejected->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seluruh berkas yang diunggah harus diverifikasi Sesuai terlebih dahulu sebelum menyatakan berkas Lengkap.',
                ], 422);
            }

            // Ensure mandatory docs exist according to service rules
            $layananKode = $permohonan->jenisLayanan->kode;
            foreach ($permohonan->jenisLayanan->persyaratan as $syarat) {
                $isRequired = match ($layananKode) {
                    'KLH' => (bool) $syarat->wajib || ($syarat->kode === 'KLH-05' && $permohonan->detailKelahiran?->status_perkawinan_ortu === 'tercatat'),
                    'KK' => match ($syarat->kode) {
                        'KK-01' => true,
                        'KK-02', 'KK-03' => (bool) $permohonan->detailKk?->ada_perubahan_perkawinan,
                        'KK-04' => (bool) $permohonan->detailKk?->ada_perubahan_pendidikan,
                        'KK-05' => (bool) $permohonan->detailKk?->ada_perubahan_pekerjaan,
                        'KK-06' => (bool) $permohonan->detailKk?->ada_pindah_antar_kecamatan,
                        default => (bool) $syarat->wajib,
                    },
                    'PND' => match ($syarat->kode) {
                        'PND-01', 'PND-02' => true,
                        'PND-03' => false,
                        'PND-04' => (bool) $permohonan->detailPindah?->ada_perubahan_perkawinan,
                        default => (bool) $syarat->wajib,
                    },
                    default => (bool) $syarat->wajib,
                };
                if ($isRequired && !$latestBySyarat->has($syarat->id)) {
                    return response()->json([
                        'success' => false,
                        'message' => "Berkas wajib {$syarat->kode} ({$syarat->nama}) belum diunggah.",
                    ], 422);
                }
            }
        }

        DB::transaction(function () use ($permohonan, $validated, $newStatus, $user) {
            $oldStatus = $permohonan->status;
            $updateData = ['status' => $newStatus];

            if ($newStatus === 'diperiksa' || $newStatus === 'perlu_perbaikan') {
                $updateData['petugas_pemeriksa_id'] = $user->id;
            }

            if ($newStatus === 'lengkap') {
                $now = now();
                $lengkapAt = $permohonan->lengkap_at ?? $now;
                $updateData['lengkap_at'] = $lengkapAt;
                $updateData['target_selesai_at'] = $permohonan->target_selesai_at
                    ?? SimpelSlaService::calculateTargetSelesai($lengkapAt, (int) ($permohonan->jenisLayanan->standar_waktu_menit ?? 1440));
                $updateData['petugas_pemeriksa_id'] = $user->id;
            }

            if (in_array($newStatus, ['diparaf', 'diproses'], true)) {
                $updateData['petugas_proses_id'] = $user->id;
            }

            if ($newStatus === 'selesai') {
                $updateData['selesai_at'] = now();
                $updateData['petugas_proses_id'] = $user->id;
                if (!empty($validated['nomor_dokumen_hasil'])) {
                    $updateData['nomor_dokumen_hasil'] = $validated['nomor_dokumen_hasil'];
                }
            }

            if ($newStatus === 'diambil') {
                $updateData['diambil_at'] = now();
            }

            if ($newStatus === 'ditolak') {
                $updateData['alasan_penolakan'] = $validated['alasan_penolakan'];
            }

            $permohonan->update($updateData);

            $defaultSignedNote = $user->canSignCamat() && in_array($newStatus, ['diproses', 'selesai'], true)
                ? "Dokumen telah ditandatangani oleh {$user->role_label} ({$user->name})."
                : null;

            $note = $validated['catatan']
                ?? ($newStatus === 'ditolak' ? $validated['alasan_penolakan'] : null)
                ?? $defaultSignedNote
                ?? match ($newStatus) {
                    'diperiksa' => 'Berkas sedang diperiksa petugas.',
                    'lengkap' => 'Berkas lengkap dan sesuai; perhitungan standar waktu layanan dimulai.',
                    'diparaf' => 'Berkas diparaf Kepala Seksi Pelayanan Masyarakat.',
                    'diproses' => 'Berkas diteruskan untuk penandatanganan Camat / Sekretaris Kecamatan.',
                    'selesai' => 'Dokumen selesai diproses dan siap diambil.',
                    'diambil' => 'Dokumen telah diserahkan dan diterima pemohon.',
                    default => 'Status permohonan diperbarui.',
                };

            RiwayatStatus::create([
                'permohonan_id' => $permohonan->id,
                'status_dari' => $oldStatus,
                'status_ke' => $newStatus,
                'catatan' => $note,
                'pelaku_tipe' => 'petugas',
                'user_id' => $user->id,
                'tampil_ke_pemohon' => true,
                'created_at' => now(),
            ]);

            SimpelAuditService::log('ubah_status', 'permohonan', $permohonan->id, ['status' => $oldStatus], [
                'status' => $newStatus,
                'catatan' => $note,
            ]);
        });

        $permohonan->refresh();

        $waLog = null;
        if (in_array($newStatus, ['perlu_perbaikan', 'ditolak', 'selesai'], true)) {
            $alasan = match ($newStatus) {
                'perlu_perbaikan' => $validated['catatan'] ?? null,
                'ditolak' => $validated['alasan_penolakan'] ?? null,
                default => null,
            };
            $waLog = SimpelNotificationService::sendStatusTemplateWhatsapp($permohonan, $newStatus, $alasan);
        } elseif (in_array($newStatus, ['lengkap', 'diproses'], true)) {
            SimpelNotificationService::notifyPermohonan($permohonan, $newStatus, $validated['catatan'] ?? null);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status permohonan diperbarui menjadi ' . $permohonan->status_label . '.',
            'status' => $permohonan->status,
            'status_label' => $permohonan->status_label,
            'wa_notification' => $waLog ? [
                'id' => $waLog->id,
                'status' => $waLog->status,
                'tujuan' => $waLog->tujuan,
                'pesan_galat' => $waLog->pesan_galat,
                'isi' => $waLog->isi,
            ] : null,
        ]);
    }

    public function previewDocument(DokumenPermohonan $dokumen): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        if (!$disk->exists($dokumen->path_file)) {
            abort(404, 'Berkas dokumen tidak ditemukan.');
        }

        SimpelAuditService::log('lihat_dokumen', 'dokumen_permohonan', $dokumen->id);

        return response()->file($disk->path($dokumen->path_file), [
            'Content-Type' => $dokumen->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . basename($dokumen->nama_file_asli) . '"',
        ]);
    }

    public function printF201(Permohonan $permohonan): View
    {
        $permohonan->load(['jenisLayanan', 'pemohon.village', 'desaPengantar', 'detailKelahiran']);

        return view('frontend.simpel.f201', compact('permohonan'));
    }

    public function printF103(Permohonan $permohonan): View
    {
        $permohonan->load(['jenisLayanan', 'pemohon.village', 'detailPindah.desaAsal', 'anggotaPindah']);

        return view('frontend.simpel.f103', compact('permohonan'));
    }
}

