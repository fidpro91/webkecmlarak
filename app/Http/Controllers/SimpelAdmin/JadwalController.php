<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Models\JadwalPetugas;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\SimpelAuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = $request->input('bulan', Carbon::today()->format('Y-m'));

        $startOfMonth = Carbon::parse($bulan)->startOfMonth();
        $endOfMonth = Carbon::parse($bulan)->endOfMonth();

        $jadwalList = JadwalPetugas::with(['user', 'pengganti', 'pembuat'])
            ->whereBetween('tanggal', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $today = Carbon::today()->format('Y-m-d');
        $jadwalHariIni = JadwalPetugas::with(['user', 'pengganti'])
            ->where('tanggal', $today)
            ->first();

        $hariLiburList = HariLibur::whereYear('tanggal', Carbon::parse($bulan)->year)
            ->orderBy('tanggal')
            ->get();

        $petugasUsers = User::whereIn('role', ['petugas_loket', 'kasi_pelayanan', 'verifikator_simpel'])
            ->where('aktif', true)
            ->orderBy('name')
            ->get();

        $jamBuka = Pengaturan::get('jam_buka_loket', '08:00');
        $jamTutup = Pengaturan::get('jam_tutup_loket', '15:00');
        $jamKeterangan = Pengaturan::get('jam_layanan_keterangan', 'Senin - Kamis: 08.00 - 15.00 WIB | Jumat: 08.00 - 11.30 & 13.00 - 14.30 WIB');

        return view('simpel-admin.jadwal.index', compact(
            'jadwalList',
            'jadwalHariIni',
            'hariLiburList',
            'petugasUsers',
            'bulan',
            'jamBuka',
            'jamTutup',
            'jamKeterangan'
        ));
    }

    public function storeJadwal(Request $request): RedirectResponse
    {
        if (!$request->user()->canManageJadwal()) {
            abort(403, 'Hanya Kepala Seksi Pelayanan Masyarakat atau Pengelola Sistem yang berwenang menyusun jadwal petugas.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'peran_loket' => ['required', 'in:utama,pengganti'],
            'status' => ['required', 'in:bertugas,berhalangan,tugas_luar,cuti'],
            'pengganti_user_id' => ['nullable', 'exists:users,id', 'different:user_id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'user_id.required' => 'Petugas loket wajib dipilih.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'pengganti_user_id.different' => 'Petugas pengganti tidak boleh sama dengan petugas utama.',
        ]);

        $jadwal = JadwalPetugas::updateOrCreate(
            [
                'user_id' => $validated['user_id'],
                'tanggal' => $validated['tanggal'],
                'jam_mulai' => $validated['jam_mulai'] . ':00',
            ],
            [
                'jam_selesai' => $validated['jam_selesai'] . ':00',
                'peran_loket' => $validated['peran_loket'],
                'status' => $validated['status'],
                'pengganti_user_id' => $validated['pengganti_user_id'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'dibuat_oleh' => $request->user()->id,
            ]
        );

        SimpelAuditService::log('simpan_jadwal', 'jadwal_petugas', $jadwal->id, null, $validated);

        return back()->with('success', 'Jadwal petugas loket berhasil disimpan.');
    }

    public function updateStatus(Request $request, JadwalPetugas $jadwal): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (!$user->canManageJadwal() && $jadwal->user_id !== $user->id) {
            abort(403, 'Anda hanya dapat memperbarui status kehadiran pada jadwal Anda sendiri.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:bertugas,berhalangan,tugas_luar,cuti'],
            'pengganti_user_id' => ['nullable', 'exists:users,id', 'different:user_id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'pengganti_user_id.different' => 'Petugas pengganti tidak boleh sama dengan petugas yang berhalangan.',
        ]);

        $sebelum = [
            'status' => $jadwal->status,
            'pengganti_user_id' => $jadwal->pengganti_user_id,
            'catatan' => $jadwal->catatan,
        ];

        $jadwal->update([
            'status' => $validated['status'],
            'pengganti_user_id' => $validated['status'] === 'bertugas' ? null : ($validated['pengganti_user_id'] ?? null),
            'catatan' => $validated['catatan'] ?? null,
        ]);

        SimpelAuditService::log('ubah_status_jadwal', 'jadwal_petugas', $jadwal->id, $sebelum, $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status petugas loket berhasil diperbarui.',
                'status' => $jadwal->status,
                'status_label' => $jadwal->status_label,
            ]);
        }

        return back()->with('success', 'Status petugas loket berhasil diperbarui.');
    }

    public function destroyJadwal(Request $request, JadwalPetugas $jadwal): RedirectResponse
    {
        if (!$request->user()->canManageJadwal()) {
            abort(403, 'Hanya Kepala Seksi Pelayanan atau Pengelola Sistem yang berwenang menghapus jadwal.');
        }

        $id = $jadwal->id;
        $data = $jadwal->toArray();
        $jadwal->delete();

        SimpelAuditService::log('hapus_jadwal', 'jadwal_petugas', $id, $data);

        return back()->with('success', 'Jadwal petugas loket berhasil dihapus.');
    }

    public function storeHariLibur(Request $request): RedirectResponse
    {
        if (!$request->user()->canManageJadwal()) {
            abort(403, 'Hanya Pengelola Sistem atau Kepala Seksi Pelayanan yang berwenang mengelola kalender hari libur.');
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'unique:hari_libur,tanggal'],
            'keterangan' => ['required', 'string', 'max:120'],
        ], [
            'tanggal.unique' => 'Tanggal ini sudah terdaftar sebagai hari libur.',
            'keterangan.required' => 'Keterangan hari libur wajib diisi.',
        ]);

        $libur = HariLibur::create($validated);

        SimpelAuditService::log('tambah_hari_libur', 'hari_libur', $libur->id, null, $validated);

        return back()->with('success', 'Hari libur resmi berhasil ditambahkan.');
    }

    public function destroyHariLibur(Request $request, HariLibur $hariLibur): RedirectResponse
    {
        if (!$request->user()->canManageJadwal()) {
            abort(403, 'Hanya Pengelola Sistem atau Kepala Seksi Pelayanan yang berwenang menghapus hari libur.');
        }

        $id = $hariLibur->id;
        $data = $hariLibur->toArray();
        $hariLibur->delete();

        SimpelAuditService::log('hapus_hari_libur', 'hari_libur', $id, $data);

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    public function updatePengaturanJam(Request $request): RedirectResponse
    {
        if (!$request->user()->canManageJadwal()) {
            abort(403, 'Hanya Pengelola Sistem atau Kepala Seksi Pelayanan yang berwenang mengubah jam pelayanan loket.');
        }

        $validated = $request->validate([
            'jam_buka_loket' => ['required', 'date_format:H:i'],
            'jam_tutup_loket' => ['required', 'date_format:H:i', 'after:jam_buka_loket'],
            'jam_layanan_keterangan' => ['required', 'string', 'max:255'],
        ]);

        Pengaturan::set('jam_buka_loket', $validated['jam_buka_loket'], 'Jam mulai pelayanan loket');
        Pengaturan::set('jam_tutup_loket', $validated['jam_tutup_loket'], 'Jam penutupan antrean loket');
        Pengaturan::set('jam_layanan_keterangan', $validated['jam_layanan_keterangan'], 'Teks jadwal pelayanan loket');

        SimpelAuditService::log('ubah_pengaturan_jam', 'pengaturan', null, null, $validated);

        return back()->with('success', 'Pengaturan jam pelayanan loket berhasil diperbarui.');
    }
}
