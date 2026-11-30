<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir F.1.03 Perpindahan Penduduk - {{ $permohonan->nomor_registrasi }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 32px 36px; border: 1px solid #d1d5db; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 18px; }
        .kode-form { border: 2px solid #111827; padding: 6px 14px; font-weight: bold; font-size: 16px; }
        h1 { font-size: 15px; margin: 0 0 4px 0; text-transform: uppercase; }
        .sub { font-size: 12px; color: #4b5563; margin: 0; }
        .section { margin-top: 16px; }
        .section-title { background: #f3f4f6; padding: 6px 10px; font-size: 12px; font-weight: bold; text-transform: uppercase; border-left: 4px solid #5c0c16; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        td, th { padding: 5px 8px; vertical-align: top; border-bottom: 1px solid #e5e7eb; text-align: left; }
        td.label { width: 35%; color: #374151; font-weight: 600; }
        th { background: #f9fafb; font-size: 11px; text-transform: uppercase; }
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
        <button onclick="window.print()" class="btn btn-print">Cetak / Simpan PDF Formulir F.1.03</button>
    </div>

    @php
        $d = $permohonan->detailPindah;
        $p = $permohonan->pemohon;
    @endphp

    <div class="sheet">
        <div class="header">
            <div>
                <h1>Formulir Pendaftaran Perpindahan Penduduk (SILAYAN Mlarak)</h1>
                <p class="sub">Pemerintah Kecamatan Mlarak, Kabupaten Ponorogo &bull; No. Reg: <strong>{{ $permohonan->nomor_registrasi }}</strong></p>
            </div>
            <div class="kode-form">F-1.03</div>
        </div>

        <div class="section">
            <div class="section-title">I. Data Pemohon &amp; Daerah Asal</div>
            <table>
                <tr><td class="label">NIK Pemohon</td><td>: {{ $p->nik }}</td></tr>
                <tr><td class="label">Nama Pemohon</td><td>: {{ $p->nama }}</td></tr>
                <tr><td class="label">Nomor HP / WhatsApp</td><td>: {{ $p->no_hp }}</td></tr>
                @if($d)
                <tr><td class="label">Nomor KK</td><td>: {{ $d->no_kk }}</td></tr>
                <tr><td class="label">Nama Kepala Keluarga</td><td>: {{ $d->nama_kepala_keluarga }}</td></tr>
                <tr><td class="label">Alamat Asal</td><td>: {{ $d->alamat_asal }} RT {{ $d->rt_asal ?? '-' }} / RW {{ $d->rw_asal ?? '-' }}, Desa {{ $d->desaAsal->nama ?? '-' }}, Kec. Mlarak, Kab. Ponorogo</td></tr>
                @endif
            </table>
        </div>

        @if($d)
        <div class="section">
            <div class="section-title">II. Data Kepindahan &amp; Daerah Tujuan</div>
            <table>
                <tr><td class="label">Alamat Tujuan</td><td>: {{ $d->alamat_tujuan }} RT {{ $d->rt_tujuan ?? '-' }} / RW {{ $d->rw_tujuan ?? '-' }}</td></tr>
                <tr><td class="label">Desa / Kecamatan / Kab. Tujuan</td><td>: {{ $d->desa_tujuan }}, Kec. {{ $d->kecamatan_tujuan }}, {{ $d->kabupaten_tujuan }}</td></tr>
                <tr><td class="label">Alasan Pindah</td><td>: {{ ucwords(str_replace('_', ' ', $d->alasan_pindah)) }}</td></tr>
                <tr><td class="label">Jenis Kepindahan</td><td>: {{ ucwords(str_replace('_', ' ', $d->jenis_kepindahan)) }}</td></tr>
                @if($d->status_kk_tidak_pindah)
                <tr><td class="label">Status KK yang Tidak Pindah</td><td>: {{ ucwords(str_replace('_', ' ', $d->status_kk_tidak_pindah)) }}</td></tr>
                @endif
                <tr><td class="label">Rencana Tanggal Pindah</td><td>: {{ $d->rencana_tanggal_pindah?->format('d-m-Y') }}</td></tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">III. Keluarga yang Ikut Pindah</div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th style="width: 30%;">NIK</th>
                        <th>Nama Lengkap</th>
                        <th style="width: 24%;">Hubungan Keluarga</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($permohonan->anggotaPindah as $idx => $anggota)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td style="font-family: monospace;">{{ $anggota->nik }}</td>
                        <td>{{ $anggota->nama }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $anggota->hubungan_keluarga)) }}</td>
                    </tr>
                    @endforeach
                </tbody>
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
                <p>Mlarak, {{ now()->format('d-m-Y') }}<br>Pemohon</p>
                <div class="ttd-box"></div>
                <p>( {{ $p->nama }} )</p>
            </div>
        </div>
    </div>
</body>
</html>

