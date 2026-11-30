<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir F2-01 Kelahiran - {{ $permohonan->nomor_registrasi }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 32px 36px; border: 1px solid #d1d5db; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 18px; }
        .kode-form { border: 2px solid #111827; padding: 6px 14px; font-weight: bold; font-size: 16px; }
        h1 { font-size: 16px; margin: 0 0 4px 0; text-transform: uppercase; }
        .sub { font-size: 12px; color: #4b5563; margin: 0; }
        .section { margin-top: 16px; }
        .section-title { background: #f3f4f6; padding: 6px 10px; font-size: 12px; font-weight: bold; text-transform: uppercase; border-left: 4px solid #5c0c16; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        td { padding: 5px 8px; vertical-align: top; border-bottom: 1px solid #e5e7eb; }
        td.label { width: 34%; color: #374151; font-weight: 600; }
        .ttd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-top: 32px; font-size: 12px; text-align: center; }
        .ttd-box { height: 70px; }
        .toolbar { max-width: 820px; margin: 0 auto 14px auto; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 9px 16px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; text-decoration: none; border: none; }
        .btn-print { background: #5c0c16; color: #fff; }
        .btn-back { background: #e5e7eb; color: #111827; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; padding: 12px; max-width: 100%; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ url()->previous() }}" class="btn btn-back">&larr; Kembali</a>
        <button onclick="window.print()" class="btn btn-print">Cetak / Simpan PDF Formulir F2-01</button>
    </div>

    @php
        $d = $permohonan->detailKelahiran;
        $p = $permohonan->pemohon;
    @endphp

    <div class="sheet">
        <div class="header">
            <div>
                <h1>Formulir Pelaporan Pencatatan Kelahiran (SILAYAN Mlarak)</h1>
                <p class="sub">Pemerintah Kecamatan Mlarak, Kabupaten Ponorogo • No. Reg: <strong>{{ $permohonan->nomor_registrasi }}</strong></p>
            </div>
            <div class="kode-form">F-2.01</div>
        </div>

        <div class="section">
            <div class="section-title">I. Data Pelapor / Pemohon</div>
            <table>
                <tr><td class="label">NIK Pemohon</td><td>: {{ $p->nik }}</td></tr>
                <tr><td class="label">Nama Lengkap</td><td>: {{ $p->nama }}</td></tr>
                <tr><td class="label">Nomor HP / WhatsApp</td><td>: {{ $p->no_hp }}</td></tr>
                <tr><td class="label">Alamat</td><td>: {{ $p->alamat }} RT {{ $p->rt ?? '-' }} / RW {{ $p->rw ?? '-' }}, {{ $p->nama_desa }}</td></tr>
                <tr><td class="label">Hubungan dengan Bayi</td><td>: {{ ucfirst(str_replace('_', ' ', $permohonan->hubungan_pemohon)) }}</td></tr>
            </table>
        </div>

        @if($d)
        <div class="section">
            <div class="section-title">II. Data Bayi / Anak</div>
            <table>
                <tr><td class="label">Nama Bayi</td><td>: <strong>{{ $d->nama_bayi }}</strong></td></tr>
                <tr><td class="label">Jenis Kelamin</td><td>: {{ $d->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                <tr><td class="label">Tempat, Tanggal &amp; Jam Lahir</td><td>: {{ $d->tempat_lahir }}, {{ $d->tanggal_lahir?->format('d-m-Y') }} {{ $d->jam_lahir ? 'Pukul ' . $d->jam_lahir : '' }}</td></tr>
                <tr><td class="label">Kelahiran Anak Ke-</td><td>: {{ $d->anak_ke }}</td></tr>
                <tr><td class="label">Berat / Panjang Lahir</td><td>: {{ $d->berat_gram ? $d->berat_gram . ' gram' : '-' }} / {{ $d->panjang_cm ? $d->panjang_cm . ' cm' : '-' }}</td></tr>
                <tr><td class="label">Tempat Dilahirkan</td><td>: {{ ucwords(str_replace('_', ' ', $d->tempat_dilahirkan)) }}</td></tr>
                <tr><td class="label">Penolong Kelahiran</td><td>: {{ ucfirst($d->penolong_kelahiran) }}</td></tr>
                <tr><td class="label">No. / Tgl. Surat Nakes</td><td>: {{ $d->no_surat_nakes ?? '-' }} ({{ $d->tanggal_surat_nakes?->format('d-m-Y') ?? '-' }})</td></tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">III. Data Orang Tua &amp; Saksi</div>
            <table>
                <tr><td class="label">Nomor KK Orang Tua</td><td>: {{ $d->no_kk }}</td></tr>
                <tr><td class="label">Nama &amp; NIK Ibu</td><td>: {{ $d->nama_ibu }} (NIK: {{ $d->nik_ibu }})</td></tr>
                <tr><td class="label">Nama &amp; NIK Ayah</td><td>: {{ $d->nama_ayah ?? '-' }} {{ $d->nik_ayah ? '(NIK: ' . $d->nik_ayah . ')' : '' }}</td></tr>
                <tr><td class="label">Status Perkawinan Orang Tua</td><td>: {{ $d->status_perkawinan_ortu === 'tercatat' ? 'Tercatat' : 'Belum Tercatat' }} {{ $d->no_akta_perkawinan ? '(No. Akta: ' . $d->no_akta_perkawinan . ')' : '' }}</td></tr>
                <tr><td class="label">Saksi 1</td><td>: {{ $d->saksi1_nama }} (NIK: {{ $d->saksi1_nik }})</td></tr>
                <tr><td class="label">Saksi 2</td><td>: {{ $d->saksi2_nama }} (NIK: {{ $d->saksi2_nik }})</td></tr>
            </table>
        </div>
        @endif

        <div class="ttd-grid">
            <div>
                <p>Mengetahui,<br>Petugas Pelayanan Kecamatan Mlarak</p>
                <div class="ttd-box"></div>
                <p>( ........................................ )</p>
            </div>
            <div>
                <p>Mlarak, {{ now()->format('d-m-Y') }}<br>Pemohon / Pelapor</p>
                <div class="ttd-box"></div>
                <p>( {{ $p->nama }} )</p>
            </div>
        </div>
    </div>
</body>
</html>

