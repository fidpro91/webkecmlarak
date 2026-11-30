<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\CalonPengantin;
use App\Models\JenisLayanan;
use App\Models\Village;
use App\Services\SimpelAuditService;
use App\Services\SimpelPermohonanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoketController extends Controller
{
    public function __construct(
        protected SimpelPermohonanService $permohonanService
    ) {}

    public function create(): View
    {
        $layananList = JenisLayanan::with(['persyaratan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')])
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $villages = Village::orderBy('nama')->get();

        return view('simpel-admin.loket.create', compact('layananList', 'villages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_layanan_id' => ['required', 'exists:jenis_layanan,id'],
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
            'tanggal_surat_pengantar' => ['nullable', 'date'],
            'no_kk_loket' => ['nullable', 'digits:16'],
            'nama_subjek_loket' => ['nullable', 'string', 'max:120'],
            'catatan_loket' => ['nullable', 'string', 'max:1000'],
            'catatan_pemohon' => ['nullable', 'string', 'max:1000'],
            'dokumen.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], $this->permohonanService->commonMessages());

        $layanan = JenisLayanan::with('persyaratan')->findOrFail($validated['jenis_layanan_id']);
        $validated['setuju_data_pribadi'] = true;

        $noKkDefault = $validated['no_kk_loket'] ?? '3502000000000001';
        $subjekDefault = !empty($validated['nama_subjek_loket']) ? $validated['nama_subjek_loket'] : $validated['nama'];
        $villageDefaultId = $validated['desa_pilihan'] !== 'luar_mlarak' ? (int) $validated['desa_pilihan'] : Village::value('id');

        $catatanAwal = 'Pendaftaran langsung via Loket PATEN Kecamatan Mlarak oleh petugas: ' . $request->user()->name;
        if (!empty($validated['catatan_loket'])) {
            $catatanAwal .= ' (' . $validated['catatan_loket'] . ')';
        }

        $permohonan = $this->permohonanService->createApplication(
            $layanan,
            $validated,
            $request,
            function ($p) use ($layanan, $validated, $noKkDefault, $subjekDefault, $villageDefaultId) {
                match ($layanan->kode) {
                    'KLH' => $p->detailKelahiran()->create([
                        'no_kk' => $noKkDefault,
                        'nama_bayi' => $subjekDefault !== $validated['nama'] ? $subjekDefault : ($validated['nama'] . ' (Bayi)'),
                        'jenis_kelamin' => 'L',
                        'tempat_lahir' => 'Ponorogo',
                        'tanggal_lahir' => now()->subDays(30)->toDateString(),
                        'anak_ke' => 1,
                        'tempat_dilahirkan' => 'puskesmas',
                        'penolong_kelahiran' => 'bidan',
                        'status_perkawinan_ortu' => 'tercatat',
                        'nama_ibu' => $validated['nama'],
                        'nik_ibu' => $validated['nik'],
                        'nama_ayah' => $validated['nama'],
                        'nik_ayah' => $validated['nik'],
                        'saksi1_nama' => 'Saksi Loket 1',
                        'saksi1_nik' => '3502000000000001',
                        'saksi2_nama' => 'Saksi Loket 2',
                        'saksi2_nik' => '3502000000000002',
                    ]),
                    'KK' => $p->detailKk()->create([
                        'no_kk' => $noKkDefault,
                        'nama_kepala_keluarga' => $subjekDefault,
                        'jenis_perubahan' => 'perubahan_data',
                        'alasan_perubahan' => $validated['catatan_loket'] ?? 'Pembaruan data Kartu Keluarga di Loket PATEN',
                        'ada_perubahan_perkawinan' => false,
                        'ada_perubahan_pendidikan' => false,
                        'ada_perubahan_pekerjaan' => false,
                        'ada_pindah_antar_kecamatan' => false,
                    ]),
                    'PND' => $p->detailPindah()->create([
                        'no_kk' => $noKkDefault,
                        'nama_kepala_keluarga' => $subjekDefault,
                        'desa_asal_id' => $villageDefaultId,
                        'alamat_asal' => $validated['alamat'],
                        'kabupaten_tujuan' => 'Ponorogo',
                        'kecamatan_tujuan' => 'Sambit',
                        'desa_tujuan' => 'Sambit',
                        'alamat_tujuan' => $validated['alamat'],
                        'alasan_pindah' => 'pekerjaan',
                        'jenis_kepindahan' => 'kepala_keluarga_dan_seluruh_anggota',
                        'status_kk_tidak_pindah' => 'tidak_ada',
                        'rencana_tanggal_pindah' => now()->addDays(7)->toDateString(),
                        'ada_perubahan_perkawinan' => false,
                    ]),
                    'KMT' => $p->detailKematian()->create([
                        'nama_almarhum' => $subjekDefault,
                        'nik_almarhum' => $validated['nik'],
                        'no_kk' => $noKkDefault,
                        'jenis_kelamin' => 'L',
                        'tanggal_meninggal' => now()->subDays(3)->toDateString(),
                        'tempat_meninggal' => 'rumah',
                        'alamat_tempat_meninggal' => $validated['alamat'],
                        'penerbit_surat_kematian' => 'kepala_desa',
                        'nama_pelapor' => $validated['nama'],
                        'nik_pelapor' => $validated['nik'],
                        'hubungan_pelapor' => 'Keluarga',
                        'saksi1_nama' => 'Saksi Loket 1',
                        'saksi1_nik' => '3502000000000001',
                        'saksi2_nama' => 'Saksi Loket 2',
                        'saksi2_nik' => '3502000000000002',
                    ]),
                    'DSN' => (function () use ($p, $validated, $noKkDefault, $subjekDefault) {
                        $p->detailDispensasiNikah()->create([
                            'alasan_permohonan' => $validated['catatan_loket'] ?? 'Permohonan rekomendasi dispensasi nikah via Loket PATEN',
                            'kua_tujuan' => 'KUA Kecamatan Mlarak',
                            'rencana_tanggal_nikah' => now()->addDays(7)->toDateString(),
                            'no_rekomendasi_kua' => 'KUA.13.02/PW.01/' . date('Ym'),
                            'tanggal_rekomendasi_kua' => now()->toDateString(),
                        ]);
                        CalonPengantin::create([
                            'permohonan_id' => $p->id,
                            'peran' => 'perempuan',
                            'nama' => $subjekDefault,
                            'nik' => $validated['nik'],
                            'tempat_lahir' => 'Ponorogo',
                            'tanggal_lahir' => now()->subYears(18)->toDateString(),
                            'alamat' => $validated['alamat'],
                            'nama_ayah' => 'Wali Calon Perempuan',
                            'nama_ibu' => 'Ibu Calon Perempuan',
                            'no_kk' => $noKkDefault,
                            'status_perkawinan' => 'belum_kawin',
                        ]);
                        CalonPengantin::create([
                            'permohonan_id' => $p->id,
                            'peran' => 'laki_laki',
                            'nama' => 'Calon Pengantin Laki-laki',
                            'nik' => '3502000000000009',
                            'tempat_lahir' => 'Ponorogo',
                            'tanggal_lahir' => now()->subYears(21)->toDateString(),
                            'alamat' => $validated['alamat'],
                            'nama_ayah' => 'Wali Calon Laki-laki',
                            'nama_ibu' => 'Ibu Calon Laki-laki',
                            'no_kk' => $noKkDefault,
                            'status_perkawinan' => 'belum_kawin',
                        ]);
                    })(),
                    'SKTM' => $p->detailSktm()->create([
                        'nama_subjek' => $subjekDefault,
                        'nik_subjek' => $validated['nik'],
                        'hubungan_dengan_pemohon' => 'diri_sendiri',
                        'alamat_subjek' => $validated['alamat'],
                        'tujuan_penggunaan' => 'pendidikan',
                        'instansi_tujuan' => 'Instansi Pendidikan Tujuan',
                        'keterangan_tujuan' => $validated['catatan_loket'] ?? 'Pengajuan SKTM melalui Loket PATEN',
                    ]),
                    'LGS' => $p->detailLegalisasi()->create([
                        'jenis_dokumen' => 'daftar_susunan_keluarga_model_c',
                        'nama_pns' => $subjekDefault,
                        'nip' => '198501012010011001',
                        'instansi_pns' => 'Pemerintah Kabupaten Ponorogo',
                        'no_kk' => $noKkDefault,
                        'tujuan_legalisasi' => 'tunjangan_keluarga',
                        'jumlah_lembar' => 2,
                        'keterangan_dokumen' => $validated['catatan_loket'] ?? null,
                    ]),
                    default => null,
                };
            },
            $catatanAwal,
            'loket',
            $request->user()->id
        );

        SimpelAuditService::log('input_loket', 'permohonan', $permohonan->id, null, [
            'nomor_registrasi' => $permohonan->nomor_registrasi,
            'layanan' => $layanan->kode,
            'petugas' => $request->user()->name,
            'kanal' => 'loket',
        ]);

        return redirect()->route('simpel.admin.permohonan.show', $permohonan)
            ->with('success', "Berkas pemohon ({$permohonan->nomor_registrasi}) berhasil didaftarkan langsung di Loket PATEN.");
    }
}
