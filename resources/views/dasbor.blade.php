@extends('layouts.app')
@section('title', 'Dasbor')
@section('subtitle', 'Ringkasan pesan, balasan AI, dan prospek')
@section('bodyClass', 'bg-gray-50')

@section('actions')
    <form method="GET" action="{{ route('dasbor') }}" class="flex gap-2">
        <select name="nomor" class="field w-auto !py-2 border-gray-200" onchange="this.form.submit()">
            <option value="">Semua nomor</option>
            @foreach ($daftarNomor as $n)
                <option value="{{ $n->id }}" @selected((string) $nomorDipilih === (string) $n->id)>{{ $n->label }}</option>
            @endforeach
        </select>
        <select name="rentang" class="field w-auto !py-2 border-gray-200" onchange="this.form.submit()">
            @foreach ($rentang as $k => $nama)
                <option value="{{ $k }}" @selected($kunciRentang === $k)>{{ $nama }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('content')
@php
    $durasi = function (?int $detik) {
        if ($detik === null) return '-';
        if ($detik < 60) return $detik . ' dtk';
        $m = intdiv($detik, 60);
        if ($m >= 60) return intdiv($m, 60) . ' jam ' . ($m % 60) . ' mnt';
        return $m . ' mnt ' . ($detik % 60) . ' dtk';
    };
    $tanda = fn (?int $p) => $p === null ? null : (($p >= 0 ? '+' : '') . $p . '%');

    $kartu = [
        ['Pesan masuk', number_format($stats['masuk'], 0, ',', '.'), $stats['selisihMasuk'] === null ? 'Belum ada pembanding' : $tanda($stats['selisihMasuk']) . ' dari periode lalu'],
        ['Rata-rata waktu balas pertama', $durasi($stats['waktuBalas']), $stats['selisihWaktuBalas'] === null ? 'Belum ada pembanding' : ($stats['selisihWaktuBalas'] <= 0 ? 'Lebih cepat ' : 'Lebih lambat ') . abs($stats['selisihWaktuBalas']) . '%'],
        ['Belum dibalas', $stats['belumDibalas'], $stats['belumDibalas'] > 0 ? 'Perlu tindak lanjut' : 'Semua sudah dibalas'],
        ['Prospek baru', $stats['prospekBaru'], $stats['konversiPersen'] === null ? 'Belum ada pendaftar' : 'Konversi mendaftar ' . $stats['konversiPersen'] . '%'],
    ];
    $hariPendek = ['Mon'=>'Sen','Tue'=>'Sel','Wed'=>'Rab','Thu'=>'Kam','Fri'=>'Jum','Sat'=>'Sab','Sun'=>'Min'];
    $banyak = $grafik->count() > 7;
@endphp

{{-- Statistik --}}
<div class="grid grid-cols-4 gap-4 mb-4">
    @foreach ($kartu as [$label, $nilai, $ket])
        <div class="card-lime">
            <div class="text-sm font-medium text-ink/70">{{ $label }}</div>
            <div class="text-3xl font-bold tracking-tight mt-2">{{ $nilai }}</div>
            <div class="inline-flex mt-3 rounded-full bg-white/60 px-2.5 py-1 text-xs font-semibold text-brand-900">{{ $ket }}</div>
        </div>
    @endforeach
</div>

{{-- Grafik dan status penanganan --}}
<div class="grid grid-cols-3 gap-4 mb-4">
    <div class="card col-span-2 border-transparent shadow-[0_1px_2px_rgba(16,24,40,0.05)]">
        <div class="text-base font-semibold mb-4">Pesan masuk per hari</div>

        <div class="relative h-40">
            <div class="absolute inset-x-0 top-2 bottom-6 flex flex-col justify-between pointer-events-none">
                @foreach ([0, 1, 2, 3] as $g)
                    <div class="border-t border-dashed border-gray-200"></div>
                @endforeach
            </div>

            <div class="relative flex h-full">
                @foreach ($grafik as $i => $g)
                    @php $puncakBatang = $puncak && $g['nilai'] === $grafik->max('nilai') && $g['nilai'] > 0; @endphp
                    <div class="flex-1 flex flex-col items-center h-full" title="{{ $g['tanggal']->translatedFormat('d M Y') }}: {{ $g['nilai'] }} pesan">
                        <div class="flex-1 min-h-0 w-full pt-2 flex items-end justify-center">
                            <div class="{{ $banyak ? 'w-2' : 'w-9' }} rounded-t-xl rounded-b-md {{ $puncakBatang ? 'bg-brand-400' : 'bg-brand-300' }}" style="height: {{ max(2, round($g['nilai'] / $grafikMaks * 100)) }}%"></div>
                        </div>
                        <span class="h-6 text-xs leading-6 {{ $puncakBatang ? 'font-semibold text-ink' : 'text-gray-500' }}">
                            @if (!$banyak){{ $hariPendek[$g['tanggal']->format('D')] }}@elseif ($i % 5 === 0){{ $g['tanggal']->format('d/m') }}@endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="text-xs text-gray-500 mt-2">
            @if ($puncak)
                Puncak: {{ $puncak['hari'] }}, {{ $puncak['nilai'] }} pesan{{ $puncak['jam'] ? ', paling ramai pukul ' . $puncak['jam'] . ' WIB' : '' }}
            @else
                Belum ada pesan masuk pada periode ini.
            @endif
        </div>
    </div>

    <div class="card-dark flex flex-col">
        <div class="text-base font-semibold">Dibalas AI dan agen</div>

        @if ($balasan['persenAi'] === null)
            <p class="text-sm text-white/70 mt-5 leading-relaxed">Belum ada balasan terkirim pada periode ini.</p>
        @else
            <div class="flex gap-8 mt-5">
                <div>
                    <div class="text-4xl font-bold text-brand-400">{{ $balasan['persenAi'] }}%</div>
                    <div class="text-sm text-white/70 mt-1">Dibalas AI</div>
                </div>
                <div>
                    <div class="text-4xl font-bold">{{ 100 - $balasan['persenAi'] }}%</div>
                    <div class="text-sm text-white/70 mt-1">Dibalas agen</div>
                </div>
            </div>

            <div class="mt-6 h-2 rounded-full bg-white/15 overflow-hidden">
                <div class="h-full rounded-full bg-brand-400" style="width: {{ $balasan['persenAi'] }}%"></div>
            </div>

            <p class="text-sm text-white/70 mt-3 leading-relaxed">
                {{ $balasan['ai'] }} balasan dari AI, {{ $balasan['manusia'] }} dari agen.
                {{ $eskalasi }} percakapan sedang ditangani agen.
            </p>
        @endif
    </div>
</div>

{{-- Tabel dan prospek --}}
<div class="grid grid-cols-3 gap-4">
    <div class="card col-span-2 border-transparent shadow-[0_1px_2px_rgba(16,24,40,0.05)]">
        <div class="text-base font-semibold mb-3">Kinerja per nomor WhatsApp</div>

        <table class="w-full">
            <thead>
                <tr>
                    <th class="th text-gray-500">Nomor</th>
                    <th class="th text-gray-500">Status</th>
                    <th class="th text-gray-500">Masuk</th>
                    <th class="th text-gray-500">Keluar</th>
                    <th class="th text-gray-500">Pending</th>
                    <th class="th text-gray-500">Rata-rata balas</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($perNomor as $r)
                    <tr>
                        <td class="td border-gray-100">
                            <div class="font-semibold">{{ $r['nomor']->label }}</div>
                            <div class="text-xs text-gray-500">{{ substr($r['nomor']->nomor, 0, 5) }}-xxxx-{{ substr($r['nomor']->nomor, -4) }}</div>
                        </td>
                        <td class="td border-gray-100">
                            <span class="badge {{ $r['nomor']->status_sesi === 'Tersambung' ? 'b-green' : 'b-amber' }}">{{ $r['nomor']->status_sesi }}</span>
                        </td>
                        <td class="td border-gray-100">{{ $r['masuk'] }}</td>
                        <td class="td border-gray-100">{{ $r['keluar'] }}</td>
                        <td class="td border-gray-100">{{ $r['pending'] }}</td>
                        <td class="td border-gray-100">{{ $durasi($r['balas']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center !py-6 text-slate-400">Belum ada nomor WhatsApp yang dapat Anda lihat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card border-transparent shadow-[0_1px_2px_rgba(16,24,40,0.05)]">
        <div class="flex items-center justify-between mb-2">
            <div class="text-base font-semibold">Prospek prioritas</div>
            <a href="{{ route('prospek') }}" class="text-xs text-brand-700 font-semibold">Lihat semua</a>
        </div>

        @forelse ($prospekPrioritas as $p)
            <div class="flex items-center justify-between py-3 border-t border-gray-100 first:border-0 gap-2">
                <div class="min-w-0">
                    <div class="text-sm font-semibold truncate">{{ $p->kontak?->nama ?: $p->kontak?->nomor_telepon }}</div>
                    <div class="text-xs text-gray-500 truncate">{{ $p->program ?: 'Program belum diketahui' }}</div>
                </div>
                <span class="badge {{ $p->skor >= 70 ? 'b-green' : ($p->skor >= 40 ? 'b-amber' : 'b-red') }} whitespace-nowrap">Skor {{ $p->skor }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500 py-3">Belum ada prospek aktif.</p>
        @endforelse
    </div>
</div>
@endsection
