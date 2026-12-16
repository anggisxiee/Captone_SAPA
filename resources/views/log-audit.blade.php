@extends('layouts.app')
@section('title', 'Log Audit')
@section('subtitle', 'Jejak perubahan oleh pengguna, AI, dan sistem')

@section('actions')
    <a href="{{ route('log-audit.ekspor', array_filter($filter)) }}" class="btn btn-outline">Ekspor CSV</a>
@endsection

@section('content')
@php
    $baris = $log->getCollection()->map(function ($l) use ($modul) {
        $detail = $l->detail ?? [];
        $keterangan = $detail['keterangan'] ?? null;
        unset($detail['keterangan'], $detail['pelaku_nama']);

        return [
            'id' => $l->id,
            'tanggal' => $l->created_at?->translatedFormat('d M Y'),
            'waktu' => $l->created_at?->format('H:i:s'),
            'pelaku' => $l->pengguna?->name ?? ($l->detail['pelaku_nama'] ?? null) ?? 'Sistem / AI',
            'aksi' => $l->aksi,
            'ringkas' => $keterangan ?? '-',
            'modul' => $modul[$l->entitas] ?? ($l->entitas ?? '-'),
            'entitas_id' => $l->entitas_id ?? '-',
            'ip' => $l->alamat_ip ?? '-',
            'tambahan' => collect($detail)->map(fn ($v, $k) => [
                'kunci' => str_replace('_', ' ', $k),
                'nilai' => is_scalar($v) || $v === null ? (is_bool($v) ? ($v ? 'ya' : 'tidak') : (string) $v) : json_encode($v, JSON_UNESCAPED_UNICODE),
            ])->values(),
        ];
    })->values();
@endphp

<div x-data='{ sel: @json($baris->first()) }' class="flex gap-4">
    <div class="flex-1 min-w-0">
        <div class="grid grid-cols-3 gap-4 mb-4">
            <div class="card-lime">
                <div class="text-xs font-medium text-ink/70">Log hari ini</div>
                <div class="text-3xl font-bold tracking-tight mt-1.5">{{ $ringkasan['hari_ini'] }}</div>
                <div class="text-xs font-medium text-ink/70 mt-1">
                    @if ($ringkasan['selisih'] === null) Belum ada pembanding kemarin
                    @else {{ $ringkasan['selisih'] >= 0 ? '+' : '' }}{{ $ringkasan['selisih'] }}% dari kemarin @endif
                </div>
            </div>
            <div class="card-lime">
                <div class="text-xs font-medium text-ink/70">Aksi pengguna</div>
                <div class="text-3xl font-bold tracking-tight mt-1.5">{{ $ringkasan['pengguna'] }}</div>
                <div class="text-xs font-medium text-ink/70 mt-1">Dilakukan staf hari ini</div>
            </div>
            <div class="card-lime">
                <div class="text-xs font-medium text-ink/70">Aksi AI dan sistem</div>
                <div class="text-3xl font-bold tracking-tight mt-1.5">{{ $ringkasan['sistem'] }}</div>
                <div class="text-xs font-medium text-ink/70 mt-1">Otomatis hari ini</div>
            </div>
        </div>

        <form method="GET" action="{{ route('log-audit') }}" class="flex gap-2 mb-3">
            <input class="field" name="q" value="{{ $filter['q'] }}" placeholder="Cari aksi, ringkasan, atau pelaku">
            <select class="field w-auto" name="pelaku" onchange="this.form.submit()">
                <option value="">Semua pelaku</option>
                <option value="sistem" @selected($filter['pelaku'] === 'sistem')>Sistem / AI</option>
                @foreach ($daftarPelaku as $p)
                    <option value="{{ $p->id }}" @selected($filter['pelaku'] === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select class="field w-auto" name="aksi" onchange="this.form.submit()">
                <option value="">Semua aksi</option>
                @foreach ($daftarAksi as $a)
                    <option value="{{ $a }}" @selected($filter['aksi'] === $a)>{{ $a }}</option>
                @endforeach
            </select>
            <select class="field w-auto" name="rentang" onchange="this.form.submit()">
                @foreach ($rentang as $kunci => $nama)
                    <option value="{{ $kunci }}" @selected($filter['rentang'] === $kunci)>{{ $nama }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Cari</button>
        </form>

        <div class="card p-0 overflow-hidden">
            <table class="w-full">
                <thead class="bg-slate-50"><tr><th class="th">Waktu</th><th class="th">Pelaku</th><th class="th">Aksi</th><th class="th">Ringkasan</th></tr></thead>
                <tbody>
                @forelse ($baris as $l)
                    <tr @click='sel = @json($l)' class="cursor-pointer hover:bg-slate-50">
                        <td class="td whitespace-nowrap"><div>{{ $l['waktu'] }}</div><div class="text-2xs text-slate-400">{{ $l['tanggal'] }}</div></td>
                        <td class="td">{{ $l['pelaku'] }}</td>
                        <td class="td">{{ $l['aksi'] }}</td>
                        <td class="td text-slate-600">{{ \Illuminate\Support\Str::limit($l['ringkas'], 90) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="td text-center !py-8 text-slate-400">Tidak ada catatan yang cocok dengan filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between mt-3 text-xs text-slate-400">
            <span>
                @if ($log->total() > 0) Menampilkan {{ $log->firstItem() }}–{{ $log->lastItem() }} dari {{ $log->total() }} catatan @else 0 catatan @endif
                · Log tidak dapat diubah atau dihapus.
            </span>
            <div class="flex gap-2">
                @if ($log->onFirstPage())<span class="btn btn-outline opacity-40">Sebelumnya</span>@else<a class="btn btn-outline" href="{{ $log->previousPageUrl() }}">Sebelumnya</a>@endif
                @if ($log->hasMorePages())<a class="btn btn-outline" href="{{ $log->nextPageUrl() }}">Berikutnya</a>@else<span class="btn btn-outline opacity-40">Berikutnya</span>@endif
            </div>
        </div>
    </div>

    <aside class="w-72 shrink-0 card self-start space-y-3" x-show="sel">
        <div class="font-semibold">Detail log #<span x-text="sel?.id"></span></div>
        <div class="text-xs space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">Waktu</span><span x-text="sel?.tanggal + ' ' + sel?.waktu + ' WIB'"></span></div>
            <div class="flex justify-between"><span class="text-slate-500">Pelaku</span><span x-text="sel?.pelaku"></span></div>
            <div class="flex justify-between"><span class="text-slate-500">Aksi</span><span x-text="sel?.aksi"></span></div>
            <div class="flex justify-between"><span class="text-slate-500">Modul</span><span x-text="sel?.modul"></span></div>
            <div class="flex justify-between"><span class="text-slate-500">ID objek</span><span x-text="sel?.entitas_id"></span></div>
            <div class="flex justify-between"><span class="text-slate-500">Alamat IP</span><span x-text="sel?.ip"></span></div>
        </div>
        <div class="font-semibold text-xs">Keterangan</div>
        <p class="text-xs text-slate-600" x-text="sel?.ringkas"></p>
        <template x-if="sel && sel.tambahan.length">
            <div class="space-y-1">
                <div class="font-semibold text-xs">Rincian</div>
                <template x-for="t in sel.tambahan" :key="t.kunci">
                    <div class="rounded-xl bg-slate-50 p-2 text-xs"><div class="text-slate-500 capitalize" x-text="t.kunci"></div><b class="break-words" x-text="t.nilai"></b></div>
                </template>
            </div>
        </template>
    </aside>
</div>
@endsection
