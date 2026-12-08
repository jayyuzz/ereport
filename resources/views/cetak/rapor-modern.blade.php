<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Hasil Belajar - {{ $siswa->nama }}</title>
  <style>
    body {
      font-family: sans-serif;
      color: #0F172A;
      font-size: 10pt;
      line-height: 1.45;
    }
    .header-pill {
      display: inline-block;
      background-color: #0F766E;
      color: #FFFFFF;
      font-size: 13pt;
      font-weight: bold;
      padding: 8px 18px;
      border-radius: 8px;
      margin-bottom: 16px;
    }
    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 16px;
      font-size: 9.5pt;
    }
    .meta-table td {
      padding: 3px 4px;
      vertical-align: top;
    }
    .meta-label {
      font-weight: bold;
      color: #1E293B;
      width: 19%;
    }
    .meta-colon {
      width: 2%;
      text-align: center;
    }
    .meta-val {
      width: 29%;
      color: #334155;
    }
    .rapor-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 18px;
      font-size: 9.5pt;
    }
    .rapor-table th {
      background-color: #0F766E;
      color: #FFFFFF;
      font-weight: bold;
      text-align: center;
      padding: 9px 8px;
      border: 2px solid #FFFFFF;
    }
    .rapor-table td {
      background-color: #F0FDFA;
      color: #1E293B;
      padding: 8px 10px;
      border: 2px solid #FFFFFF;
      vertical-align: middle;
    }
    .rapor-table td.col-no {
      width: 6%;
      text-align: center;
      vertical-align: top;
      font-weight: bold;
      color: #0F766E;
    }
    .rapor-table td.col-mapel {
      width: 30%;
      vertical-align: top;
      font-weight: 600;
    }
    .rapor-table td.col-nilai {
      width: 11%;
      text-align: center;
      font-size: 11pt;
      font-weight: bold;
      color: #0F172A;
    }
    .rapor-table td.col-cp {
      width: 53%;
      vertical-align: top;
      padding: 0;
    }
    .cp-box {
      padding: 7px 10px;
    }
    .cp-divider {
      border-top: 2px solid #FFFFFF;
    }
    .section-title {
      font-size: 10pt;
      font-weight: bold;
      color: #0F766E;
      margin: 14px 0 6px 0;
    }
    .info-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 14px;
      font-size: 9pt;
    }
    .info-table th {
      background-color: #0F766E;
      color: #FFFFFF;
      padding: 6px 8px;
      border: 2px solid #FFFFFF;
      text-align: left;
    }
    .info-table td {
      background-color: #F8FAFC;
      padding: 6px 8px;
      border: 2px solid #FFFFFF;
    }
    .note-box {
      background-color: #F8FAFC;
      border-left: 4px solid #0F766E;
      padding: 10px 12px;
      margin-bottom: 22px;
      font-size: 9.5pt;
      color: #334155;
    }
    .sig-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 16px;
      font-size: 9.5pt;
    }
    .sig-table td {
      width: 33.3%;
      text-align: center;
      vertical-align: top;
      padding: 4px;
    }
    .sig-space {
      height: 54px;
    }
    .sig-name {
      font-weight: bold;
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="header-pill">Laporan Hasil Belajar (Rapor)</div>

  <table class="meta-table">
    <tr>
      <td class="meta-label">Nama Peserta Didik</td>
      <td class="meta-colon">:</td>
      <td class="meta-val"><strong>{{ $siswa->nama }}</strong></td>
      <td class="meta-label">Kelas</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $rombel->nama }}</td>
    </tr>
    <tr>
      <td class="meta-label">NIS / NISN</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $siswa->no_induk ?: '-' }} / {{ $siswa->nisn ?: '-' }}</td>
      <td class="meta-label">Fase</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $fase }}</td>
    </tr>
    <tr>
      <td class="meta-label">Sekolah</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $sekolah->nama }}</td>
      <td class="meta-label">Semester</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $semester->semester == 1 ? '1 (Ganjil)' : '2 (Genap)' }}</td>
    </tr>
    <tr>
      <td class="meta-label">Alamat</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $sekolah->alamat ?: '-' }}</td>
      <td class="meta-label">Tahun Pelajaran</td>
      <td class="meta-colon">:</td>
      <td class="meta-val">{{ $tahunAjaran }}</td>
    </tr>
  </table>

  <table class="rapor-table">
    <thead>
      <tr>
        <th style="width: 6%;">No.</th>
        <th style="width: 30%;">Mata Pelajaran</th>
        <th style="width: 11%;">Nilai<br>Akhir</th>
        <th style="width: 53%;">Capaian Kompetensi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($mapels as $idx => $m)
        <tr>
          <td class="col-no">{{ $idx + 1 }}</td>
          <td class="col-mapel">{{ $m->nama_mata_pelajaran }}</td>
          <td class="col-nilai">{{ $m->nilai !== null ? $m->nilai : '-' }}</td>
          <td class="col-cp">
            <div class="cp-box">
              {{ $m->deskripsi_baik ?: 'Belum ada deskripsi capaian kompetensi.' }}
            </div>
            @if(!empty($m->deskripsi_perlu))
              <div class="cp-box cp-divider">
                {{ $m->deskripsi_perlu }}
              </div>
            @endif
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="4" style="text-align: center; padding: 16px;">Belum ada data mata pelajaran.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <table style="width: 100%; border-collapse: collapse;">
    <tr>
      <td style="width: 48%; vertical-align: top; padding-right: 8px;">
        <div class="section-title">Ketidakhadiran</div>
        <table class="info-table">
          <tr>
            <td style="width: 65%;">Sakit</td>
            <td style="width: 35%; text-align: center;">{{ $absensi->sakit ?? 0 }} hari</td>
          </tr>
          <tr>
            <td>Izin</td>
            <td style="text-align: center;">{{ $absensi->izin ?? 0 }} hari</td>
          </tr>
          <tr>
            <td>Tanpa Keterangan</td>
            <td style="text-align: center;">{{ $absensi->alpa ?? 0 }} hari</td>
          </tr>
        </table>
      </td>
      <td style="width: 52%; vertical-align: top; padding-left: 8px;">
        <div class="section-title">Catatan Wali Kelas</div>
        <div class="note-box">
          {{ $catatanWali ?: 'Terus tingkatkan semangat belajar, kedisiplinan, dan keaktifan dalam setiap kegiatan pembelajaran.' }}
        </div>
      </td>
    </tr>
  </table>

  <table class="sig-table">
    <tr>
      <td>
        Mengetahui,<br>Orang Tua/Wali
        <br><br><br><br><br>
        <div class="sig-name">........................................</div>
      </td>
      <td>
        Mengetahui,<br>Kepala Sekolah
        <br><br><br><br><br>
        <div class="sig-name">{{ $kasekNama ?: 'Kepala Sekolah' }}</div>
        @if(!empty($kasekNip))
          <div style="font-size: 8.5pt;">NIP. {{ $kasekNip }}</div>
        @endif
      </td>
      <td>
        {{ $sekolah->kabupaten ?: 'Kotamobagu' }}, {{ $tanggalCetak }}<br>Wali Kelas
        <br><br><br><br><br>
        <div class="sig-name">{{ $waliKelas->nama ?? 'Wali Kelas' }}</div>
        @if(!empty($waliKelas->nip))
          <div style="font-size: 8.5pt;">NIP. {{ $waliKelas->nip }}</div>
        @endif
      </td>
    </tr>
  </table>
</body>
</html>
