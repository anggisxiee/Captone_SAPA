@extends('layouts.app')

@section('title', 'Antrean dan Risiko')
@section('subtitle', 'Pesan keluar, keputusan anti-ban, dan insiden nomor')

@section('actions')
    <span class="text-2xs text-slate-500">
        Data antrean dari database
    </span>
@endsection

@section('content')
<div class="space-y-3 text-sm"
     x-data="{ bukaModalInsiden: {{ $errors->any() ? 'true' : 'false' }} }">

    {{-- Notifikasi Validasi --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-2xs text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Statistik Antrean --}}
    <div>
        <div class="font-semibold text-xs mb-2">
            Statistik antrean pesan
        </div>

        <div class="grid grid-cols-4 gap-3">
            @foreach ($stat as [$l, $v, $k])
                <div class="card-lime !p-4">
                    <div class="text-xs font-medium text-ink/70">
                        {{ $l }}
                    </div>
                    <div class="text-2xl font-bold tracking-tight mt-1.5">
                        {{ $v }}
                    </div>
                    <div class="text-xs font-medium text-ink/70 mt-1">
                        {{ $k }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Statistik Insiden Risiko --}}
    <div>
        <div class="font-semibold text-xs mb-2">
            Statistik insiden risiko
        </div>

        <div class="grid grid-cols-4 gap-3">
            @foreach ($statInsiden as [$l, $v])
                <div class="card-dark !p-4">
                    <div class="text-xs font-medium text-white/70">
                        {{ $l }}
                    </div>
                    <div class="text-2xl font-bold tracking-tight text-brand-400 mt-1.5">
                        {{ $v }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Antrean Pesan --}}
    <div class="card !p-4">
        <div class="font-semibold text-xs mb-2">
            Antrean pesan keluar
        </div>

        <div class="overflow-x-auto">
            <table class="w-full table-fixed">
                <colgroup>
                    <col style="width: 9%">
                    <col style="width: 10%">
                    <col style="width: 11%">
                    <col style="width: 23%">
                    <col style="width: 8%">
                    <col style="width: 12%">
                    <col style="width: 7%">
                    <col style="width: 20%">
                </colgroup>

                <thead class="bg-slate-50">
                    <tr>
                        @foreach ([
                            'Jadwal',
                            'Pengirim',
                            'Penerima',
                            'Cuplikan pesan',
                            'Skor',
                            'Keputusan',
                            'Coba',
                            'Ubah status'
                        ] as $h)
                            <th class="th">
                                {{ $h }}
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @forelse ($antrean as $item)
                        <tr>
                            <td class="td break-words td-sm">
                                {{ $item['jam'] }}
                            </td>

                            <td class="td break-words td-sm">
                                {{ $item['pengirim'] }}
                            </td>

                            <td class="td break-words td-sm">
                                {{ $item['penerima'] }}
                            </td>

                            <td class="td text-slate-600 break-words td-sm">
                                {{ $item['isi'] }}
                            </td>

                            <td class="td td-sm">
                                {{ $item['skor'] }} / 100
                            </td>

                            <td class="td td-sm">
                                <span class="badge {{ $item['warna'] }}">
                                    {{ $item['keputusan'] }}
                                </span>
                            </td>

                            <td class="td td-sm">
                                {{ $item['coba'] }}
                            </td>

                            <td class="td td-sm">
                                @if ($item['keputusan'] === 'Terkirim')
                                <span class="text-slate-500">Sudah terkirim</span>
                                @else
                                <form
                                    action="{{ route('antrean-risiko.status', $item['id']) }}"
                                    method="POST"
                                    class="flex flex-col gap-1"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <select
                                        name="keputusan"
                                        class="field w-full field-sm"
                                        required
                                    >
                                        @foreach ([
                                            'Kirim',
                                            'Ditunda',
                                            'Ditahan',
                                            'Gagal'
                                        ] as $status)
                                            <option
                                                value="{{ $status }}"
                                                @selected($item['keputusan'] === $status)
                                            >
                                                {{ $status }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <button
                                        type="submit"
                                        class="btn btn-primary w-full btn-xs"
                                    >
                                        Simpan
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"
                                class="td text-center !py-6 text-slate-400">
                                Belum ada pesan dalam antrean.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pusat Risiko --}}
    <div class="card !p-4">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <div class="font-semibold text-xs">
                    Pusat risiko
                </div>
                <div class="text-2xs text-slate-400 mt-1">
                    Pemantauan insiden, tingkat risiko, dan penanganan keamanan.
                </div>
            </div>

            <button
                type="button"
                @click="bukaModalInsiden = true"
                class="btn btn-primary whitespace-nowrap btn-sm"
            >
                + Tambah Insiden
            </button>
        </div>

        {{-- Tabel Pusat Risiko --}}
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach ([
                            'Waktu',
                            'Nomor WhatsApp',
                            'Jenis Insiden',
                            'Tingkat Risiko',
                            'Deskripsi',
                            'Status',
                            'Aksi'
                        ] as $h)
                            <th class="th">
                                {{ $h }}
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @forelse ($insiden as $item)
                        <tr>
                            <td class="td td-sm">
                                {{ $item->terjadi_pada?->format('d/m/Y H:i') ?? '-' }}
                            </td>

                            <td class="td td-sm">
                                {{ $item->nomorWhatsapp?->label ?? 'Tidak ditentukan' }}
                            </td>

                            <td class="td td-sm">
                                {{ $item->jenis_insiden }}
                            </td>

                            <td class="td td-sm">
                                @php
                                    $warnaRisiko = match ($item->tingkat_risiko) {
                                        'Rendah' => 'b-green',
                                        'Sedang' => 'b-amber',
                                        'Tinggi', 'Kritis' => 'b-red',
                                        default => 'b-amber',
                                    };
                                @endphp

                                <span class="badge {{ $warnaRisiko }}">
                                    {{ $item->tingkat_risiko }}
                                </span>
                            </td>

                            <td class="td text-slate-600 td-sm">
                                {{ $item->deskripsi }}
                            </td>

                            <td class="td td-sm">
                                {{ $item->status }}
                            </td>

                            <td class="td td-sm">
                                <div class="flex flex-col gap-1">

                                    {{-- Ubah Status --}}
                                    <form
                                        action="{{ route('pusat-risiko.status', $item->id) }}"
                                        method="POST"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <select
                                            name="status"
                                            class="field w-full field-sm"
                                            onchange="this.form.submit()"
                                        >
                                            @foreach ([
                                                'Terbuka',
                                                'Ditangani',
                                                'Selesai'
                                            ] as $status)
                                                <option
                                                    value="{{ $status }}"
                                                    @selected($item->status === $status)
                                                >
                                                    {{ $status }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>

                                    {{-- Hapus Insiden --}}
                                    <form
                                        action="{{ route('pusat-risiko.destroy', $item->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus insiden ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-outline w-full btn-xs"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"
                                class="td text-center !py-6 text-slate-400">
                                Belum ada insiden risiko.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Kesehatan Nomor WhatsApp --}}
    <div class="card !p-4">
        <div class="flex items-center justify-between mb-3">
            <div>
                <div class="font-semibold text-xs">
                    Kesehatan Nomor WhatsApp
                </div>
                <div class="text-2xs text-slate-400 mt-1">
                    Pemantauan performa dan risiko setiap nomor WhatsApp.
                </div>
            </div>

            <span class="text-2xs text-slate-500">
                {{ $kesehatanNomor->count() }} Nomor
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach ([
                            'Nama Nomor',
                            'Nomor WhatsApp',
                            'Status',
                            'Terkirim',
                            'Gagal',
                            'Ditunda',
                            'Ditahan',
                            'Skor Kesehatan',
                            'Kondisi'
                        ] as $h)
                            <th class="th whitespace-nowrap">
                                {{ $h }}
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @forelse ($kesehatanNomor as $nomor)
                        <tr>
                            <td class="td td-sm">
                                {{ $nomor['nama'] }}
                            </td>

                            <td class="td td-sm">
                                {{ $nomor['nomor'] }}
                            </td>

                            <td class="td td-sm">
                                {{ $nomor['status'] }}
                            </td>

                            <td class="td text-brand-700 font-medium td-sm">
                                {{ $nomor['terkirim'] }}
                            </td>

                            <td class="td text-red-600 font-medium td-sm">
                                {{ $nomor['gagal'] }}
                            </td>

                            <td class="td text-amber-600 td-sm">
                                {{ $nomor['ditunda'] }}
                            </td>

                            <td class="td text-red-600 td-sm">
                                {{ $nomor['ditahan'] }}
                            </td>

                            <td class="td td-sm">
                                @if ($nomor['skor_kesehatan'] !== null)
                                    <div class="font-semibold">
                                        {{ $nomor['skor_kesehatan'] }}/100
                                    </div>

                                    <div class="w-20 h-1.5 bg-slate-100 rounded-full mt-1 overflow-hidden">
                                        <div
                                            class="h-full rounded-full
                                            {{ $nomor['skor_kesehatan'] >= 80
                                                ? 'bg-brand-500'
                                                : ($nomor['skor_kesehatan'] >= 50
                                                    ? 'bg-amber-500'
                                                    : 'bg-red-500') }}"
                                            style="width: {{ $nomor['skor_kesehatan'] }}%"
                                        ></div>
                                    </div>
                                @else
                                    <span class="text-slate-400">
                                        Belum ada data
                                    </span>
                                @endif
                            </td>

                            <td class="td td-sm">
                                <span class="badge {{ $nomor['warna'] }}">
                                    {{ $nomor['kategori'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9"
                                class="td text-center !py-6 text-slate-400">
                                Belum ada nomor WhatsApp yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pop-up Tambah Insiden --}}
    <div
        x-cloak
        x-show="bukaModalInsiden"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        @click.self="bukaModalInsiden = false"
        @keydown.escape.window="bukaModalInsiden = false"
    >
        <div
            x-show="bukaModalInsiden"
            x-transition
            class="w-full max-w-lg rounded-2xl bg-white shadow-xl"
            @click.stop
        >
            {{-- Header Pop-up --}}
            <div class="flex items-center justify-between border-b px-4 py-3">
                <div>
                    <div class="font-semibold text-sm">
                        Tambah Insiden Risiko
                    </div>
                    <div class="text-2xs text-slate-400 mt-1">
                        Masukkan informasi insiden yang terjadi.
                    </div>
                </div>

                <button
                    type="button"
                    @click="bukaModalInsiden = false"
                    class="text-slate-400 hover:text-slate-700 text-lg"
                >
                    &times;
                </button>
            </div>

            {{-- Form Tambah Insiden --}}
            <form
                action="{{ route('pusat-risiko.store') }}"
                method="POST"
                class="p-4 space-y-3"
            >
                @csrf

                <div>
                    <label class="block text-2xs font-medium mb-1">
                        Nomor WhatsApp
                    </label>

                    <select
                        name="nomor_whatsapp_id"
                        class="field w-full text-xs"
                    >
                        <option value="">
                            Tidak terkait nomor tertentu
                        </option>

                        @foreach ($nomorWhatsapp as $nomor)
                            <option
                                value="{{ $nomor->id }}"
                                @selected(old('nomor_whatsapp_id') == $nomor->id)
                            >
                                {{ $nomor->label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-2xs font-medium mb-1">
                        Jenis Insiden
                    </label>

                    <input
                        type="text"
                        name="jenis_insiden"
                        class="field w-full text-xs"
                        placeholder="Contoh: Risiko pemblokiran nomor"
                        maxlength="100"
                        value="{{ old('jenis_insiden') }}"
                        required
                    >
                </div>

                <div>
                    <label class="block text-2xs font-medium mb-1">
                        Tingkat Risiko
                    </label>

                    <select
                        name="tingkat_risiko"
                        class="field w-full text-xs"
                        required
                    >
                        <option value="">
                            Pilih tingkat risiko
                        </option>

                        @foreach ([
                            'Rendah',
                            'Sedang',
                            'Tinggi',
                            'Kritis'
                        ] as $risiko)
                            <option
                                value="{{ $risiko }}"
                                @selected(old('tingkat_risiko') === $risiko)
                            >
                                {{ $risiko }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-2xs font-medium mb-1">
                        Deskripsi Insiden
                    </label>

                    <textarea
                        name="deskripsi"
                        rows="4"
                        class="field w-full text-xs"
                        placeholder="Jelaskan insiden yang terjadi..."
                        required
                    >{{ old('deskripsi') }}</textarea>
                </div>

                {{-- Tombol --}}
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="bukaModalInsiden = false"
                        class="btn btn-outline btn-sm"
                    >
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary btn-sm"
                    >
                        Simpan Insiden
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection