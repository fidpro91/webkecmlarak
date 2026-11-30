<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\HasilSkm;
use App\Models\JadwalPetugas;
use App\Models\Pengaduan;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Services\SimpelAuditService;
use App\Services\SimpelNotificationService;
use App\Services\SimpelPermohonanService;
use App\Services\SimpelSlaService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SimpelController extends Controller
{
    public function index(): View
    {
        $services = $this->getSimpelServices();

        $steps = [
            [
                'no' => '01',
                'judul' => 'Pilih Layanan & Isi Data',
                'deskripsi' => 'Pilih satu dari 7 layanan Simpel, lengkapi data pemohon & isian khusus layanan, lalu setujui pemrosesan data pribadi.',
                'icon' => 'fa-solid fa-hand-pointer',
            ],
            [
                'no' => '02',
                'judul' => 'Unggah Berkas Pra-Verifikasi',
                'deskripsi' => 'Unggah dokumen persyaratan (PDF/JPG/PNG, maks. 2 MB per berkas). Formulir F2-01 & F.1.03 dicetak otomatis dari sistem.',
                'icon' => 'fa-solid fa-cloud-arrow-up',
            ],
            [
                'no' => '03',
                'judul' => 'Verifikasi & Dokumen Asli',
                'deskripsi' => 'Petugas loket memeriksa berkas. Dokumen bertanda wajib asli diperlihatkan saat tatap muka untuk mengaktifkan hitungan waktu SPP.',
                'icon' => 'fa-solid fa-clipboard-check',
            ],
            [
                'no' => '04',
                'judul' => 'Paraf Kasi / TTD / TTE',
                'deskripsi' => 'Berkas diparaf Kepala Seksi Pelayanan Masyarakat, lalu diproses TTD Camat/Sekcam atau diajukan TTE ke Dinas Dukcapil.',
                'icon' => 'fa-solid fa-file-signature',
            ],
            [
                'no' => '05',
                'judul' => 'Selesai & Siap Diambil',
                'deskripsi' => 'Pemohon menerima notifikasi saat dokumen selesai dicetak/disiapkan dan dapat diambil atau dipantau via nomor registrasi.',
                'icon' => 'fa-solid fa-circle-check',
            ],
        ];

        $today = Carbon::today()->format('Y-m-d');
        $petugasHariIni = JadwalPetugas::with(['user', 'pengganti'])
            ->where('tanggal', $today)
            ->first();

        $jamLayanan = Pengaturan::get('jam_layanan_keterangan', 'Senin - Kamis: 08.00 - 15.00 WIB | Jumat: 08.00 - 11.30 & 13.00 - 14.30 WIB');

        $skmList = HasilSkm::where('periode', '2026-TW2')->whereNull('jenis_layanan_id')->orderBy('unsur_kode')->get();
        if ($skmList->isEmpty()) {
            $skmList = HasilSkm::where('periode', '2026-TW1')->whereNull('jenis_layanan_id')->orderBy('unsur_kode')->get();
        }

        $ikmRataRata = $skmList->count() > 0 ? round($skmList->avg('nilai'), 2) : 87.5;

        return view('frontend.simpel.index', compact(
            'services',
            'steps',
            'petugasHariIni',
            'jamLayanan',
            'skmList',
            'ikmRataRata'
        ));
    }

    public function track(Request $request): JsonResponse
    {
        // Dukungan pelacakan langsung via kode_lacak (12 karakter unik) sesuai Bagian 3.3 rancangan
        if ($request->filled('kode_lacak') && !$request->filled('nomor_registrasi')) {
            $validatedToken = $request->validate([
                'kode_lacak' => ['required', 'string', 'max:20'],
            ]);

            $permohonanByToken = Permohonan::where('kode_lacak', strtoupper(trim($validatedToken['kode_lacak'])))
                ->with([
                    'jenisLayanan',
                    'pemohon',
                    'riwayatStatus' => fn ($q) => $q->where('tampil_ke_pemohon', true),
                    'dokumen.persyaratan',
                ])
                ->first();

            if (!$permohonanByToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode lacak tidak ditemukan. Pastikan kode lacak sesuai bukti pengajuan.',
                ], 404);
            }

            return $this->trackingJsonResponse($permohonanByToken);
        }

        $validated = $request->validate([
            'nomor_registrasi' => ['required', 'string', 'max:30'],
            'last4_hp' => ['required', 'digits:4'],
        ], [
            'nomor_registrasi.required' => 'Nomor registrasi wajib diisi.',
            'last4_hp.required' => '4 digit akhir nomor HP wajib diisi.',
            'last4_hp.digits' => '4 digit akhir nomor HP harus berupa 4 angka.',
        ]);

        $permohonan = Permohonan::where('nomor_registrasi', trim($validated['nomor_registrasi']))
            ->with([
                'jenisLayanan',
                'pemohon',
                'riwayatStatus' => fn ($q) => $q->where('tampil_ke_pemohon', true),
                'dokumen.persyaratan',
            ])
            ->first();

        if (!$permohonan || !$permohonan->pemohon) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor registrasi tidak ditemukan atau 4 digit akhir HP tidak cocok.',
            ], 404);
        }

        $digitsOnly = preg_replace('/[^0-9]/', '', (string) $permohonan->pemohon->no_hp);
        if (substr($digitsOnly, -4) !== $validated['last4_hp']) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor registrasi tidak ditemukan atau 4 digit akhir HP tidak cocok.',
            ], 404);
        }

        return $this->trackingJsonResponse($permohonan);
    }

    private function trackingJsonResponse(Permohonan $permohonan): JsonResponse
    {

        $latestDocs = $permohonan->dokumen
            ->groupBy('persyaratan_id')
            ->map(fn ($group) => $group->sortByDesc('versi')->first());

        $dokumenPerbaikan = $latestDocs
            ->filter(fn ($doc) => $doc->status_verifikasi === 'tidak_sesuai')
            ->map(fn ($doc) => [
                'kode' => $doc->persyaratan->kode,
                'nama' => $doc->persyaratan->nama,
                'versi' => $doc->versi,
                'catatan' => $doc->catatan_verifikasi,
            ])
            ->values();

        $layananKode = $permohonan->jenisLayanan->kode;
        $printUrl = match ($layananKode) {
            'KLH' => route('simpel.kelahiran.f201', $permohonan->kode_lacak),
            'PND' => route('simpel.pindah.f103', $permohonan->kode_lacak),
            default => null,
        };
        $printLabel = match ($layananKode) {
            'KLH' => 'Cetak F2-01',
            'PND' => 'Cetak F.1.03',
            default => null,
        };

        return response()->json([
            'success' => true,
            'data' => [
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'kode_lacak' => $permohonan->kode_lacak,
                'layanan_kode' => $layananKode,
                'layanan_nama' => $permohonan->jenisLayanan->nama,
                'status' => $permohonan->status,
                'status_label' => $permohonan->status_label,
                'diajukan_at' => $permohonan->diajukan_at?->format('d/m/Y H:i'),
                'lengkap_at' => $permohonan->lengkap_at?->format('d/m/Y H:i'),
                'target_selesai_at' => $permohonan->target_selesai_at?->format('d/m/Y H:i'),
                'selesai_at' => $permohonan->selesai_at?->format('d/m/Y H:i'),
                'diambil_at' => $permohonan->diambil_at?->format('d/m/Y H:i'),
                'nomor_dokumen_hasil' => $permohonan->nomor_dokumen_hasil,
                'alasan_penolakan' => $permohonan->alasan_penolakan,
                'print_url' => $printUrl,
                'print_label' => $printLabel,
                'resubmit_url' => route('simpel.track.resubmit', $permohonan->kode_lacak),
                'dokumen_perbaikan' => $dokumenPerbaikan,
                'timeline' => $permohonan->riwayatStatus->map(fn ($r) => [
                    'status' => Permohonan::STATUS_LABELS[$r->status_ke] ?? ucfirst($r->status_ke),
                    'catatan' => $r->catatan,
                    'waktu' => $r->created_at?->format('d/m/Y H:i'),
                ])->values(),
            ],
        ]);
    }

    public function resubmitDocuments(Request $request, string $kodeLacak, SimpelPermohonanService $service): JsonResponse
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

        $validator = Validator::make($request->all(), $rules, [
            'dokumen.*.required' => 'Semua berkas perbaikan yang diminta wajib diunggah.',
            'dokumen.*.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
            'dokumen.*.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Berkas perbaikan belum lengkap atau tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $service->resubmitRejectedDocuments($permohonan, $request, $rejectedDocs);

        return response()->json([
            'success' => true,
            'message' => 'Berkas perbaikan berhasil dikirim ulang dan siap diperiksa kembali oleh petugas.',
        ]);
    }

    /**
     * Daftar 7 layanan resmi SILAYAN MLARAK / Simpel berdasarkan SPP Kecamatan Mlarak Tahun 2026.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getSimpelServices(): array
    {
        return [
            [
                'kode' => 'KLH',
                'form_url' => route('simpel.kelahiran.create'),
                'nama' => 'Pencatatan Kelahiran',
                'deskripsi_singkat' => 'Akta kelahiran anak baru lahir',
                'subnama' => 'NIK & Akta Kelahiran (0–1 Tahun)',
                'kategori_code' => 'a',
                'tag_label' => 'Adminduk',
                'gradient_colors' => ['#0f9d6b', '#10b981'],
                'icon_svg' => '<path d="M12 3a3 3 0 100 6 3 3 0 000-6zM5 11l7 2 7-2M9 21l3-6 3 6"/>',
                'kategori' => 'adminduk',
                'kategori_label' => 'Adminduk • Dukcapil',
                'standar_waktu' => '24 Jam',
                'waktu_ringkas' => '24 Jam',
                'pengesahan' => 'Paraf Kasi; TTE via Dukcapil',
                'keluaran' => 'NIK, Kartu Keluarga, Register dan Kutipan Akta Kelahiran, Arsip Digital',
                'rujukan_spp' => 'Penerbitan Biodata Penduduk (NIK) 0–1 Tahun & Pencetakan Akta Kelahiran 0–1 Tahun',
                'deskripsi' => 'Layanan terpadu penerbitan NIK baru dan pencetakan Akta Kelahiran bayi usia 0 sampai 1 tahun dalam satu pengajuan.',
                'icon' => 'fa-solid fa-baby',
                'theme' => 'emerald',
                'data_disiapkan' => [
                    'Identitas bayi (nama, jenis kelamin, tempat/tanggal/jam lahir, anak ke-, berat & panjang lahir, tempat & penolong kelahiran)',
                    'Nomor KK orang tua, nama & NIK ibu, nama & NIK ayah (wajib bila perkawinan tercatat)',
                    'Status perkawinan orang tua, nomor akta/buku nikah, serta nomor & tanggal surat kelahiran bidan/RS',
                    'Nama dan NIK 2 (dua) orang saksi yang berbeda',
                ],
                'dokumen' => [
                    ['kode' => 'KLH-01', 'nama' => 'Kartu Keluarga (asli)', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dokumen asli diperlihatkan di loket'],
                    ['kode' => 'KLH-02', 'nama' => 'Formulir F2-01 Kelahiran', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dapat dicetak otomatis dari sistem setelah data diisi'],
                    ['kode' => 'KLH-03', 'nama' => 'Surat bukti kelahiran dari desa', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'KLH-04', 'nama' => 'Surat kelahiran dari bidan / rumah sakit', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'KLH-05', 'nama' => 'Fotokopi surat nikah (dilegalisir)', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'KLH-06', 'nama' => 'Fotokopi KTP orang tua bayi', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'KLH-07', 'nama' => 'Fotokopi KTP 2 (dua) orang saksi', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                ],
                'catatan_khusus' => [
                    'Sistem membuat Formulir F2-01 siap cetak dari data yang diisi agar pemohon tidak mengisi ulang formulir kertas.',
                    'Bayi yang melewati batas usia SPP (12 bulan) tidak ditolak otomatis; berkas ditandai untuk keputusan petugas.',
                ],
            ],
            [
                'kode' => 'KK',
                'form_url' => route('simpel.kk.create'),
                'nama' => 'Pencetakan Kartu Keluarga',
                'deskripsi_singkat' => 'KK baru, pecah KK, ubah data',
                'subnama' => 'Perubahan Data, Tambah/Kurang & Pecah KK',
                'kategori_code' => 'a',
                'tag_label' => 'Adminduk',
                'gradient_colors' => ['#2563eb', '#38bdf8'],
                'icon_svg' => '<path d="M3 11l9-7 9 7M5 10v10h14V10M9 20v-5h6v5"/>',
                'kategori' => 'adminduk',
                'kategori_label' => 'Adminduk • Dukcapil',
                'standar_waktu' => '24 Jam',
                'waktu_ringkas' => '24 Jam',
                'pengesahan' => 'Paraf Kasi; TTE via Dukcapil',
                'keluaran' => 'Kartu Keluarga dan Arsip Digital Dokumen',
                'rujukan_spp' => 'Pencetakan Kartu Keluarga',
                'deskripsi' => 'Pengajuan pencetakan ulang KK untuk perubahan data, tambah/kurang anggota, pecah KK, atau KK hilang/rusak.',
                'icon' => 'fa-solid fa-people-roof',
                'theme' => 'sky',
                'data_disiapkan' => [
                    'Nomor KK yang ada dan nama kepala keluarga',
                    'Jenis perubahan (perubahan data, tambah anggota, kurang anggota, pecah KK, atau KK hilang/rusak) & alasan singkat',
                    'Checklist elemen berubah (perkawinan/perceraian/kematian, pendidikan, pekerjaan, pindah antar kecamatan)',
                    'Daftar anggota keluarga yang berubah (NIK, nama, hubungan keluarga, nilai lama & nilai baru)',
                ],
                'dokumen' => [
                    ['kode' => 'KK-01', 'nama' => 'Kartu Keluarga (asli)', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dokumen asli diperlihatkan di loket'],
                    ['kode' => 'KK-02', 'nama' => 'Buku nikah / akta perkawinan / akta cerai / akta kematian (asli atau legalisir)', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Wajib bila ada perubahan perkawinan, perceraian, atau kematian; asli diperlihatkan di loket'],
                    ['kode' => 'KK-03', 'nama' => 'SPTJM kebenaran data perkawinan / perceraian', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Wajib bila ada perubahan data perkawinan atau perceraian'],
                    ['kode' => 'KK-04', 'nama' => 'Kutipan akta kelahiran dan/atau bukti pendidikan terakhir (asli atau legalisir)', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Wajib bila ada perubahan kelahiran atau pendidikan; asli diperlihatkan di loket'],
                    ['kode' => 'KK-05', 'nama' => 'Fotokopi SK (PNS, Polri, TNI, BUMN, pensiunan) atau SIUP wiraswasta', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Wajib bila ada perubahan data pekerjaan'],
                    ['kode' => 'KK-06', 'nama' => 'Surat keterangan pindah / pindah datang', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Wajib bila penduduk pindah antar kecamatan; asli diperlihatkan di loket'],
                ],
                'catatan_khusus' => [
                    'Daftar dokumen wajib menyesuaikan secara dinamis dengan jenis perubahan data yang dicentang pemohon.',
                    'Dokumen asli (KK, akta) dibawa saat verifikasi tatap muka di loket.',
                ],
            ],
            [
                'kode' => 'PND',
                'form_url' => route('simpel.pindah.create'),
                'nama' => 'Pindah Antar Kecamatan',
                'deskripsi_singkat' => 'Surat pindah dan datang',
                'subnama' => 'Dalam Wilayah Kabupaten Ponorogo',
                'kategori_code' => 'a',
                'tag_label' => 'Adminduk',
                'gradient_colors' => ['#0e9aa7', '#14b8a6'],
                'icon_svg' => '<circle cx="6" cy="18" r="2"/><circle cx="18" cy="6" r="2"/><path d="M8 18h6a3 3 0 000-6h-4a3 3 0 010-6h6"/>',
                'kategori' => 'adminduk',
                'kategori_label' => 'Adminduk • Dukcapil',
                'standar_waktu' => '24 Jam',
                'waktu_ringkas' => '24 Jam',
                'pengesahan' => 'Paraf Kasi; TTE via Dukcapil',
                'keluaran' => 'Surat Pindah, Kartu Keluarga, Arsip Digital Dokumen',
                'rujukan_spp' => 'Memproses Pindah Antar Kecamatan dalam Kabupaten',
                'deskripsi' => 'Pelayanan perpindahan domisili penduduk dari Kecamatan Mlarak ke kecamatan lain dalam Kabupaten Ponorogo.',
                'icon' => 'fa-solid fa-route',
                'theme' => 'teal',
                'data_disiapkan' => [
                    'Nomor KK, nama kepala keluarga, serta desa, alamat, dan RT/RW asal (15 desa Kecamatan Mlarak)',
                    'Kecamatan tujuan, desa tujuan, alamat, dan RT/RW tujuan di Kabupaten Ponorogo',
                    'Alasan pindah, jenis kepindahan (Formulir F.1.03), status KK yang tidak pindah, dan rencana tanggal pindah',
                    'Daftar anggota keluarga yang ikut pindah (NIK, nama, hubungan keluarga)',
                ],
                'dokumen' => [
                    ['kode' => 'PND-01', 'nama' => 'Kartu Keluarga', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dokumen asli diperlihatkan di loket'],
                    ['kode' => 'PND-02', 'nama' => 'Fotokopi KTP', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'PND-03', 'nama' => 'Formulir Pendaftaran Perpindahan Penduduk (F.1.03)', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dapat dicetak otomatis dari sistem setelah data diisi'],
                    ['kode' => 'PND-04', 'nama' => 'Fotokopi buku nikah / akta perkawinan / akta perceraian', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Wajib bila terjadi perubahan status perkawinan'],
                ],
                'catatan_khusus' => [
                    'Sistem membuat Formulir F.1.03 siap cetak dari data yang dientri pemohon.',
                    'Kepindahan ke luar Kabupaten Ponorogo tidak masuk layanan ini dan diarahkan langsung ke Dinas Dukcapil.',
                ],
            ],
            [
                'kode' => 'KMT',
                'form_url' => route('simpel.kematian.create'),
                'nama' => 'Pencatatan Kematian',
                'deskripsi_singkat' => 'Akta kematian, perbarui data KK',
                'subnama' => 'Penerbitan Register & Kutipan Akta Kematian',
                'kategori_code' => 'a',
                'tag_label' => 'Adminduk',
                'gradient_colors' => ['#1f2937', '#475569'],
                'icon_svg' => '<path d="M8 3l4 6 4-6M8 3l8 18M16 3L8 21"/>',
                'kategori' => 'adminduk',
                'kategori_label' => 'Adminduk • Dukcapil',
                'standar_waktu' => '24 Jam',
                'waktu_ringkas' => '24 Jam',
                'pengesahan' => 'Paraf Kasi; TTE via Dukcapil',
                'keluaran' => 'Register dan Kutipan Akta Kematian, Arsip Digital',
                'rujukan_spp' => 'Pencetakan Akta Kematian',
                'deskripsi' => 'Pelaporan peristiwa kematian warga dan penerbitan Register serta Kutipan Akta Kematian.',
                'icon' => 'fa-solid fa-ribbon',
                'theme' => 'slate',
                'data_disiapkan' => [
                    'Nama, NIK, nomor KK, jenis kelamin, serta tempat/tanggal lahir almarhum/almarhumah',
                    'Tanggal & jam meninggal, tempat meninggal & alamatnya, serta penerbit, nomor & tanggal surat kematian',
                    'Nama, NIK, dan hubungan pelapor dengan yang meninggal',
                    'Nama dan NIK 2 (dua) orang saksi',
                ],
                'dokumen' => [
                    ['kode' => 'KMT-01', 'nama' => 'Surat keterangan kematian dari dokter / RS / paramedis / kepala desa', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Usulan penyesuaian SPP'],
                    ['kode' => 'KMT-02', 'nama' => 'Kartu Keluarga (asli)', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dokumen asli diperlihatkan di loket'],
                    ['kode' => 'KMT-03', 'nama' => 'Fotokopi KTP yang meninggal', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Bila KTP masih ada (usulan)'],
                    ['kode' => 'KMT-04', 'nama' => 'Fotokopi KTP pelapor', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Usulan penyesuaian SPP'],
                    ['kode' => 'KMT-05', 'nama' => 'Fotokopi KTP 2 (dua) orang saksi', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                ],
                'catatan_khusus' => [
                    'Menerapkan prinsip minimisasi data: sebab kematian tidak dikumpulkan karena termasuk data kesehatan.',
                    'Standar waktu 24 jam dihitung sejak berkas lengkap dan benar diterima petugas.',
                ],
            ],
            [
                'kode' => 'DSN',
                'form_url' => route('simpel.dispensasi.create'),
                'nama' => 'Rekomendasi Dispensasi Nikah',
                'deskripsi_singkat' => 'Calon pengantin di bawah usia nikah',
                'subnama' => 'Permohonan Rekomendasi KUA / Camat',
                'kategori_code' => 'r',
                'tag_label' => 'Rekomendasi',
                'gradient_colors' => ['#9f1239', '#e11d48'],
                'icon_svg' => '<path d="M12 21s-7-4.400-7-10a4 4 0 017-2.600A4 4 0 0119 11c0 5.600-7 10-7 10z"/>',
                'kategori' => 'kecamatan',
                'kategori_label' => 'Rekomendasi & Legalisasi',
                'standar_waktu' => '20 Menit',
                'waktu_ringkas' => '20 Mnt',
                'pengesahan' => 'TTD Camat / Sekcam',
                'keluaran' => 'Rekomendasi Dispensasi Nikah',
                'rujukan_spp' => 'Dispensasi Nikah',
                'deskripsi' => 'Penerbitan surat rekomendasi dispensasi nikah bagi calon pengantin yang belum memenuhi batas usia perkawinan.',
                'icon' => 'fa-solid fa-ring',
                'theme' => 'rose',
                'data_disiapkan' => [
                    'Alasan permohonan dispensasi, KUA tujuan, rencana tanggal nikah, serta nomor & tanggal rekomendasi KUA',
                    'Biodata lengkap Calon Perempuan (nama, NIK, TTL, alamat, nama ayah/wali, nama ibu, nomor KK, status perkawinan)',
                    'Biodata lengkap Calon Laki-laki (nama, NIK, TTL, alamat, nama ayah/wali, nama ibu, nomor KK, status perkawinan)',
                ],
                'dokumen' => [
                    ['kode' => 'DSN-01', 'nama' => 'Surat pemberitahuan kehendak nikah', 'kelompok' => 'Calon Perempuan', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-02', 'nama' => 'Surat N.1, N.2, N.3, N.4', 'kelompok' => 'Calon Perempuan', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-03', 'nama' => 'Surat keterangan sehat dari dokter', 'kelompok' => 'Calon Perempuan', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-04', 'nama' => 'Akta kelahiran atau ijazah (dilegalisir)', 'kelompok' => 'Calon Perempuan', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-05', 'nama' => 'Fotokopi KK (dilegalisir)', 'kelompok' => 'Calon Perempuan', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-06', 'nama' => 'Surat pemberitahuan kehendak nikah', 'kelompok' => 'Calon Laki-laki', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-07', 'nama' => 'Surat N.1, N.2, N.3, N.4', 'kelompok' => 'Calon Laki-laki', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-08', 'nama' => 'Surat keterangan sehat dari dokter', 'kelompok' => 'Calon Laki-laki', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-09', 'nama' => 'Akta kelahiran (dilegalisir)', 'kelompok' => 'Calon Laki-laki', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-10', 'nama' => 'Fotokopi KK (dilegalisir)', 'kelompok' => 'Calon Laki-laki', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'DSN-11', 'nama' => 'Surat bepergian', 'kelompok' => 'Calon Laki-laki', 'wajib' => true, 'catatan' => 'Khusus calon laki-laki sesuai SPP'],
                    ['kode' => 'DSN-12', 'nama' => 'Rekomendasi KUA', 'kelompok' => 'Dokumen Umum', 'wajib' => true, 'catatan' => null],
                ],
                'catatan_khusus' => [
                    'Usia kedua calon dihitung otomatis dari tanggal lahir (batas usia perkawinan 19 tahun sesuai UU 16/2019).',
                    'Data calon di bawah umur dilindungi dengan pembatasan akses petugas berwenang dan pencatatan log audit.',
                ],
            ],
            [
                'kode' => 'SKTM',
                'form_url' => route('simpel.sktm.create'),
                'nama' => 'Rekomendasi SKTM',
                'deskripsi_singkat' => 'Surat Keterangan Tidak Mampu',
                'subnama' => 'Surat Keterangan Tidak Mampu (Miskin/Mampu)',
                'kategori_code' => 'r',
                'tag_label' => 'Rekomendasi',
                'gradient_colors' => ['#f59e0b', '#ea580c'],
                'icon_svg' => '<path d="M3 15h4l3 2h5a2 2 0 000-4h-3M7 15v5H3M16 9.500a2.500 2.500 0 00-4.500-1.500A2.500 2.500 0 007 9.500C7 12 12 14.500 12 14.500s4-2.500 4-5z"/>',
                'kategori' => 'kecamatan',
                'kategori_label' => 'Rekomendasi & Legalisasi',
                'standar_waktu' => '10 Menit',
                'waktu_ringkas' => '10 Mnt',
                'pengesahan' => 'TTD Camat / Sekcam',
                'keluaran' => 'Rekomendasi Surat Keterangan Tidak Mampu',
                'rujukan_spp' => 'Legalisasi Surat Keterangan Tidak Mampu (SKTM)',
                'deskripsi' => 'Rekomendasi SKTM untuk keperluan pendidikan, kesehatan, bantuan sosial, bantuan hukum, dan administrasi lainnya.',
                'icon' => 'fa-solid fa-hand-holding-heart',
                'theme' => 'amber',
                'data_disiapkan' => [
                    'Desa penerbit, nomor, dan tanggal surat pengantar desa (wajib)',
                    'Nama, NIK, alamat pihak yang dimohonkan, serta hubungannya dengan pemohon',
                    'Tujuan penggunaan (pendidikan, kesehatan, bansos, bantuan hukum, lainnya), instansi tujuan & keterangan keperluan',
                ],
                'dokumen' => [
                    ['kode' => 'SKTM-01', 'nama' => 'Surat pengantar / keterangan dari desa', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'SKTM-02', 'nama' => 'Fotokopi Kartu Keluarga (KK)', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'SKTM-03', 'nama' => 'Fotokopi KTP', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'SKTM-04', 'nama' => 'Data pendukung lain', 'kelompok' => 'Umum', 'wajib' => false, 'catatan' => 'Bersyarat bila diminta petugas'],
                ],
                'catatan_khusus' => [
                    'Data penghasilan, pekerjaan, dan aset tidak dikumpulkan karena penilaian mengandalkan surat pengantar desa.',
                    'Ditandatangani Camat atau Sekretaris Kecamatan dengan standar waktu 10 menit sejak berkas lengkap.',
                ],
            ],
            [
                'kode' => 'LGS',
                'form_url' => route('simpel.legalisasi.create'),
                'nama' => 'Legalisasi Model C PNS',
                'deskripsi_singkat' => 'Pengesahan dokumen Model C',
                'subnama' => 'Daftar Susunan Keluarga (Model C) PNS',
                'kategori_code' => 'r',
                'tag_label' => 'Rekomendasi',
                'gradient_colors' => ['#6d4aff', '#8b5cf6'],
                'icon_svg' => '<path d="M9 14V9a3 3 0 116 0v5l3 3v2H6v-2zM5 22h14"/>',
                'kategori' => 'kecamatan',
                'kategori_label' => 'Rekomendasi & Legalisasi',
                'standar_waktu' => '15 Menit',
                'waktu_ringkas' => '15 Mnt',
                'pengesahan' => 'Paraf Kasi; TTD Camat / Sekcam',
                'keluaran' => 'Daftar Susunan Keluarga Model C PNS yang telah dilegalisasi',
                'rujukan_spp' => 'Legalisasi Surat Keterangan Daftar Keluarga (Model C) PNS',
                'deskripsi' => 'Legalisasi Daftar Susunan Keluarga (Model C) PNS untuk keperluan pengajuan pensiun, tunjangan keluarga, atau kepegawaian.',
                'icon' => 'fa-solid fa-stamp',
                'theme' => 'indigo',
                'data_disiapkan' => [
                    'Desa penerbit, nomor, dan tanggal surat pengantar desa (wajib)',
                    'Nama PNS, NIP, instansi tempat bekerja, dan Nomor Kartu Keluarga',
                    'Tujuan legalisasi (pengajuan pensiun, tunjangan keluarga, administrasi kepegawaian, lainnya) & jumlah lembar',
                ],
                'dokumen' => [
                    ['kode' => 'LGS-01', 'nama' => 'Surat pengantar dari desa', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                    ['kode' => 'LGS-02', 'nama' => 'KTP asli dan fotokopi yang masih berlaku', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => 'Dokumen asli diperlihatkan di loket'],
                    ['kode' => 'LGS-03', 'nama' => 'Fotokopi Kartu Keluarga (KK) yang masih berlaku', 'kelompok' => 'Umum', 'wajib' => true, 'catatan' => null],
                ],
                'catatan_khusus' => [
                    'KTP asli wajib diperlihatkan saat tatap muka di loket; unggahan berfungsi sebagai pra-verifikasi.',
                    'Alur pengesahan: diparaf Kepala Seksi Pelayanan Masyarakat, lalu ditandatangani Camat/Sekcam.',
                ],
            ],
        ];
    }

    public function kirimPengaduan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'anonim' => ['nullable', 'boolean'],
            'nama_pengadu' => ['required_if:anonim,0,false', 'nullable', 'string', 'max:120'],
            'no_hp' => ['required_if:anonim,0,false', 'nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'kategori' => ['required', 'in:persyaratan,prosedur,waktu_pelayanan,biaya_tarif,produk_layanan,kompetensi_pelaksana,perilaku_pelaksana,sarana_prasarana,penanganan_pengaduan'],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
            'nomor_registrasi' => ['nullable', 'string', 'max:30'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'nama_pengadu.required_if' => 'Nama pengadu wajib diisi apabila tidak memilih opsi anonim.',
            'no_hp.required_if' => 'Nomor kontak WhatsApp/HP wajib diisi agar petugas dapat memberikan tanggapan.',
            'kategori.required' => 'Kategori pengaduan wajib dipilih.',
            'isi.min' => 'Isi pengaduan / masukan minimal 10 karakter.',
        ]);

        $isAnonim = $request->boolean('anonim');
        $permohonanId = null;

        if (!empty($validated['nomor_registrasi'])) {
            $permohonan = Permohonan::where('nomor_registrasi', trim($validated['nomor_registrasi']))->first();
            if ($permohonan) {
                $permohonanId = $permohonan->id;
            }
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('pengaduan_lampiran');
        }

        $nomorPengaduan = Pengaduan::generateNomorPengaduan();

        $targetHari = (int) (Pengaturan::get('target_respon_pengaduan_hari', '3') ?: 3);

        $pengaduan = Pengaduan::create([
            'nomor_pengaduan' => $nomorPengaduan,
            'permohonan_id' => $permohonanId,
            'nama_pengadu' => $isAnonim ? 'Anonim' : ($validated['nama_pengadu'] ?? null),
            'no_hp' => $isAnonim ? null : ($validated['no_hp'] ?? null),
            'email' => $isAnonim ? null : ($validated['email'] ?? null),
            'anonim' => $isAnonim,
            'kanal' => 'web',
            'kategori' => $validated['kategori'],
            'isi' => $validated['isi'],
            'lampiran_path' => $lampiranPath,
            'status' => 'baru',
            'target_tanggapan_at' => SimpelSlaService::addWorkingDays(now(), $targetHari),
        ]);

        SimpelNotificationService::notifyPengaduan($pengaduan, 'terbit');

        SimpelAuditService::log('kirim_pengaduan', 'pengaduan', $pengaduan->id, null, [
            'nomor_pengaduan' => $pengaduan->nomor_pengaduan,
            'kategori' => $pengaduan->kategori,
            'anonim' => $isAnonim,
        ]);

        return response()->json([
            'success' => true,
            'nomor_pengaduan' => $pengaduan->nomor_pengaduan,
            'message' => 'Tiket pengaduan Anda berhasil didaftarkan.',
            'data' => [
                'nomor_pengaduan' => $pengaduan->nomor_pengaduan,
                'target_tanggapan_at' => $pengaduan->target_tanggapan_at->translatedFormat('d F Y'),
            ],
        ]);
    }

    public function lacakPengaduan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nomor_pengaduan' => ['required', 'string', 'max:30'],
        ], [
            'nomor_pengaduan.required' => 'Nomor tiket pengaduan wajib diisi.',
        ]);

        $pengaduan = Pengaduan::with('petugas')
            ->where('nomor_pengaduan', trim($validated['nomor_pengaduan']))
            ->first();

        if (!$pengaduan) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor tiket pengaduan tidak ditemukan. Pastikan format tiket benar (contoh: PGD-202611-0001).',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'nomor_pengaduan' => $pengaduan->nomor_pengaduan,
                'kategori' => $pengaduan->kategori_label,
                'status' => $pengaduan->status,
                'status_label' => $pengaduan->status_label,
                'created_at' => $pengaduan->created_at->translatedFormat('d F Y, H:i') . ' WIB',
                'target_tanggapan_at' => $pengaduan->target_tanggapan_at ? $pengaduan->target_tanggapan_at->translatedFormat('d F Y') : '-',
                'tanggapan' => $pengaduan->tanggapan,
                'ditanggapi_at' => $pengaduan->ditanggapi_at ? $pengaduan->ditanggapi_at->translatedFormat('d F Y, H:i') . ' WIB' : null,
                'petugas' => $pengaduan->petugas?->name,
                'isi' => $pengaduan->isi,
            ],
        ]);
    }
}

