<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiLog;
use App\Models\Pengaturan;
use App\Models\WaNotificationTemplate;
use App\Services\SimpelAuditService;
use App\Services\WaraWhatsappService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaTemplateAndTrackerController extends Controller
{
    /**
     * Halaman Master Template Notifikasi WhatsApp (Diterima, Data Tidak Lengkap, Ditolak)
     * & Konfigurasi Gateway WARA Ponorogo.
     */
    public function templates(): View
    {
        // Pastikan 3 master template selalu tersedia
        foreach (array_keys(WaNotificationTemplate::DEFAULT_TEMPLATES) as $kode) {
            WaNotificationTemplate::getByKode($kode);
        }

        $templates = WaNotificationTemplate::with('updater')
            ->orderByRaw("FIELD(kode, 'diterima', 'tidak_lengkap', 'ditolak')")
            ->get();

        $waraBaseUrl = WaraWhatsappService::resolveBaseUrl();
        $hasToken = WaraWhatsappService::resolveToken() !== '';

        return view('simpel-admin.template-wa.index', compact('templates', 'waraBaseUrl', 'hasToken'));
    }

    /**
     * Simpan perubahan teks Master Template WA.
     * Sesuai ketentuan: template 'diterima' TIDAK memiliki variabel dinamis.
     */
    public function updateTemplate(Request $request, WaNotificationTemplate $template): RedirectResponse
    {
        if (!$request->user()->hasSimpelRole('admin', 'kasi_pelayanan')) {
            abort(403, 'Hanya Pengelola Sistem atau Kepala Seksi Pelayanan yang berwenang mengubah Master Template WA.');
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'isi_template' => ['required', 'string', 'min:10', 'max:2000'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $isiTemplate = trim($validated['isi_template']);

        // Pastikan template 'diterima' tidak mengandung variabel dinamis {apapun}
        if ($template->kode === 'diterima' && preg_match('/\{[a-zA-Z0-9_]+\}/', $isiTemplate)) {
            return back()
                ->withInput()
                ->with('error', 'Template Notifikasi Diterima tidak boleh menggunakan variabel dinamis ({...}). Gunakan teks statis.');
        }

        $sebelum = $template->only(['nama', 'isi_template', 'aktif']);

        $template->update([
            'nama' => $validated['nama'],
            'isi_template' => $isiTemplate,
            'aktif' => $request->boolean('aktif'),
            'updated_by' => $request->user()->id,
        ]);

        SimpelAuditService::log('ubah_template_wa', 'wa_notification_templates', $template->id, $sebelum, [
            'kode' => $template->kode,
            'nama' => $template->nama,
            'isi_template' => $template->isi_template,
            'aktif' => $template->aktif,
        ]);

        return back()->with('success', "Master template '{$template->nama}' berhasil diperbarui.");
    }

    /**
     * Simpan konfigurasi koneksi REST API WARA Ponorogo (Base URL & Bearer Token).
     */
    public function updateGatewayConfig(Request $request): RedirectResponse
    {
        if (!$request->user()->hasSimpelRole('admin', 'kasi_pelayanan')) {
            abort(403, 'Hanya Pengelola Sistem atau Kepala Seksi Pelayanan yang berwenang mengubah konfigurasi API WARA.');
        }

        $validated = $request->validate([
            'wara_base_url' => ['required', 'url', 'max:200'],
            'wara_api_token' => ['nullable', 'string', 'max:500'],
        ]);

        Pengaturan::set('wara_base_url', rtrim($validated['wara_base_url'], '/'), 'Base URL REST API WARA Ponorogo');

        if ($request->filled('wara_api_token')) {
            Pengaturan::set('wara_api_token', trim($validated['wara_api_token']), 'Bearer Token autentikasi API WARA Ponorogo');
        }

        SimpelAuditService::log('ubah_konfigurasi_wara', 'pengaturan', null, null, [
            'wara_base_url' => rtrim($validated['wara_base_url'], '/'),
            'token_updated' => $request->filled('wara_api_token'),
        ]);

        return back()->with('success', 'Konfigurasi REST API WARA Ponorogo berhasil disimpan.');
    }

    /**
     * Halaman Menu Tracker Pengiriman Pesan WhatsApp (Memantau berhasil terkirim atau gagal).
     */
    public function tracker(Request $request): View
    {
        $query = NotifikasiLog::with(['permohonan.jenisLayanan', 'permohonan.pemohon', 'pengirim']);

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status', $request->status);
        }

        if ($request->filled('jenis') && $request->jenis !== 'semua') {
            $query->where('jenis', $request->jenis);
        }

        if ($request->filled('provider') && $request->provider !== 'semua') {
            $query->where('provider', $request->provider);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('tujuan', 'like', "%{$search}%")
                    ->orWhere('isi', 'like', "%{$search}%")
                    ->orWhere('pesan_galat', 'like', "%{$search}%")
                    ->orWhereHas('permohonan', fn ($pq) => $pq->where('nomor_registrasi', 'like', "%{$search}%"));
            });
        }

        $notifikasiList = $query->orderByDesc('id')->paginate(20)->withQueryString();

        $stats = [
            'total' => NotifikasiLog::count(),
            'terkirim' => NotifikasiLog::where('status', 'terkirim')->count(),
            'gagal' => NotifikasiLog::where('status', 'gagal')->count(),
            'antri' => NotifikasiLog::where('status', 'antri')->count(),
            'wara_total' => NotifikasiLog::where('provider', 'wara')->count(),
        ];

        return view('simpel-admin.notifikasi.index', compact('notifikasiList', 'stats'));
    }

    /**
     * Kirim ulang (Retry) pesan WA yang gagal melalui menu Tracker.
     */
    public function retrySend(Request $request, NotifikasiLog $notifikasiLog): JsonResponse|RedirectResponse
    {
        if (!$request->user()->hasSimpelRole('admin', 'kasi_pelayanan', 'petugas_loket')) {
            abort(403, 'Peran Anda tidak berwenang mengirim ulang pesan WhatsApp.');
        }

        $updated = WaraWhatsappService::retry($notifikasiLog, $request->user()->id);

        SimpelAuditService::log('kirim_ulang_wa', 'notifikasi_log', $updated->id, null, [
            'tujuan' => $updated->tujuan,
            'status' => $updated->status,
            'http_status' => $updated->http_status,
        ]);

        $msg = $updated->status === 'terkirim'
            ? "Pesan WhatsApp ke {$updated->tujuan} berhasil dikirim ulang!"
            : "Pengiriman ulang ke {$updated->tujuan} gagal: {$updated->pesan_galat}";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $updated->status === 'terkirim',
                'message' => $msg,
                'status' => $updated->status,
                'pesan_galat' => $updated->pesan_galat,
            ], $updated->status === 'terkirim' ? 200 : 422);
        }

        return back()->with($updated->status === 'terkirim' ? 'success' : 'error', $msg);
    }

    /**
     * Uji coba kirim pesan WA langsung ke endpoint WARA API.
     */
    public function testSend(Request $request): RedirectResponse
    {
        if (!$request->user()->hasSimpelRole('admin', 'kasi_pelayanan')) {
            abort(403, 'Hanya Pengelola Sistem atau Kasi Pelayanan yang dapat melakukan uji kirim WA.');
        }

        $validated = $request->validate([
            'to' => ['required', 'string', 'min:9', 'max:20'],
            'message' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $log = WaraWhatsappService::sendAndLog(
            $validated['to'],
            $validated['message'],
            'uji_coba',
            null,
            $request->user()->id
        );

        if ($log->status === 'terkirim') {
            return back()->with('success', "Uji kirim WA ke {$log->tujuan} BERHASIL terkirim (HTTP {$log->http_status}).");
        }

        return back()->with('error', "Uji kirim WA ke {$log->tujuan} GAGAL: {$log->pesan_galat}");
    }
}
