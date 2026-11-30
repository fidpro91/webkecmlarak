<?php

namespace Database\Seeders;

use App\Models\HariLibur;
use App\Models\HasilSkm;
use App\Models\JadwalPetugas;
use App\Models\Pengaturan;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Models\WaNotificationTemplate;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SimpelOperationalSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan Sistem Operasional (Sesuai Tabel 21 doc/rancangan-simple.docx)
        $settings = [
            'batas_usia_bayi_bulan' => ['nilai' => '12', 'keterangan' => 'Batas usia bayi layanan kelahiran reguler 0-1 tahun (bulan)'],
            'maks_usia_bayi_bulan' => ['nilai' => '12', 'keterangan' => 'Alias batas usia bayi layanan kelahiran normal'],
            'batas_usia_nikah_tahun' => ['nilai' => '19', 'keterangan' => 'Batas minimal usia perkawinan menurut UU Perkawinan (tahun)'],
            'format_nomor_registrasi' => ['nilai' => 'SLY-{KODE}-{YYYYMM}-{NNNN}', 'keterangan' => 'Pola penomoran registrasi berkas layanan Simpel'],
            'maks_ukuran_berkas_kb' => ['nilai' => '2048', 'keterangan' => 'Ukuran maksimal berkas unggahan pemohon dalam KB (2 MB)'],
            'target_respon_pengaduan_hari' => ['nilai' => '3', 'keterangan' => 'Batas waktu tanggapan tiket pengaduan dalam hari kerja'],
            'mode_hitung_sla' => ['nilai' => 'jam_kalender', 'keterangan' => 'Mode perhitungan target selesai SLA (jam_kalender / jam_kerja)'],
            'jam_buka_loket' => ['nilai' => '08:00', 'keterangan' => 'Jam mulai pelayanan loket'],
            'jam_tutup_loket' => ['nilai' => '15:00', 'keterangan' => 'Jam penutupan antrean loket'],
            'jam_layanan_keterangan' => ['nilai' => 'Senin - Kamis: 08.00 - 15.00 WIB | Jumat: 08.00 - 11.30 & 13.00 - 14.30 WIB', 'keterangan' => 'Teks keterangan jadwal pelayanan'],
            'sla_adminduk_jam' => ['nilai' => '24', 'keterangan' => 'SLA layanan adminduk dalam jam'],
            'sla_non_adminduk_hari' => ['nilai' => '3', 'keterangan' => 'SLA layanan non-adminduk dalam hari kerja'],
            'nomor_wa_pengaduan' => ['nilai' => '081234567890', 'keterangan' => 'Nomor WhatsApp resmi layanan pengaduan'],
            'email_pengaduan' => ['nilai' => 'kecamatanmlarak@ponorogo.go.id', 'keterangan' => 'Email resmi unit pelayanan pengaduan'],
            'nama_loket' => ['nilai' => 'Loket PATEN Kecamatan Mlarak', 'keterangan' => 'Nama loket fisik pelayanan'],
            'masa_simpan_arsip_tahun' => ['nilai' => '5', 'keterangan' => 'Kebijakan masa simpan berkas digital sesuai UU PDP (tahun)'],
            'wara_base_url' => ['nilai' => 'https://rakaca.ponorogo.go.id', 'keterangan' => 'Base URL REST API WARA Ponorogo (/api/v1/wara/send)'],
        ];

        foreach ($settings as $kunci => $data) {
            Pengaturan::updateOrCreate(
                ['kunci' => $kunci],
                ['nilai' => $data['nilai'], 'keterangan' => $data['keterangan']]
            );
        }

        // 1b. Master Template Notifikasi WhatsApp WARA (diterima, tidak_lengkap, ditolak)
        foreach (WaNotificationTemplate::DEFAULT_TEMPLATES as $kodeTpl => $tplData) {
            WaNotificationTemplate::updateOrCreate(
                ['kode' => $kodeTpl],
                [
                    'nama' => $tplData['nama'],
                    'isi_template' => $tplData['isi_template'],
                    'ada_alasan' => $tplData['ada_alasan'],
                    'aktif' => true,
                ]
            );
        }

        // 2. Hari Libur Nasional & Daerah 2026
        $holidays = [
            ['tanggal' => '2026-01-01', 'keterangan' => 'Tahun Baru 2026 Masehi'],
            ['tanggal' => '2026-01-16', 'keterangan' => 'Isra Mi\'raj Nabi Muhammad SAW'],
            ['tanggal' => '2026-02-17', 'keterangan' => 'Tahun Baru Imlek 2577 Kongzili'],
            ['tanggal' => '2026-03-20', 'keterangan' => 'Hari Suci Nyepi Tahun Baru Saka 1948'],
            ['tanggal' => '2026-03-31', 'keterangan' => 'Hari Raya Idul Fitri 1447 H'],
            ['tanggal' => '2026-04-01', 'keterangan' => 'Cuti Bersama Hari Raya Idul Fitri 1447 H'],
            ['tanggal' => '2026-04-03', 'keterangan' => 'Wafat Isa Al Masih'],
            ['tanggal' => '2026-05-01', 'keterangan' => 'Hari Buruh Internasional'],
            ['tanggal' => '2026-05-14', 'keterangan' => 'Kenaikan Isa Al Masih'],
            ['tanggal' => '2026-05-31', 'keterangan' => 'Hari Raya Waisak 2570 BE'],
            ['tanggal' => '2026-06-01', 'keterangan' => 'Hari Lahir Pancasila'],
            ['tanggal' => '2026-06-07', 'keterangan' => 'Hari Raya Idul Adha 1447 H'],
            ['tanggal' => '2026-06-27', 'keterangan' => 'Tahun Baru Islam 1448 H'],
            ['tanggal' => '2026-08-17', 'keterangan' => 'Hari Kemerdekaan Republik Indonesia ke-81'],
            ['tanggal' => '2026-09-04', 'keterangan' => 'Maulid Nabi Muhammad SAW'],
            ['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal'],
        ];

        foreach ($holidays as $h) {
            HariLibur::updateOrCreate(['tanggal' => $h['tanggal']], ['keterangan' => $h['keterangan']]);
        }

        // 3. Jadwal Petugas Loket Hari Ini & Esok
        $petugas = User::where('role', 'petugas_loket')->first()
            ?? User::where('role', 'admin')->first();

        $kasi = User::where('role', 'kasi_pelayanan')->first()
            ?? User::where('role', 'super_admin')->first();

        if ($petugas) {
            $today = Carbon::today()->format('Y-m-d');
            $tomorrow = Carbon::tomorrow()->format('Y-m-d');

            JadwalPetugas::updateOrCreate(
                [
                    'user_id' => $petugas->id,
                    'tanggal' => $today,
                    'jam_mulai' => '08:00:00',
                ],
                [
                    'jam_selesai' => '15:00:00',
                    'peran_loket' => 'utama',
                    'status' => 'bertugas',
                    'catatan' => 'Pelayanan Loket Simpel Reguler',
                    'dibuat_oleh' => $kasi?->id,
                ]
            );

            JadwalPetugas::updateOrCreate(
                [
                    'user_id' => $petugas->id,
                    'tanggal' => $tomorrow,
                    'jam_mulai' => '08:00:00',
                ],
                [
                    'jam_selesai' => '15:00:00',
                    'peran_loket' => 'utama',
                    'status' => 'bertugas',
                    'catatan' => 'Pelayanan Loket Simpel Reguler',
                    'dibuat_oleh' => $kasi?->id,
                ]
            );
        }

        // 4. Hasil Survei Kepuasan Masyarakat (SKM) - 9 Unsur Standar MenPAN-RB No 14/2017
        $unsurSkm = [
            ['kode' => 'U1', 'nama' => 'Kesesuaian Persyaratan Pelayanan', 'nilai' => 86.50],
            ['kode' => 'U2', 'nama' => 'Kemudahan Alur & Prosedur', 'nilai' => 85.20],
            ['kode' => 'U3', 'nama' => 'Kecepatan Waktu Penyelesaian', 'nilai' => 87.80],
            ['kode' => 'U4', 'nama' => 'Kewajaran Biaya dan Tarif Pelayanan', 'nilai' => 99.50],
            ['kode' => 'U5', 'nama' => 'Kesesuaian Produk Spesifikasi Layanan', 'nilai' => 88.00],
            ['kode' => 'U6', 'nama' => 'Kompetensi & Kemampuan Petugas', 'nilai' => 86.00],
            ['kode' => 'U7', 'nama' => 'Perilaku, Keramahan, & Kesopanan Petugas', 'nilai' => 89.40],
            ['kode' => 'U8', 'nama' => 'Kualitas Sarana & Prasarana Ruang Layanan', 'nilai' => 84.10],
            ['kode' => 'U9', 'nama' => 'Penanganan Pengaduan, Saran, & Masukan', 'nilai' => 86.80],
        ];

        foreach ($unsurSkm as $u) {
            HasilSkm::updateOrCreate(
                [
                    'periode' => '2026-TW1',
                    'jenis_layanan_id' => null,
                    'unsur_kode' => $u['kode'],
                ],
                [
                    'unsur_nama' => $u['nama'],
                    'nilai' => $u['nilai'],
                    'jumlah_responden' => 125,
                    'sumber_dokumen' => 'Laporan SKM Triwulan I Tahun 2026 Kecamatan Mlarak',
                ]
            );

            HasilSkm::updateOrCreate(
                [
                    'periode' => '2026-TW2',
                    'jenis_layanan_id' => null,
                    'unsur_kode' => $u['kode'],
                ],
                [
                    'unsur_nama' => $u['nama'],
                    'nilai' => min(100.0, $u['nilai'] + 1.2),
                    'jumlah_responden' => 140,
                    'sumber_dokumen' => 'Laporan SKM Triwulan II Tahun 2026 Kecamatan Mlarak',
                ]
            );
        }

        // 5. Register Tindak Lanjut SKM, FKP, & Pengaduan
        $tindakLanjut = [
            [
                'sumber' => 'skm',
                'periode' => '2026-TW1',
                'unsur_atau_masalah' => 'U8 - Kualitas Sarana & Prasarana Ruang Layanan',
                'temuan' => 'Tempat duduk antrean lansia dan ibu menyusui perlu penambahan penanda prioritas.',
                'rencana_tindak_lanjut' => 'Memasang penanda kursi prioritas serta menyediakan air minum galon higienis di ruang tunggu.',
                'penanggung_jawab_id' => $kasi?->id,
                'target_tanggal' => '2026-04-30',
                'status' => 'selesai',
                'realisasi' => 'Sudah disediakan 4 kursi bertanda khusus prioritas dan dispenser galon gratis.',
                'tanggal_realisasi' => '2026-04-20',
            ],
            [
                'sumber' => 'fkp',
                'periode' => '2026-Semester1',
                'unsur_atau_masalah' => 'Sosialisasi Berkas Berkas Digital PWA',
                'temuan' => 'Sebagian warga pedesaan belum mengetahui bahwa berkas formulir permohonan dapat diunduh langsung tanpa ke warnet.',
                'rencana_tindak_lanjut' => 'Pembuatan standing banner dan infografis cara akses Simpel Mlarak untuk dibagikan ke 15 kantor desa.',
                'penanggung_jawab_id' => $kasi?->id,
                'target_tanggal' => '2026-07-31',
                'status' => 'berjalan',
                'realisasi' => 'Banner cetak sudah didistribusikan ke 9 desa, tersisa 6 desa dalam proses koordinasi.',
                'tanggal_realisasi' => null,
            ],
            [
                'sumber' => 'pengaduan',
                'periode' => '2026-TW2',
                'unsur_atau_masalah' => 'Kejelasan Estimasi Waktu Saat Verifikasi Loket',
                'temuan' => 'Warga menanyakan kepastian waktu verifikasi jika ada antrean serentak.',
                'rencana_tindak_lanjut' => 'Menampilkan layar monitor antrean dan jadwal petugas jaga aktif di meja resepsionis.',
                'penanggung_jawab_id' => $petugas?->id,
                'target_tanggal' => '2026-08-15',
                'status' => 'belum_dimulai',
                'realisasi' => null,
                'tanggal_realisasi' => null,
            ],
        ];

        foreach ($tindakLanjut as $item) {
            TindakLanjut::updateOrCreate(
                [
                    'sumber' => $item['sumber'],
                    'periode' => $item['periode'],
                    'unsur_atau_masalah' => $item['unsur_atau_masalah'],
                ],
                $item
            );
        }
    }
}
