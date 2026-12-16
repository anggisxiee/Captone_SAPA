
@extends('layouts.app')
@section('title', 'Dasbor')
@section('subtitle', 'Ringkasan percakapan, balasan AI, dan prospek')
@section('bodyClass', 'bg-gray-50')

@section('actions')
    <select class="field w-auto !py-2 border-gray-200">
        <option>Semua nomor</option>
        <option>Admin Asentra</option>
        <option>Sales Asentra</option>
    </select>
    <select class="field w-auto !py-2 border-gray-200">
        <option>30 hari</option>
        <option>7 hari</option>
        <option>Hari ini</option>
    </select>
@endsection

@section('content')
@php
    $stats = [
        ['Percakapan masuk', '128', '+12% dari periode lalu'],
        ['Rata-rata waktu balas pertama', '1 mnt 42 dtk', 'Turun 18%'],
        ['Belum dibalas', '3', 'Perlu tindak lanjut'],
        ['Prospek baru', '9', 'Konversi mendaftar 7%'],
    ];

    $hari = [
        'Sen' => 45, 'Sel' => 70, 'Rab' => 55,
        'Kam' => 100, 'Jum' => 75, 'Sab' => 30, 'Min' => 20
    ];

    $nomor = [
        ['Admin Asentra', '0812-xxxx-1001', 84, 142, 2, '1 mnt 15 dtk'],
        ['Sales Asentra', '0812-xxxx-1002', 44, 86, 1, '2 mnt 24 dtk'],
    ];

    $prospek = [
        ['Rina Kusuma', 'Paket SNBT Intensif', 78],
        ['Bapak Hendra', 'Jadwal dan biaya', 74],
        ['Sinta', 'Program asesmen 2026', 68],
        ['Agus Wibowo', 'Promo cicilan', 62]
    ];
@endphp

{{-- Statistik--}}
<div class="grid grid-cols-4 gap-4 mb-4">
    @foreach ($stats as [$label, $nilai, $ket])
        <div class="card-lime">
            <div class="text-sm font-medium text-ink/70">{{ $label }}</div>
            <div class="text-3xl font-bold tracking-tight mt-2">{{ $nilai }}</div>
            <div class="inline-flex mt-3 rounded-full bg-white/60 px-2.5 py-1 text-xs font-semibold text-brand-900">{{ $ket }}</div>
        </div>
    @endforeach
</div>

{{-- Grafik dan Status penanganan--}}
<div class="grid grid-cols-3 gap-4 mb-4">
    <div class="card col-span-2 border-transparent shadow-[0_1px_2px_rgba(16,24,40,0.05)]">
        <div class="text-base font-semibold mb-4">Percakapan per hari</div>

        <div class="relative h-40">
            {{-- Garis bantu --}}
            <div class="absolute inset-x-0 top-2 bottom-6 flex flex-col justify-between pointer-events-none">
                @foreach ([0, 1, 2, 3] as $g)
                    <div class="border-t border-dashed border-gray-200"></div>
                @endforeach
            </div>

            <div class="relative flex h-full">
                @foreach ($hari as $h => $v)
                    <div class="flex-1 flex flex-col items-center h-full">
                        <div class="flex-1 min-h-0 w-full pt-2 flex items-end justify-center">
                            <div class="w-9 rounded-t-xl rounded-b-md {{ $h === 'Kam' ? 'bg-brand-400' : 'bg-brand-300' }}" style="height: {{ $v }}%"></div>
                        </div>

                        <span class="h-6 text-xs leading-6 {{ $h === 'Kam' ? 'font-semibold text-ink' : 'text-gray-500' }}">{{ $h }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="text-xs text-gray-500 mt-2">
            Puncak: Kamis, 42 pesan, pukul 13.00–15.30 WIB
        </div>
    </div>

    <div class="card-dark flex flex-col">
        <div class="text-base font-semibold">Dibalas AI dan agen</div>

        <div class="flex gap-8 mt-5">
            <div>
                <div class="text-4xl font-bold text-brand-400">74%</div>
                <div class="text-sm text-white/70 mt-1">Dibalas AI</div>
            </div>

            <div>
                <div class="text-4xl font-bold">26%</div>
                <div class="text-sm text-white/70 mt-1">Diambil agen</div>
            </div>
        </div>

        <div class="mt-6 h-2 rounded-full bg-white/15 overflow-hidden">
            <div class="h-full rounded-full bg-brand-400" style="width: 74%"></div>
        </div>

        <p class="text-sm text-white/70 mt-3 leading-relaxed">
            95 percakapan dijawab AI, 33 dieskalasi ke agen.
        </p>
    </div>
</div>

{{-- Tabel dan Prospek--}}
<div class="grid grid-cols-3 gap-4">
    <div class="card col-span-2 border-transparent shadow-[0_1px_2px_rgba(16,24,40,0.05)]">
        <div class="text-base font-semibold mb-3">
            Kinerja per nomor WhatsApp
        </div>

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
                @foreach ($nomor as [$nama, $no, $masuk, $keluar, $pending, $balas])
                    <tr>
                        <td class="td border-gray-100">
                            <div class="font-semibold">{{ $nama }}</div>
                            <div class="text-xs text-gray-500">{{ $no }}</div>
                        </td>

                        <td class="td border-gray-100">
                            <span class="badge b-green">Tersambung</span>
                        </td>

                        <td class="td border-gray-100">{{ $masuk }}</td>
                        <td class="td border-gray-100">{{ $keluar }}</td>
                        <td class="td border-gray-100">{{ $pending }}</td>
                        <td class="td border-gray-100">{{ $balas }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card border-transparent shadow-[0_1px_2px_rgba(16,24,40,0.05)]">
        <div class="text-base font-semibold mb-2">Prospek prioritas</div>

        @foreach ($prospek as [$nama, $ket, $skor])
            <div class="flex items-center justify-between py-3 border-t border-gray-100 first:border-0 gap-2">
                <div class="min-w-0">
                    <div class="text-sm font-semibold">{{ $nama }}</div>
                    <div class="text-xs text-gray-500">{{ $ket }}</div>
                </div>

                <span class="badge {{ $skor >= 70 ? 'b-green' : 'b-amber' }} whitespace-nowrap">
                    Skor {{ $skor }}
                </span>
            </div>
        @endforeach
    </div>
</div>
@endsection
