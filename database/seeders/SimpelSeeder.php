<?php

namespace Database\Seeders;

use App\Models\JenisLayanan;
use App\Models\PersyaratanLayanan;
use App\Models\SimpelRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SimpelSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Master 6 Peran Internal SIMPEL MLARAK (Tabel 21 doc/rancangan-simple.docx)
        $roleModels = [];
        foreach (SimpelRole::SIX_ROLES as $kode => $meta) {
            $roleModels[$kode] = SimpelRole::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $meta['nama'],
                    'deskripsi' => $meta['deskripsi'],
                ]
            );
        }

        // 1. Akun Lengkap 6 Peran Internal Simpel (Terpisah dari Admin Website)
        $simpelAccounts = [
            [
                'email' => 'admin.simpel@mlarak.ponorogo.go.id',
                'username' => 'admin_simpel',
                'name' => 'Pengelola Sistem Simpel',
                'nip' => '199004122015031002',
                'jabatan' => 'Pengelola Sistem Informasi PATEN',
                'no_hp' => '081234560001',
                'role' => 'admin_simpel',
                'role_kode' => 'admin',
            ],
            [
                'email' => 'camat.simpel@mlarak.ponorogo.go.id',
                'username' => 'camat_mlarak',
                'name' => 'Drs. H. Bambang Sujarwo, M.Si',
                'nip' => '196905101993031005',
                'jabatan' => 'Camat Mlarak',
                'no_hp' => '081234560002',
                'role' => 'camat',
                'role_kode' => 'camat',
            ],
            [
                'email' => 'sekcam.simpel@mlarak.ponorogo.go.id',
                'username' => 'sekcam_mlarak',
                'name' => 'Wahyu Hidayat, S.Sos, M.M',
                'nip' => '197408211998031003',
                'jabatan' => 'Sekretaris Kecamatan Mlarak',
                'no_hp' => '081234560003',
                'role' => 'sekcam',
                'role_kode' => 'sekcam',
            ],
            [
                'email' => 'kasi.pelayanan@mlarak.ponorogo.go.id',
                'username' => 'kasi_pelayanan',
                'name' => 'Kasi Pelayanan Masyarakat',
                'nip' => '197811042005012008',
                'jabatan' => 'Kepala Seksi Pelayanan Masyarakat',
                'no_hp' => '081234560004',
                'role' => 'kasi_pelayanan',
                'role_kode' => 'kasi_pelayanan',
            ],
            [
                'email' => 'petugas.simpel@mlarak.ponorogo.go.id',
                'username' => 'petugas_loket',
                'name' => 'Petugas Verifikasi Simpel',
                'nip' => '198806152014021001',
                'jabatan' => 'Staf Pelayanan Masyarakat (Loket PATEN)',
                'no_hp' => '081234560005',
                'role' => 'petugas_loket',
                'role_kode' => 'petugas_loket',
            ],
            [
                'email' => 'pengaduan.simpel@mlarak.ponorogo.go.id',
                'username' => 'pengelola_pengaduan',
                'name' => 'Tim SKM & Pengelola Pengaduan',
                'nip' => '199209182019032004',
                'jabatan' => 'Pengelola Pengaduan & Evaluasi SKM',
                'no_hp' => '081234560006',
                'role' => 'pengelola_pengaduan',
                'role_kode' => 'pengelola_pengaduan',
            ],
        ];

        foreach ($simpelAccounts as $acc) {
            User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'nip' => $acc['nip'],
                    'jabatan' => $acc['jabatan'],
                    'username' => $acc['username'],
                    'no_hp' => $acc['no_hp'],
                    'password' => Hash::make('password'),
                    'role' => $acc['role'],
                    'role_id' => $roleModels[$acc['role_kode']]->id,
                    'aktif' => true,
                ]
            );
        }

        // 2. Master 7 Jenis Layanan SILAYAN MLARAK (SPP 2026)
        $layananData = [
            [
                'kode' => 'KLH',
                'nama' => 'Pencatatan Kelahiran (NIK dan Akta Kelahiran 0-1 Tahun)',
                'deskripsi' => 'Penerbitan biodata penduduk (NIK) baru dan pencetakan Akta Kelahiran bayi usia 0 sampai 1 tahun.',
                'standar_waktu_menit' => 1440,
                'produk_layanan' => 'NIK, Kartu Keluarga, Register dan Kutipan Akta Kelahiran, arsip digital',
                'perlu_paraf_kasi' => true,
                'perlu_ttd_camat' => false,
                'perlu_ttd_dukcapil' => true,
                'rujukan_spp' => 'Penerbitan Biodata Penduduk (NIK) 0-1 Tahun dan Percetakan Akte Kelahiran 0-1 Tahun',
                'urutan' => 1,
            ],
            [
                'kode' => 'KK',
                'nama' => 'Pencetakan Kartu Keluarga',
                'deskripsi' => 'Pencetakan ulang KK untuk perubahan data, tambah/kurang anggota, pecah KK, atau KK hilang/rusak.',
                'standar_waktu_menit' => 1440,
                'produk_layanan' => 'Kartu Keluarga, arsip digital dokumen',
                'perlu_paraf_kasi' => true,
                'perlu_ttd_camat' => false,
                'perlu_ttd_dukcapil' => true,
                'rujukan_spp' => 'Percetakan Kartu Keluarga',
                'urutan' => 2,
            ],
            [
                'kode' => 'PND',
                'nama' => 'Pindah Antar Kecamatan dalam Kabupaten',
                'deskripsi' => 'Pengurusan perpindahan penduduk antar kecamatan dalam wilayah Kabupaten Ponorogo.',
                'standar_waktu_menit' => 1440,
                'produk_layanan' => 'Surat Pindah, Kartu Keluarga, arsip digital dokumen',
                'perlu_paraf_kasi' => true,
                'perlu_ttd_camat' => false,
                'perlu_ttd_dukcapil' => true,
                'rujukan_spp' => 'Memproses Pindah Antar Kecamatan dalam Kabupaten',
                'urutan' => 3,
            ],
            [
                'kode' => 'KMT',
                'nama' => 'Pencatatan Kematian (Akta Kematian)',
                'deskripsi' => 'Pelaporan peristiwa kematian dan penerbitan Register serta Kutipan Akta Kematian.',
                'standar_waktu_menit' => 1440,
                'produk_layanan' => 'Register dan Kutipan Akta Kematian, arsip digital',
                'perlu_paraf_kasi' => true,
                'perlu_ttd_camat' => false,
                'perlu_ttd_dukcapil' => true,
                'rujukan_spp' => 'Percetakan Akte Kematian',
                'urutan' => 4,
            ],
            [
                'kode' => 'DSN',
                'nama' => 'Rekomendasi Dispensasi Nikah',
                'deskripsi' => 'Penerbitan surat rekomendasi dispensasi nikah bagi calon pengantin di bawah batas usia perkawinan.',
                'standar_waktu_menit' => 20,
                'produk_layanan' => 'Rekomendasi Dispensasi Nikah',
                'perlu_paraf_kasi' => false,
                'perlu_ttd_camat' => true,
                'perlu_ttd_dukcapil' => false,
                'rujukan_spp' => 'Dispensasi Nikah',
                'urutan' => 5,
            ],
            [
                'kode' => 'SKTM',
                'nama' => 'Rekomendasi Surat Keterangan Tidak Mampu',
                'deskripsi' => 'Rekomendasi Surat Keterangan Tidak Mampu (Surat Keterangan Miskin/Mampu).',
                'standar_waktu_menit' => 10,
                'produk_layanan' => 'Rekomendasi Surat Keterangan Tidak Mampu',
                'perlu_paraf_kasi' => false,
                'perlu_ttd_camat' => true,
                'perlu_ttd_dukcapil' => false,
                'rujukan_spp' => 'Legalisasi Surat Keterangan Tidak Mampu (SKTM)',
                'urutan' => 6,
            ],
            [
                'kode' => 'LGS',
                'nama' => 'Legalisasi Daftar Susunan Keluarga (Model C) PNS',
                'deskripsi' => 'Legalisasi Daftar Susunan Keluarga Model C PNS.',
                'standar_waktu_menit' => 15,
                'produk_layanan' => 'Daftar Susunan Keluarga Model C PNS',
                'perlu_paraf_kasi' => true,
                'perlu_ttd_camat' => true,
                'perlu_ttd_dukcapil' => false,
                'rujukan_spp' => 'Legalisasi Surat Keterangan Daftar Keluarga (Model C) PNS',
                'urutan' => 7,
            ],
        ];

        $layananModels = [];
        foreach ($layananData as $item) {
            $layananModels[$item['kode']] = JenisLayanan::updateOrCreate(
                ['kode' => $item['kode']],
                array_merge($item, [
                    'unit_pelaksana' => 'Seksi Pelayanan Masyarakat',
                    'biaya' => 0.00,
                    'aktif' => true,
                ])
            );
        }

        // 3. Master Persyaratan 7 Layanan (Total 41 butir sesuai Tabel 21 doc/rancangan-simple.docx)
        $allSyaratByLayanan = [
            'KLH' => [
                ['kode' => 'KLH-01', 'nama' => 'Kartu Keluarga (asli)', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => true, 'keterangan' => 'Dokumen asli wajib diperlihatkan di loket saat verifikasi tatap muka.', 'urutan' => 1],
                ['kode' => 'KLH-02', 'nama' => 'Formulir F2-01 Kelahiran', 'wajib' => false, 'kondisi_wajib' => 'opsional_cetak_sistem', 'perlu_asli_di_loket' => false, 'keterangan' => 'Dapat dicetak otomatis dari sistem setelah data diisi (unggah opsional bila sudah bertanda tangan).', 'urutan' => 2],
                ['kode' => 'KLH-03', 'nama' => 'Surat bukti kelahiran dari desa', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat keterangan kelahiran yang diterbitkan oleh pemerintah desa.', 'urutan' => 3],
                ['kode' => 'KLH-04', 'nama' => 'Surat kelahiran dari bidan / rumah sakit', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat keterangan lahir dari tenaga kesehatan / fasilitas kesehatan penolong persalinan.', 'urutan' => 4],
                ['kode' => 'KLH-05', 'nama' => 'Fotokopi surat nikah / akta perkawinan (dilegalisir)', 'wajib' => false, 'kondisi_wajib' => 'status_perkawinan_ortu=tercatat', 'perlu_asli_di_loket' => false, 'keterangan' => 'Wajib diunggah apabila status perkawinan orang tua tercatat.', 'urutan' => 5],
                ['kode' => 'KLH-06', 'nama' => 'Fotokopi KTP orang tua bayi', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto KTP ibu dan ayah (gabung dalam 1 file PDF atau foto jelas).', 'urutan' => 6],
                ['kode' => 'KLH-07', 'nama' => 'Fotokopi KTP 2 (dua) orang saksi', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto KTP saksi 1 dan saksi 2 (orang yang berbeda).', 'urutan' => 7],
            ],
            'KK' => [
                ['kode' => 'KK-01', 'nama' => 'Kartu Keluarga (asli)', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => true, 'keterangan' => 'Dokumen asli diperlihatkan di loket (atau surat keterangan hilang bila KK hilang).', 'urutan' => 1],
                ['kode' => 'KK-02', 'nama' => 'Buku nikah / akta perkawinan / akta cerai / akta kematian (asli atau legalisir)', 'wajib' => false, 'kondisi_wajib' => 'ada_perubahan_perkawinan=1', 'perlu_asli_di_loket' => true, 'keterangan' => 'Wajib bila ada perubahan terkait perkawinan, perceraian, atau kematian.', 'urutan' => 2],
                ['kode' => 'KK-03', 'nama' => 'SPTJM kebenaran data perkawinan / perceraian', 'wajib' => false, 'kondisi_wajib' => 'ada_perubahan_perkawinan=1', 'perlu_asli_di_loket' => false, 'keterangan' => 'Wajib bila ada perubahan data perkawinan atau perceraian tanpa akta lengkap.', 'urutan' => 3],
                ['kode' => 'KK-04', 'nama' => 'Kutipan akta kelahiran dan/atau bukti pendidikan terakhir (asli atau legalisir)', 'wajib' => false, 'kondisi_wajib' => 'ada_perubahan_pendidikan=1', 'perlu_asli_di_loket' => true, 'keterangan' => 'Wajib bila ada perubahan data kelahiran atau pendidikan.', 'urutan' => 4],
                ['kode' => 'KK-05', 'nama' => 'Fotokopi SK (PNS, Polri, TNI, BUMN, pensiunan) atau SIUP wiraswasta', 'wajib' => false, 'kondisi_wajib' => 'ada_perubahan_pekerjaan=1', 'perlu_asli_di_loket' => false, 'keterangan' => 'Wajib bila ada perubahan jenis pekerjaan.', 'urutan' => 5],
                ['kode' => 'KK-06', 'nama' => 'Surat keterangan pindah / pindah datang', 'wajib' => false, 'kondisi_wajib' => 'ada_pindah_antar_kecamatan=1', 'perlu_asli_di_loket' => true, 'keterangan' => 'Wajib bila penduduk pindah antar kecamatan.', 'urutan' => 6],
            ],
            'PND' => [
                ['kode' => 'PND-01', 'nama' => 'Kartu Keluarga (asli)', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => true, 'keterangan' => 'Dokumen asli diperlihatkan di loket saat verifikasi tatap muka.', 'urutan' => 1],
                ['kode' => 'PND-02', 'nama' => 'Fotokopi KTP pemohon / anggota keluarga yang pindah', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto KTP yang masih berlaku.', 'urutan' => 2],
                ['kode' => 'PND-03', 'nama' => 'Formulir Pendaftaran Perpindahan Penduduk (F.1.03)', 'wajib' => false, 'kondisi_wajib' => 'opsional_cetak_sistem', 'perlu_asli_di_loket' => false, 'keterangan' => 'Dapat dicetak otomatis dari sistem setelah data diisi (unggah opsional bila sudah bertanda tangan).', 'urutan' => 3],
                ['kode' => 'PND-04', 'nama' => 'Fotokopi buku nikah / akta perkawinan / akta perceraian', 'wajib' => false, 'kondisi_wajib' => 'ada_perubahan_perkawinan=1', 'perlu_asli_di_loket' => false, 'keterangan' => 'Wajib bila terjadi perubahan status perkawinan.', 'urutan' => 4],
            ],
            'KMT' => [
                ['kode' => 'KMT-01', 'nama' => 'Surat keterangan kematian dari dokter / RS / paramedis / kepala desa', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'dasar' => 'usulan', 'keterangan' => 'Surat keterangan kematian resmi dari fasilitas kesehatan atau kepala desa.', 'urutan' => 1],
                ['kode' => 'KMT-02', 'nama' => 'Kartu Keluarga (asli)', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => true, 'keterangan' => 'Dokumen asli diperlihatkan di loket.', 'urutan' => 2],
                ['kode' => 'KMT-03', 'nama' => 'Fotokopi KTP yang meninggal', 'wajib' => false, 'kondisi_wajib' => 'bila_ktp_masih_ada', 'perlu_asli_di_loket' => false, 'dasar' => 'usulan', 'keterangan' => 'Diunggah apabila KTP almarhum/almarhumah masih ada.', 'urutan' => 3],
                ['kode' => 'KMT-04', 'nama' => 'Fotokopi KTP pelapor', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'dasar' => 'usulan', 'keterangan' => 'Scan/foto KTP pelapor yang masih berlaku.', 'urutan' => 4],
                ['kode' => 'KMT-05', 'nama' => 'Fotokopi KTP 2 (dua) orang saksi', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto KTP dua orang saksi berbeda.', 'urutan' => 5],
            ],
            'DSN' => [
                ['kode' => 'DSN-01', 'nama' => 'Surat pemberitahuan kehendak nikah', 'kelompok' => 'calon_perempuan', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Perempuan.', 'urutan' => 1],
                ['kode' => 'DSN-02', 'nama' => 'Surat N.1, N.2, N.3, N.4', 'kelompok' => 'calon_perempuan', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat pengantar nikah dari desa untuk Calon Perempuan.', 'urutan' => 2],
                ['kode' => 'DSN-03', 'nama' => 'Surat keterangan sehat dari dokter', 'kelompok' => 'calon_perempuan', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Perempuan.', 'urutan' => 3],
                ['kode' => 'DSN-04', 'nama' => 'Akta kelahiran atau ijazah (dilegalisir)', 'kelompok' => 'calon_perempuan', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Perempuan.', 'urutan' => 4],
                ['kode' => 'DSN-05', 'nama' => 'Fotokopi KK (dilegalisir)', 'kelompok' => 'calon_perempuan', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Perempuan.', 'urutan' => 5],
                ['kode' => 'DSN-06', 'nama' => 'Surat pemberitahuan kehendak nikah', 'kelompok' => 'calon_laki_laki', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Laki-laki.', 'urutan' => 6],
                ['kode' => 'DSN-07', 'nama' => 'Surat N.1, N.2, N.3, N.4', 'kelompok' => 'calon_laki_laki', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat pengantar nikah dari desa untuk Calon Laki-laki.', 'urutan' => 7],
                ['kode' => 'DSN-08', 'nama' => 'Surat keterangan sehat dari dokter', 'kelompok' => 'calon_laki_laki', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Laki-laki.', 'urutan' => 8],
                ['kode' => 'DSN-09', 'nama' => 'Akta kelahiran (dilegalisir)', 'kelompok' => 'calon_laki_laki', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Laki-laki.', 'urutan' => 9],
                ['kode' => 'DSN-10', 'nama' => 'Fotokopi KK (dilegalisir)', 'kelompok' => 'calon_laki_laki', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Untuk Calon Laki-laki.', 'urutan' => 10],
                ['kode' => 'DSN-11', 'nama' => 'Surat bepergian', 'kelompok' => 'calon_laki_laki', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Khusus Calon Laki-laki sesuai SPP.', 'urutan' => 11],
                ['kode' => 'DSN-12', 'nama' => 'Rekomendasi KUA', 'kelompok' => 'umum', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat rekomendasi/penolakan dari KUA tujuan.', 'urutan' => 12],
            ],
            'SKTM' => [
                ['kode' => 'SKTM-01', 'nama' => 'Surat pengantar / keterangan dari desa', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat keterangan tidak mampu / pengantar dari pemerintah desa.', 'urutan' => 1],
                ['kode' => 'SKTM-02', 'nama' => 'Fotokopi Kartu Keluarga (KK)', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto KK pemohon atau subjek.', 'urutan' => 2],
                ['kode' => 'SKTM-03', 'nama' => 'Fotokopi KTP', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto KTP yang masih berlaku.', 'urutan' => 3],
                ['kode' => 'SKTM-04', 'nama' => 'Data pendukung lain', 'wajib' => false, 'kondisi_wajib' => 'bila_diminta_petugas', 'perlu_asli_di_loket' => false, 'keterangan' => 'Opsional bila diperlukan sebagai pendukung keperluan SKTM.', 'urutan' => 4],
            ],
            'LGS' => [
                ['kode' => 'LGS-01', 'nama' => 'Surat pengantar dari desa', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Surat pengantar dari desa penerbit.', 'urutan' => 1],
                ['kode' => 'LGS-02', 'nama' => 'KTP asli dan fotokopi yang masih berlaku', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => true, 'keterangan' => 'KTP asli diperlihatkan saat tatap muka di loket.', 'urutan' => 2],
                ['kode' => 'LGS-03', 'nama' => 'Fotokopi Kartu Keluarga (KK) yang masih berlaku', 'wajib' => true, 'kondisi_wajib' => null, 'perlu_asli_di_loket' => false, 'keterangan' => 'Scan/foto Kartu Keluarga PNS.', 'urutan' => 3],
            ],
        ];

        foreach ($allSyaratByLayanan as $kodeLayanan => $items) {
            $layanan = $layananModels[$kodeLayanan];
            foreach ($items as $syarat) {
                PersyaratanLayanan::updateOrCreate(
                    ['kode' => $syarat['kode']],
                    array_merge([
                        'kelompok' => 'umum',
                        'dasar' => 'spp',
                    ], $syarat, [
                        'jenis_layanan_id' => $layanan->id,
                        'tipe' => 'dokumen',
                        'format_file' => 'pdf,jpg,jpeg,png',
                        'maks_ukuran_kb' => 2048,
                        'aktif' => true,
                    ])
                );
            }
        }
    }
}

