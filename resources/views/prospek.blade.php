@extends('layouts.app')

@section('title', 'Prospek')
@section('subtitle', 'Pipeline calon siswa dari percakapan WhatsApp')

@section('actions')
    <button
        type="button"
        @click="$dispatch('buka-tambah-prospek')"
        class="btn btn-primary btn-sm"
    >
        + Tambah Prospek
    </button>
@endsection

@section('content')

<div
    x-data="{
        sel: @js($prospekTerpilih),
        data: @js($prospek),
        kataKunci: '',
        filterTahap: '',
        filterProgram: '',
        bukaTambah: {{ $errors->any() ? 'true' : 'false' }},

        get daftarProgram() {
            return [...new Set(this.data.map(p => p.info).filter(Boolean))];
        },

        dataTahap(tahap) {
            return this.data.filter(p => {
                const kata = this.kataKunci.toLowerCase();

                return p.tahap === tahap
                    && (!kata || (p.nama || '').toLowerCase().includes(kata)
                        || (p.telp || '').toLowerCase().includes(kata))
                    && (!this.filterTahap || p.tahap === this.filterTahap)
                    && (!this.filterProgram || p.info === this.filterProgram);
            });
        },

        namaTahap(kode) {
            return {
                baru: 'Baru',
                dihubungi: 'Dihubungi',
                tertarik: 'Tertarik',
                penawaran: 'Penawaran',
                daftar: 'Daftar',
                batal: 'Batal'
            }[kode] || kode;
        },

        warna(kode) {
            return { tinggi: 'text-brand-800 bg-brand-100', sedang: 'text-amber-700 bg-amber-50', rendah: 'text-slate-600 bg-slate-100' }[kode] || '';
        },

        get prospekTerpilih() {
            return this.data.find(p => p.id === this.sel);
        }
    }"
    @buka-tambah-prospek.window="bukaTambah = true"
    class="space-y-3 text-xs"
>

    {{-- Notifikasi Validasi --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-red-700">
            <div class="font-semibold mb-1">Data belum berhasil disimpan:</div>
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 md:grid-cols-6 gap-2">

        <template x-for="item in [
            {kode:'baru', label:'Baru'},
            {kode:'dihubungi', label:'Dihubungi'},
            {kode:'tertarik', label:'Tertarik'},
            {kode:'penawaran', label:'Penawaran'},
            {kode:'daftar', label:'Daftar'},
            {kode:'batal', label:'Batal'}
        ]" :key="item.kode">

            <button
                type="button"
                @click="filterTahap = filterTahap === item.kode ? '' : item.kode"
                class="bg-brand-400 rounded-2xl p-4 text-left transition hover:bg-brand-300"
                :class="filterTahap === item.kode ? 'ring-2 ring-ink ring-offset-2 ring-offset-slate-50' : ''"
            >
                <div class="text-xs font-medium text-ink/70" x-text="item.label"></div>

                <div
                    class="text-2xl font-bold tracking-tight text-ink"
                    x-text="data.filter(p => p.tahap === item.kode).length"
                ></div>
            </button>

        </template>

    </div>

    {{-- Pencarian dan Filter --}}
    <div class="card !p-4">

        <div class="flex flex-col md:flex-row gap-2">

            <div class="flex-1">
                <input
                    type="text"
                    x-model="kataKunci"
                    placeholder="Cari nama atau nomor telepon..."
                    class="field"
                >
            </div>

            <div class="md:w-44">
                <select
                    x-model="filterTahap"
                    class="field"
                >
                    <option value="">Semua Tahap</option>
                    <option value="baru">Baru</option>
                    <option value="dihubungi">Dihubungi</option>
                    <option value="tertarik">Tertarik</option>
                    <option value="penawaran">Penawaran</option>
                    <option value="daftar">Daftar</option>
                    <option value="batal">Batal</option>
                </select>
            </div>

            <div class="md:w-52">
                <select
                    x-model="filterProgram"
                    class="field"
                >
                    <option value="">Semua Program</option>

                    <template x-for="program in daftarProgram" :key="program">
                        <option :value="program" x-text="program"></option>
                    </template>
                </select>
            </div>

            <button
                type="button"
                @click="kataKunci = ''; filterTahap = ''; filterProgram = ''; sel = null"
                class="btn btn-outline btn-sm"
            >
                Reset
            </button>

        </div>
    </div>

    {{-- Pipeline dan Detail --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">

        {{-- Pipeline --}}
        <div class="xl:col-span-2 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">

            <template x-for="tahap in [
                'baru',
                'dihubungi',
                'tertarik',
                'penawaran',
                'daftar',
                'batal'
            ]" :key="tahap">

                <div class="bg-slate-100 rounded-xl p-2 min-h-36">

                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="font-semibold text-slate-700"
                            x-text="namaTahap(tahap)"
                        ></span>

                        <span
                            class="rounded-full bg-white px-2 py-0.5 text-2xs text-slate-500"
                            x-text="dataTahap(tahap).length"
                        ></span>
                    </div>

                    <div class="space-y-2">

                        <template x-for="p in dataTahap(tahap)" :key="p.id">

                            <button
                                type="button"
                                @click="sel = p.id"
                                class="w-full rounded-xl border bg-white p-3 text-left shadow-[0_1px_2px_rgba(16,24,40,0.05)] hover:border-brand-500"
                                :class="sel === p.id ? 'border-brand-500 ring-2 ring-brand-300' : 'border-transparent'"
                            >

                                <div
                                    class="font-semibold text-slate-800"
                                    x-text="p.nama"
                                ></div>

                                <div
                                    class="text-2xs text-slate-500 mt-1"
                                    x-text="p.info || 'Program belum diisi'"
                                ></div>

                                <div class="flex items-center justify-between mt-2">

                                    <span class="text-2xs text-slate-500">
                                        Skor
                                    </span>

                                    <span
                                        class="rounded px-1.5 py-0.5 font-semibold"
                                        :class="warna(p.warnaSkor)"
                                        x-text="(p.skor ?? 0) + '/100'"
                                    ></span>

                                </div>

                            </button>

                        </template>

                        <div
                            x-show="dataTahap(tahap).length === 0"
                            class="text-center text-2xs text-slate-400 py-4"
                        >
                            Belum ada prospek
                        </div>

                    </div>

                </div>

            </template>

        </div>

        {{-- Detail Prospek --}}
        <div class="card !p-4">

            <div class="font-semibold text-slate-800 mb-3">
                Detail Prospek
            </div>

            <template x-if="prospekTerpilih">

                <div class="space-y-3">

                    <div>
                        <div class="text-2xs text-slate-500">Nama Prospek</div>
                        <div
                            class="font-semibold text-slate-800"
                            x-text="prospekTerpilih.nama"
                        ></div>
                    </div>

                    <div>
                        <div class="text-2xs text-slate-500">Nomor Telepon</div>
                        <div x-text="prospekTerpilih.telp || '-'"></div>
                    </div>

                    <div>
                        <div class="text-2xs text-slate-500">Jenjang dan Program</div>
                        <div x-text="prospekTerpilih.info || '-'"></div>
                    </div>

                    <div>
                        <div class="text-2xs text-slate-500">Tahap Pipeline</div>
                        <span
                            class="inline-block rounded-full bg-brand-100 text-brand-700 px-2 py-1 text-2xs"
                            x-text="namaTahap(prospekTerpilih.tahap)"
                        ></span>
                    </div>

                    <div>
                        <div class="text-2xs text-slate-500">Skor Prioritas</div>
                        <div
                            class="inline-block rounded px-2 py-0.5 text-xl font-semibold"
                            :class="warna(prospekTerpilih.warnaSkor)"
                            x-text="(prospekTerpilih.skor ?? 0) + '/100'"
                        ></div>
                    </div>

                    {{-- Rincian skor (BR06) --}}
                    <div class="space-y-1.5">
                        <div class="text-2xs text-slate-500">Rincian skor</div>
                        <template x-for="k in prospekTerpilih.rincian" :key="k.kunci">
                            <div>
                                <div class="flex justify-between text-2xs">
                                    <span class="text-slate-700" x-text="k.label + ' (bobot ' + k.bobot + ')'"></span>
                                    <span class="font-semibold" x-text="k.poin + ' poin'"></span>
                                </div>
                                <div class="h-1 bg-slate-100 rounded-full overflow-hidden my-0.5">
                                    <div class="h-full bg-brand-400 rounded-full" :style="'width:' + Math.round(k.nilai * 100) + '%'"></div>
                                </div>
                                <div class="text-2xs text-slate-400" x-text="k.keterangan"></div>
                            </div>
                        </template>
                        <div x-show="!prospekTerpilih.rincian.length" class="text-2xs text-slate-400">
                            Skor belum dihitung. Jalankan <code>php artisan prospek:hitung-ulang</code>.
                        </div>
                    </div>

                    <div>
                        <div class="text-2xs text-slate-500">Penanggung Jawab</div>
                        <div x-text="prospekTerpilih.pj || 'Belum ditugaskan'"></div>
                    </div>

                    <a x-show="prospekTerpilih.percakapanId"
                       :href="'{{ route('kotak-masuk') }}?percakapan=' + prospekTerpilih.percakapanId"
                       class="inline-block text-xs text-brand-700 underline">
                        Buka percakapan di Kotak Masuk
                    </a>

                    {{-- Tindak lanjut (BR05: catatan wajib) --}}
                    <form
                        x-show="prospekTerpilih.bisaUbah"
                        method="POST"
                        :action="'{{ url('/prospek') }}/' + prospekTerpilih.id + '/tindak-lanjut'"
                        class="space-y-2 border-t border-slate-100 pt-3"
                    >
                        @csrf
                        @method('PATCH')

                        <div class="text-2xs font-semibold text-slate-700">Tindak lanjut</div>

                        <select name="tahap" :value="prospekTerpilih.tahap" class="field field-sm">
                            <template x-for="t in ['baru','dihubungi','tertarik','penawaran','daftar','batal']" :key="t">
                                <option :value="t" :selected="t === prospekTerpilih.tahap" x-text="namaTahap(t)"></option>
                            </template>
                        </select>

                        <textarea
                            name="catatan" rows="2" required maxlength="2000"
                            placeholder="Catatan aktivitas (wajib)"
                            class="field field-sm"
                        ></textarea>

                        <div>
                            <label class="block text-2xs text-slate-500 mb-0.5">Tindak lanjut berikutnya</label>
                            <input type="date" name="tindak_lanjut_berikut" :value="prospekTerpilih.tindakLanjut || ''"
                                   min="{{ now()->format('Y-m-d') }}"
                                   class="field field-sm">
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-full">
                            Simpan
                        </button>
                    </form>

                    {{-- Riwayat aktivitas --}}
                    <div class="border-t border-slate-100 pt-3">
                        <div class="text-2xs font-semibold text-slate-700 mb-1.5">Riwayat aktivitas</div>
                        <template x-for="(a, i) in prospekTerpilih.aktivitas" :key="i">
                            <div class="mb-2 rounded-xl bg-slate-50 p-2">
                                <div class="text-slate-700" x-text="a.catatan"></div>
                                <div class="text-2xs text-slate-400 mt-0.5" x-text="a.oleh + ' · ' + a.waktu"></div>
                            </div>
                        </template>
                        <div x-show="!prospekTerpilih.aktivitas.length" class="text-2xs text-slate-400">Belum ada aktivitas.</div>
                    </div>

                    <button
                        type="button"
                        @click="sel = null"
                        class="btn btn-outline btn-sm w-full"
                    >
                        Tutup Detail
                    </button>

                </div>

            </template>

            <div
                x-show="!prospekTerpilih"
                class="py-10 text-center text-slate-400"
            >
                <div class="text-2xl mb-2">◎</div>
                <div>Pilih prospek untuk melihat detail.</div>
            </div>

        </div>

    </div>

    {{-- Faktor Penilaian --}}
    <div class="card !p-4">

        <div class="font-semibold text-slate-800 mb-3">
            Bobot Skor Prioritas (rincian per prospek ada pada detail)
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">

            @foreach ($faktor as $item)

                <div>
                    <div class="flex justify-between gap-2 mb-1">
                        <span class="text-2xs text-slate-600">
                            {{ $item[0] }}
                        </span>

                        <span class="text-2xs font-semibold text-brand-700">
                            {{ $item[1] }}%
                        </span>
                    </div>

                    <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                        <div
                            class="h-full bg-brand-400 rounded-full"
                            style="width: {{ $item[1] }}%"
                        ></div>
                    </div>
                </div>

            @endforeach

        </div>

    </div>

    {{-- Popup Tambah Prospek --}}
    <div
        x-cloak
        x-show="bukaTambah"
        x-transition.opacity
        @keydown.escape.window="bukaTambah = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >

        <div
            @click.outside="bukaTambah = false"
            class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-xl"
        >

            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">

                <div>
                    <h2 class="font-semibold text-slate-800">
                        Tambah Prospek
                    </h2>

                    <p class="text-2xs text-slate-500">
                        Masukkan informasi calon siswa
                    </p>
                </div>

                <button
                    type="button"
                    @click="bukaTambah = false"
                    class="text-slate-400 hover:text-slate-700 text-lg"
                >
                    &times;
                </button>

            </div>

            <form
                method="POST"
                action="{{ route('prospek.store') }}"
                class="space-y-3 p-4"
            >
                @csrf

                <div>
                    <label class="block mb-1 font-medium text-slate-700">
                        Nama Lengkap *
                    </label>

                    <input
                        type="text"
                        name="nama"
                        value="{{ old('nama') }}"
                        required
                        maxlength="255"
                        placeholder="Masukkan nama calon siswa"
                        class="field"
                    >
                </div>

                <div>
                    <label class="block mb-1 font-medium text-slate-700">
                        Nomor Telepon *
                    </label>

                    <input
                        type="text"
                        name="nomor_telepon"
                        value="{{ old('nomor_telepon') }}"
                        required
                        maxlength="20"
                        placeholder="Contoh: 081234567890"
                        class="field"
                    >
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                    <div>
                        <label class="block mb-1 font-medium text-slate-700">
                            Jenjang
                        </label>

                        <select
                            name="jenjang"
                            class="field"
                        >
                            <option value="">Pilih Jenjang</option>
                            <option value="SD" @selected(old('jenjang') === 'SD')>SD</option>
                            <option value="SMP" @selected(old('jenjang') === 'SMP')>SMP</option>
                            <option value="SMA" @selected(old('jenjang') === 'SMA')>SMA</option>
                            <option value="Alumni" @selected(old('jenjang') === 'Alumni')>Alumni</option>
                            <option value="Umum" @selected(old('jenjang') === 'Umum')>Umum</option>
                        </select>
                    </div>

                    <div>
                        <label class="block mb-1 font-medium text-slate-700">
                            Program
                        </label>

                        <input
                            type="text"
                            name="program"
                            value="{{ old('program') }}"
                            maxlength="255"
                            placeholder="Contoh: UTBK SNBT"
                            class="field"
                        >
                    </div>

                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                    <p class="text-2xs text-slate-400 self-end pb-2">
                        Skor prioritas dihitung otomatis dari data dan percakapan.
                    </p>

                    <div>
                        <label class="block mb-1 font-medium text-slate-700">
                            Tahap Pipeline *
                        </label>

                        <select
                            name="tahap"
                            required
                            class="field"
                        >
                            <option value="baru" @selected(old('tahap', 'baru') === 'baru')>Baru</option>
                            <option value="dihubungi" @selected(old('tahap') === 'dihubungi')>Dihubungi</option>
                            <option value="tertarik" @selected(old('tahap') === 'tertarik')>Tertarik</option>
                            <option value="penawaran" @selected(old('tahap') === 'penawaran')>Penawaran</option>
                            <option value="daftar" @selected(old('tahap') === 'daftar')>Daftar</option>
                            <option value="batal" @selected(old('tahap') === 'batal')>Batal</option>
                        </select>
                    </div>

                </div>

                <div>
                    <label class="block mb-1 font-medium text-slate-700">
                        Sumber Prospek
                    </label>

                    <select
                        name="sumber"
                        class="field"
                    >
                        <option value="">Pilih Sumber</option>
                        <option value="WhatsApp" @selected(old('sumber') === 'WhatsApp')>WhatsApp</option>
                        <option value="Website" @selected(old('sumber') === 'Website')>Website</option>
                        <option value="Instagram" @selected(old('sumber') === 'Instagram')>Instagram</option>
                        <option value="Referral" @selected(old('sumber') === 'Referral')>Referral</option>
                        <option value="Lainnya" @selected(old('sumber') === 'Lainnya')>Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block mb-1 font-medium text-slate-700">
                        Catatan
                    </label>

                    <textarea
                        name="catatan"
                        rows="3"
                        placeholder="Tambahkan catatan mengenai calon siswa..."
                        class="field"
                    >{{ old('catatan') }}</textarea>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">

                    <button
                        type="button"
                        @click="bukaTambah = false"
                        class="btn btn-outline"
                    >
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Simpan Prospek
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@endsection