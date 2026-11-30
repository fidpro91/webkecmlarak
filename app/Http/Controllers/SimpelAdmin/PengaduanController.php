<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Services\SimpelAuditService;
use App\Services\SimpelNotificationService;
use App\Services\SimpelSlaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PengaduanController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pengaduan::with(['petugas', 'permohonan']);

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status', $request->status);
        }

        if ($request->filled('kategori') && $request->kategori !== 'semua') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('kanal') && $request->kanal !== 'semua') {
            $query->where('kanal', $request->kanal);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pengaduan', 'like', "%{$search}%")
                    ->orWhere('nama_pengadu', 'like', "%{$search}%")
                    ->orWhere('isi', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $pengaduanList = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => Pengaduan::count(),
            'baru' => Pengaduan::where('status', 'baru')->count(),
            'diproses' => Pengaduan::where('status', 'diproses')->count(),
            'selesai' => Pengaduan::where('status', 'selesai')->count(),
            'ditutup' => Pengaduan::where('status', 'ditutup')->count(),
        ];

        return view('simpel-admin.pengaduan.index', compact('pengaduanList', 'stats'));
    }

    /**
     * Catat pengaduan dari kanal non-web (WhatsApp, QR, Kotak Saran, Telepon, Email, Tatap Muka)
     * menjadi satu sistem tiket PGD-YYYYMM-XXXX sesuai Modul E.1.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!$request->user()->hasSimpelRole('pengelola_pengaduan', 'kasi_pelayanan', 'petugas_loket')) {
            abort(403, 'Peran Anda tidak berwenang menginput tiket pengaduan baru.');
        }

        $validated = $request->validate([
            'kanal' => ['required', 'in:web,whatsapp,qr,kotak_saran,telepon,email,tatap_muka'],
            'kategori' => ['required', 'in:' . implode(',', array_keys(Pengaduan::KATEGORI_LABELS))],
            'anonim' => ['nullable', 'boolean'],
            'nama_pengadu' => ['required_without:anonim', 'nullable', 'string', 'max:120'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'nomor_registrasi' => ['nullable', 'string', 'max:30'],
            'isi' => ['required', 'string', 'min:5', 'max:2000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $isAnonim = $request->boolean('anonim');
        $permohonanId = null;
        if (!empty($validated['nomor_registrasi'])) {
            $permohonanId = Permohonan::where('nomor_registrasi', trim($validated['nomor_registrasi']))->value('id');
        }

        $lampiranPath = $request->hasFile('lampiran')
            ? $request->file('lampiran')->store('pengaduan_lampiran')
            : null;

        $targetHari = (int) (Pengaturan::get('target_respon_pengaduan_hari', '3') ?: 3);

        $pengaduan = Pengaduan::create([
            'nomor_pengaduan' => Pengaduan::generateNomorPengaduan(),
            'permohonan_id' => $permohonanId,
            'nama_pengadu' => $isAnonim ? 'Anonim' : ($validated['nama_pengadu'] ?? null),
            'no_hp' => $isAnonim ? null : ($validated['no_hp'] ?? null),
            'email' => $isAnonim ? null : ($validated['email'] ?? null),
            'anonim' => $isAnonim,
            'kanal' => $validated['kanal'],
            'kategori' => $validated['kategori'],
            'isi' => $validated['isi'],
            'lampiran_path' => $lampiranPath,
            'status' => 'baru',
            'target_tanggapan_at' => SimpelSlaService::addWorkingDays(now(), $targetHari),
        ]);

        SimpelNotificationService::notifyPengaduan($pengaduan, 'terbit');
        SimpelAuditService::log('catat_pengaduan_kanal', 'pengaduan', $pengaduan->id, null, [
            'nomor_pengaduan' => $pengaduan->nomor_pengaduan,
            'kanal' => $pengaduan->kanal,
            'kategori' => $pengaduan->kategori,
        ]);

        return redirect()->route('simpel.admin.pengaduan.show', $pengaduan)
            ->with('success', "Tiket pengaduan multi-kanal ({$pengaduan->nomor_pengaduan}) berhasil dicatat.");
    }

    public function show(Pengaduan $pengaduan): View
    {
        $pengaduan->load(['petugas', 'permohonan.jenisLayanan', 'tindakLanjut.penanggungJawab']);

        SimpelAuditService::log('lihat_pengaduan', 'pengaduan', $pengaduan->id);

        return view('simpel-admin.pengaduan.show', compact('pengaduan'));
    }

    public function tanggapi(Request $request, Pengaduan $pengaduan): JsonResponse|RedirectResponse
    {
        if (!$request->user()->canManagePengaduanAndSkm()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Tim Pengelola Pengaduan atau Kepala Seksi Pelayanan yang berwenang menanggapi tiket pengaduan.',
                ], 403);
            }
            abort(403, 'Hanya Tim Pengelola Pengaduan atau Kepala Seksi Pelayanan yang berwenang menanggapi tiket pengaduan.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:diproses,selesai,ditutup'],
            'tanggapan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'tanggapan.required' => 'Isi tanggapan petugas wajib diisi.',
            'tanggapan.min' => 'Tanggapan minimal 5 karakter.',
        ]);

        $sebelum = [
            'status' => $pengaduan->status,
            'tanggapan' => $pengaduan->tanggapan,
            'ditangani_oleh' => $pengaduan->ditangani_oleh,
        ];

        $pengaduan->update([
            'status' => $validated['status'],
            'tanggapan' => $validated['tanggapan'],
            'ditangani_oleh' => $request->user()->id,
            'ditanggapi_at' => now(),
        ]);

        if (in_array($pengaduan->status, ['selesai', 'ditutup'], true)) {
            SimpelNotificationService::notifyPengaduan($pengaduan, 'ditanggapi');
        }

        SimpelAuditService::log('tanggapi_pengaduan', 'pengaduan', $pengaduan->id, $sebelum, [
            'status' => $pengaduan->status,
            'tanggapan' => $pengaduan->tanggapan,
            'ditangani_oleh' => $pengaduan->ditangani_oleh,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tanggapan resmi pengaduan berhasil disimpan.',
                'status' => $pengaduan->status,
                'status_label' => $pengaduan->status_label,
            ]);
        }

        return back()->with('success', 'Tanggapan resmi pengaduan berhasil disimpan.');
    }

    public function downloadLampiran(Pengaduan $pengaduan): BinaryFileResponse
    {
        if (!$pengaduan->lampiran_path || !Storage::exists($pengaduan->lampiran_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        SimpelAuditService::log('unduh_lampiran_pengaduan', 'pengaduan', $pengaduan->id);

        return response()->download(Storage::path($pengaduan->lampiran_path));
    }
}
