<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan SAPA</title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
    h1 { font-size: 18px; margin: 0 0 2px; }
    h2 { font-size: 13px; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 2px solid #b8d987; }
    .muted { color: #6b7280; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    th { text-align: left; font-size: 9px; color: #6b7280; border-bottom: 1px solid #d1d5db; padding: 4px 5px; }
    td { padding: 4px 5px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .r { text-align: right; }
    .bar { background: #eef2f7; height: 7px; width: 100%; }
    .bar div { background: #9cbf69; height: 7px; }
    .bar div.abu { background: #cbd5e1; }
    .kolom { width: 49%; display: inline-block; vertical-align: top; }
    .ringkas td { text-align: center; border: 1px solid #e5e7eb; padding: 7px; }
    .ringkas .n { font-size: 16px; font-weight: bold; }
    .naik { color: #5c7b2d; } .turun { color: #dc2626; }
    .kaki { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 8px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
@php
    $d = $laporan['demografi'];
    $maks = fn (array $b) => max(1, collect($b)->max('jumlah') ?? 1);
    $sel = fn (?int $p) => !$laporan['adaPembanding'] ? '-' : ($p === null ? 'baru' : (($p >= 0 ? '+' : '') . $p . '%'));
    $kls = fn (?int $p) => (!$laporan['adaPembanding'] || $p === null) ? 'muted' : ($p >= 0 ? 'naik' : 'turun');

    $tabelBatang = function (string $judul, array $data) use ($maks) {
        $m = $maks($data);
        $html = '<table><tr><th colspan="3">' . e($judul) . '</th></tr>';
        foreach (array_slice($data, 0, 8) as $b) {
            $lebar = max(3, (int) round($b['jumlah'] / $m * 100));
            $abu = $b['label'] === 'Belum diketahui' ? ' class="abu"' : '';
            $html .= '<tr><td style="width:38%">' . e($b['label']) . '</td><td style="width:42%"><div class="bar"><div' . $abu . ' style="width:' . $lebar . '%"></div></div></td><td class="r" style="width:20%">' . $b['jumlah'] . (isset($b['persen']) ? ' · ' . $b['persen'] . '%' : '') . '</td></tr>';
        }

        return $html . '</table>';
    };
@endphp

<h1>Laporan Pertanyaan dan Prospek</h1>
<div class="muted">SAPA · Bimbel Asentra</div>
<div class="muted" style="margin-top:3px">
    Periode: {{ $namaRentang }}@if ($laporan['mulai']) ({{ $laporan['mulai']->translatedFormat('d M Y') }} – {{ $laporan['sampai']->translatedFormat('d M Y') }})@endif
    · {{ $namaNomor }} · Dibuat {{ $laporan['dibuatPada']->translatedFormat('d M Y H:i') }} WIB oleh {{ $pembuat }}
</div>

<table class="ringkas" style="margin-top:10px"><tr>
    <td><div class="n">{{ number_format($laporan['jumlahPesan'], 0, ',', '.') }}</div>Pesan pelanggan</td>
    <td><div class="n">{{ $d['total'] }}</div>Prospek</td>
    <td><div class="n">{{ $d['konversi'] === null ? '-' : $d['konversi'] . '%' }}</div>Sudah mendaftar</td>
    <td><div class="n">{{ $laporan['topikUtama'] }}</div>Topik teratas</td>
</tr></table>

<h2>1. Topik pertanyaan terbanyak</h2>
@php $mt = $maks($laporan['topik']); @endphp
<table>
    <tr><th>Topik</th><th style="width:34%"></th><th class="r">Pesan</th><th class="r">Persen</th><th class="r">Vs periode lalu</th></tr>
    @forelse ($laporan['topik'] as $t)
        <tr>
            <td>{{ $t['label'] }}</td>
            <td><div class="bar"><div style="width: {{ max(3, (int) round($t['jumlah'] / $mt * 100)) }}%"></div></div></td>
            <td class="r">{{ $t['jumlah'] }}</td><td class="r">{{ $t['persen'] }}%</td>
            <td class="r {{ $kls($t['selisih']) }}">{{ $sel($t['selisih']) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Belum ada pesan pada periode ini.</td></tr>
    @endforelse
</table>

<h2>2. Hot keyword</h2>
<table>
    <tr><th style="width:6%">#</th><th>Kata</th><th style="width:34%"></th><th class="r">Muncul di (pesan)</th><th class="r">Vs periode lalu</th></tr>
    @php $mk = $maks($laporan['kataKunci']); @endphp
    @forelse ($laporan['kataKunci'] as $i => $k)
        <tr>
            <td>{{ $i + 1 }}</td><td>{{ $k['kata'] }}</td>
            <td><div class="bar"><div style="width: {{ max(3, (int) round($k['jumlah'] / $mk * 100)) }}%"></div></div></td>
            <td class="r">{{ $k['jumlah'] }}</td><td class="r {{ $kls($k['selisih']) }}">{{ $sel($k['selisih']) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Belum ada data.</td></tr>
    @endforelse
</table>

<h2>3. Pertanyaan yang paling sering diajukan</h2>
<table>
    <tr><th>Pertanyaan</th><th>Topik</th><th class="r">Kali</th></tr>
    @forelse ($laporan['pertanyaanTeratas'] as $p)
        <tr><td>{{ $p['teks'] }}</td><td class="muted">{{ $p['topik'] }}</td><td class="r">{{ $p['jumlah'] }}</td></tr>
    @empty
        <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
    @endforelse
</table>
<div class="muted" style="font-size:8px">Pertanyaan berisi sama dihitung satu kelompok. Nomor telepon dan email disamarkan.</div>

@if (count($laporan['artikelTeratas']))
<h2>4. Artikel yang paling sering dipakai AI</h2>
<table>
    <tr><th>Artikel</th><th class="r">Dikutip</th></tr>
    @foreach ($laporan['artikelTeratas'] as $a)
        <tr><td>{{ $a['judul'] }}</td><td class="r">{{ $a['jumlah'] }}×</td></tr>
    @endforeach
</table>
@endif

<h2>5. Demografi prospek</h2>
@if ($d['total'] === 0)
    <div class="muted">Belum ada prospek pada periode ini.</div>
@else
    <div class="muted" style="margin-bottom:6px">{{ $d['total'] }} prospek. "Belum diketahui" berarti datanya belum terisi di kontak.</div>
    <div class="kolom">{!! $tabelBatang('Jenjang', $d['jenjang']) !!}</div>
    <div class="kolom" style="margin-left:1%">{!! $tabelBatang('Kelas', array_map(fn ($b) => ['label' => $b['label'] === 'Belum diketahui' ? $b['label'] : 'Kelas ' . $b['label']] + $b, $d['kelas'])) !!}</div>
    <div class="kolom">{!! $tabelBatang('Mata pelajaran', $d['mapel']) !!}</div>
    <div class="kolom" style="margin-left:1%">{!! $tabelBatang('Kota', $d['kota']) !!}</div>
    <div class="kolom">{!! $tabelBatang('Sumber', $d['sumber']) !!}</div>
    <div class="kolom" style="margin-left:1%">{!! $tabelBatang('Prioritas (skor)', $d['skor']) !!}</div>

    <table style="margin-top:8px">
        <tr><th colspan="6">Tahap prospek (funnel)</th></tr>
        <tr class="ringkas">
            @foreach ($d['tahap'] as $t)
                <td><div class="n">{{ $t['jumlah'] }}</div>{{ $t['label'] }}<br><span class="muted">{{ $t['persen'] }}%</span></td>
            @endforeach
        </tr>
    </table>
@endif

<div class="kaki">Laporan SAPA · dibuat otomatis dari data pesan dan prospek · rahasia, untuk internal Bimbel Asentra</div>
</body>
</html>
