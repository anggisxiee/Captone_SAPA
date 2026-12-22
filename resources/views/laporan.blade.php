@extends('layouts.app')
@section('title', 'Laporan')
@section('subtitle', 'Pertanyaan terbanyak, kata kunci terpanas, dan demografi prospek')

@section('actions')
    <form method="GET" action="{{ route('laporan') }}" class="flex gap-2">
        <select name="nomor" class="field w-auto" onchange="this.form.submit()">
            <option value="">Semua nomor</option>
            @foreach ($daftarNomor as $n)
                <option value="{{ $n->id }}" @selected($nomorDipilih === $n->id)>{{ $n->label }}</option>
            @endforeach
        </select>
        <select name="rentang" class="field w-auto" onchange="this.form.submit()">
            @foreach ($namaRentang as $k => $nama)
                <option value="{{ $k }}" @selected($laporan['rentang'] === $k)>{{ $nama }}</option>
            @endforeach
        </select>
        <a href="{{ route('laporan.pdf', array_filter(['rentang' => $laporan['rentang'], 'nomor' => $nomorDipilih])) }}" class="btn btn-primary">Unduh PDF</a>
    </form>
@endsection

@section('content')
@php
    $selisih = fn (?int $p) => !$laporan['adaPembanding'] ? '' : ($p === null ? 'baru' : (($p >= 0 ? '+' : '') . $p . '%'));
    $warnaSelisih = fn (?int $p) => $p === null ? 'text-gray-400' : ($p >= 0 ? 'text-brand-700' : 'text-red-500');
    $d = $laporan['demografi'];

    // Batang horizontal sederhana: label, nilai, lebar relatif terhadap yang terbesar.
    $batang = function (array $baris, string $kunciNilai = 'jumlah') {
        $maks = max(1, collect($baris)->max($kunciNilai) ?? 1);
        return collect($baris)->map(fn ($b) => $b + ['lebar' => max(3, (int) round($b[$kunciNilai] / $maks * 100))])->all();
    };
@endphp

<div class="text-xs text-gray-500 mb-4">
    Periode: {{ $namaRentang[$laporan['rentang']] }}
    @if ($laporan['mulai']) ({{ $laporan['mulai']->translatedFormat('d M Y') }} – {{ $laporan['sampai']->translatedFormat('d M Y') }}) @endif
    · {{ number_format($laporan['jumlahPesan'], 0, ',', '.') }} pesan pelanggan dianalisis
</div>

{{-- Pertanyaan terbanyak --}}
<div class="grid grid-cols-3 gap-4 mb-4">
    <div class="card col-span-2">
        <div class="text-base font-semibold mb-1">Topik pertanyaan terbanyak</div>
        <div class="text-xs text-gray-500 mb-4">Pesan pelanggan dikelompokkan menurut maksudnya. Persentase dari seluruh pesan pada periode ini.</div>

        @forelse ($batang($laporan['topik']) as $t)
            <div class="mb-3">
                <div class="flex justify-between text-sm mb-1">
                    <span class="font-medium">{{ $t['label'] }}</span>
                    <span class="text-gray-500">{{ $t['jumlah'] }} pesan · {{ $t['persen'] }}%
                        <span class="{{ $warnaSelisih($t['selisih']) }} font-semibold ml-1">{{ $selisih($t['selisih']) }}</span></span>
                </div>
                <div class="h-2.5 rounded-full bg-gray-100"><div class="h-full rounded-full bg-brand-400" style="width: {{ $t['lebar'] }}%"></div></div>
            </div>
        @empty
            <p class="text-sm text-gray-500">Belum ada pesan pelanggan pada periode ini.</p>
        @endforelse
    </div>

    <div class="card-dark">
        <div class="text-base font-semibold">Hot keyword</div>
        <div class="text-xs text-white/60 mt-1 mb-3">Kata yang paling sering muncul di pesan pelanggan.</div>
        @forelse ($laporan['kataKunci'] as $i => $k)
            <div class="flex items-center justify-between py-1.5 border-t border-white/10 first:border-0 text-sm">
                <span><span class="text-white/40 w-5 inline-block">{{ $i + 1 }}</span>{{ $k['kata'] }}</span>
                <span class="text-white/70">{{ $k['jumlah'] }}
                    <span class="{{ $k['selisih'] === null ? 'text-white/40' : ($k['selisih'] >= 0 ? 'text-brand-400' : 'text-red-300') }} text-xs font-semibold ml-1">{{ $selisih($k['selisih']) }}</span></span>
            </div>
        @empty
            <p class="text-sm text-white/70">Belum ada data.</p>
        @endforelse
    </div>
</div>

<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="card col-span-2">
        <div class="text-base font-semibold mb-3">Pertanyaan yang paling sering diajukan</div>
        <table class="w-full">
            <thead><tr><th class="th text-gray-500">Pertanyaan</th><th class="th text-gray-500">Topik</th><th class="th text-gray-500 text-right">Kali</th></tr></thead>
            <tbody>
            @forelse ($laporan['pertanyaanTeratas'] as $p)
                <tr><td class="td border-gray-100">{{ $p['teks'] }}</td><td class="td border-gray-100 text-gray-500">{{ $p['topik'] }}</td><td class="td border-gray-100 text-right font-semibold">{{ $p['jumlah'] }}</td></tr>
            @empty
                <tr><td colspan="3" class="td text-center !py-6 text-slate-400">Belum ada pertanyaan pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="text-xs text-gray-400 mt-2">Pertanyaan dengan isi sama dihitung satu kelompok. Nomor telepon dan email disamarkan.</div>
    </div>

    <div class="card">
        <div class="text-base font-semibold mb-3">Artikel paling sering dipakai AI</div>
        @forelse ($laporan['artikelTeratas'] as $a)
            <div class="flex items-center justify-between gap-2 py-2 border-t border-gray-100 first:border-0 text-sm">
                <span class="min-w-0 truncate" title="{{ $a['judul'] }}">{{ $a['judul'] }}</span>
                <span class="badge b-green whitespace-nowrap">{{ $a['jumlah'] }}×</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Belum ada jawaban AI yang mengutip artikel.</p>
        @endforelse
    </div>
</div>

{{-- Demografi prospek --}}
<div class="text-lg font-semibold mb-1">Demografi prospek</div>
<div class="text-xs text-gray-500 mb-4">
    {{ $d['total'] }} prospek pada periode ini
    @if ($d['konversi'] !== null) · {{ $d['konversi'] }}% sudah mendaftar @endif
    · "Belum diketahui" berarti datanya belum terisi di kontak.
</div>

@if ($d['total'] === 0)
    <div class="card text-sm text-gray-500">Belum ada prospek pada periode ini.</div>
@else
    <div class="grid grid-cols-3 gap-4 mb-4">
        @foreach ([['Jenjang', $d['jenjang']], ['Kelas', $d['kelas']], ['Mata pelajaran', $d['mapel']]] as [$judul, $data])
            <div class="card">
                <div class="text-base font-semibold mb-3">{{ $judul }}</div>
                @foreach ($batang(array_slice($data, 0, 8)) as $b)
                    <div class="mb-2.5">
                        <div class="flex justify-between text-sm mb-1"><span>{{ $judul === 'Kelas' && $b['label'] !== 'Belum diketahui' ? 'Kelas ' . $b['label'] : $b['label'] }}</span><span class="text-gray-500">{{ $b['jumlah'] }} · {{ $b['persen'] }}%</span></div>
                        <div class="h-2 rounded-full bg-gray-100"><div class="h-full rounded-full {{ $b['label'] === 'Belum diketahui' ? 'bg-gray-300' : 'bg-brand-400' }}" style="width: {{ $b['lebar'] }}%"></div></div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-4 mb-4">
        @foreach ([['Kota', $d['kota']], ['Sumber', $d['sumber']]] as [$judul, $data])
            <div class="card">
                <div class="text-base font-semibold mb-3">{{ $judul }}</div>
                @foreach ($batang(array_slice($data, 0, 8)) as $b)
                    <div class="mb-2.5">
                        <div class="flex justify-between text-sm mb-1"><span>{{ $b['label'] }}</span><span class="text-gray-500">{{ $b['jumlah'] }} · {{ $b['persen'] }}%</span></div>
                        <div class="h-2 rounded-full bg-gray-100"><div class="h-full rounded-full {{ $b['label'] === 'Belum diketahui' ? 'bg-gray-300' : 'bg-brand-400' }}" style="width: {{ $b['lebar'] }}%"></div></div>
                    </div>
                @endforeach
            </div>
        @endforeach

        <div class="card">
            <div class="text-base font-semibold mb-3">Prioritas (skor)</div>
            @foreach ($batang($d['skor']) as $b)
                <div class="mb-2.5">
                    <div class="flex justify-between text-sm mb-1"><span>{{ $b['label'] }}</span><span class="text-gray-500">{{ $b['jumlah'] }}</span></div>
                    <div class="h-2 rounded-full bg-gray-100"><div class="h-full rounded-full bg-brand-400" style="width: {{ $b['lebar'] }}%"></div></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="text-base font-semibold mb-3">Tahap prospek (funnel)</div>
        <div class="grid grid-cols-6 gap-3">
            @foreach ($d['tahap'] as $t)
                <div class="rounded-xl {{ $t['label'] === 'Daftar' ? 'bg-brand-100' : 'bg-gray-50' }} p-3 text-center">
                    <div class="text-2xl font-bold">{{ $t['jumlah'] }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $t['label'] }} · {{ $t['persen'] }}%</div>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
