<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Services\SimpelAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TindakLanjutController extends Controller
{
    public function index(Request $request): View
    {
        $query = TindakLanjut::with(['penanggungJawab', 'pengaduan']);

        if ($request->filled('sumber') && $request->sumber !== 'semua') {
            $query->where('sumber', $request->sumber);
        }

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status', $request->status);
        }

        if ($request->filled('periode') && $request->periode !== 'semua') {
            $query->where('periode', $request->periode);
        }

        $tindakLanjutList = $query->orderBy('target_tanggal')->paginate(15)->withQueryString();

        $stats = [
            'total' => TindakLanjut::count(),
            'belum_dimulai' => TindakLanjut::where('status', 'belum_dimulai')->count(),
            'berjalan' => TindakLanjut::where('status', 'berjalan')->count(),
            'selesai' => TindakLanjut::where('status', 'selesai')->count(),
        ];

        $users = User::whereIn('role', User::SIMPEL_ROLES)->where('aktif', true)->orderBy('name')->get();
        $pengaduanOptions = Pengaduan::whereIn('status', ['baru', 'diproses'])->orderByDesc('id')->get();
        $periodeList = TindakLanjut::select('periode')->distinct()->pluck('periode');

        return view('simpel-admin.tindak-lanjut.index', compact(
            'tindakLanjutList',
            'stats',
            'users',
            'pengaduanOptions',
            'periodeList'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$request->user()->canManagePengaduanAndSkm()) {
            abort(403, 'Hanya Tim SKM/Pengelola Pengaduan atau Kepala Seksi Pelayanan yang berwenang mendaftarkan rencana tindak lanjut.');
        }

        $validated = $request->validate([
            'sumber' => ['required', 'in:skm,fkp,pengaduan,monev'],
            'periode' => ['required', 'string', 'max:20'],
            'unsur_atau_masalah' => ['required', 'string', 'max:200'],
            'temuan' => ['nullable', 'string'],
            'rencana_tindak_lanjut' => ['required', 'string'],
            'penanggung_jawab_id' => ['nullable', 'exists:users,id'],
            'target_tanggal' => ['required', 'date'],
            'pengaduan_id' => ['nullable', 'exists:pengaduan,id'],
        ]);

        $tl = TindakLanjut::create($validated);

        SimpelAuditService::log('tambah_tindak_lanjut', 'tindak_lanjut', $tl->id, null, $validated);

        return back()->with('success', 'Rencana tindak lanjut berhasil didaftarkan.');
    }

    public function updateRealisasi(Request $request, TindakLanjut $tindakLanjut): JsonResponse|RedirectResponse
    {
        if (!$request->user()->canManagePengaduanAndSkm() && $tindakLanjut->penanggung_jawab_id !== $request->user()->id) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Tim SKM/Pengaduan, Kasi Pelayanan, atau PIC terkait yang dapat memperbarui realisasi.',
                ], 403);
            }
            abort(403, 'Hanya Tim SKM/Pengaduan, Kasi Pelayanan, atau PIC terkait yang dapat memperbarui realisasi.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:belum_dimulai,berjalan,selesai'],
            'realisasi' => ['required_if:status,selesai', 'nullable', 'string'],
            'tanggal_realisasi' => ['required_if:status,selesai', 'nullable', 'date'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'realisasi.required_if' => 'Uraian realisasi wajib diisi bila status telah selesai.',
            'tanggal_realisasi.required_if' => 'Tanggal realisasi wajib diisi bila status telah selesai.',
        ]);

        $sebelum = $tindakLanjut->toArray();

        $updateData = [
            'status' => $validated['status'],
            'realisasi' => $validated['realisasi'] ?? $tindakLanjut->realisasi,
            'tanggal_realisasi' => $validated['tanggal_realisasi'] ?? $tindakLanjut->tanggal_realisasi,
        ];

        if ($request->hasFile('bukti')) {
            if ($tindakLanjut->bukti_path && Storage::exists($tindakLanjut->bukti_path)) {
                Storage::delete($tindakLanjut->bukti_path);
            }
            $updateData['bukti_path'] = $request->file('bukti')->store('tindak_lanjut_bukti');
        }

        $tindakLanjut->update($updateData);

        SimpelAuditService::log('update_realisasi_tindak_lanjut', 'tindak_lanjut', $tindakLanjut->id, $sebelum, $updateData);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status realisasi tindak lanjut berhasil diperbarui.',
                'tindak_lanjut' => $tindakLanjut->fresh(),
            ]);
        }

        return back()->with('success', 'Status realisasi tindak lanjut berhasil diperbarui.');
    }

    public function downloadBukti(TindakLanjut $tindakLanjut): BinaryFileResponse
    {
        if (!$tindakLanjut->bukti_path || !Storage::exists($tindakLanjut->bukti_path)) {
            abort(404, 'Berkas bukti dokumentasi tidak ditemukan.');
        }

        return response()->download(Storage::path($tindakLanjut->bukti_path));
    }
}
