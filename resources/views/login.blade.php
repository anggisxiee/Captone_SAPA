<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SAPA Asentra</title>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $slides = [
        ['src' => 'images/login/Artboard 2.svg', 'alt' => 'Gambar slide 1', 'caption' => null],
        ['src' => 'images/login/Artboard 3.svg', 'alt' => 'Gambar slide 2', 'caption' => null],
        ['src' => 'images/login/Artboard 1.svg', 'alt' => 'Gambar slide 3', 'caption' => null],
    ];
@endphp

<body class="bg-ink font-sans text-sm text-slate-800 antialiased">

<div class="min-h-screen lg:grid lg:grid-cols-[65%_35%]">
    <section class="relative z-10 flex min-h-screen items-center justify-center bg-white p-6 lg:col-start-2 lg:row-start-1 lg:shadow-[-4px_0_12px_-8px_rgba(0,0,0,0.08)]">

        <div class="pointer-events-none absolute inset-y-0 left-0 hidden w-px bg-transparent lg:block"></div>

        <div class="w-full max-w-sm">

            <div class="mb-7 flex justify-center">
                <img src="{{ asset('images/title.svg') }}" alt="Logo SAPA" class="h-10 w-auto">
            </div>

            <form method="POST" action="{{ route('login.post') }}" class="card space-y-4 p-6">
                @csrf

                <h2 class="text-base font-semibold">Masuk</h2>

                @if (session('error'))
                    <div class="rounded-lg border border-red-300 bg-red-50 text-red-600 px-3 py-2 text-xs">{{ session('error') }}</div>
                @endif

                @if ($errors->any())
                    <div class="rounded-lg border border-red-300 bg-red-50 text-red-600 px-3 py-2 text-xs">{{ $errors->first() }}</div>
                @endif

                <div>
                    <label class="label">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="dewi@asentra.sch.id" class="field" required>
                </div>

                <div>
                    <label class="label">Kata sandi</label>
                    <input type="password" name="password" class="field" required>
                </div>

                <button class="btn btn-primary w-full">Masuk</button>

                <p class="text-xs text-slate-500">Akun dibuat oleh Administrator. Setelah 5 kali gagal, login ditahan 5 menit.</p>
            </form>

        </div>
    </section>

    <section class="hidden lg:col-start-1 lg:row-start-1 lg:block">
        <div id="login-slides" tabindex="0"
             class="relative h-full min-h-screen select-none overflow-hidden bg-gray-200 outline-none [touch-action:pan-y] cursor-grab active:cursor-grabbing"
             role="region" aria-roledescription="carousel" aria-label="Galeri Asentra">

            @foreach ($slides as $i => $s)
                @php($ada = file_exists(public_path($s['src'])))

                <div data-slide aria-hidden="{{ $i === 0 ? 'false' : 'true' }}"
                     class="absolute inset-0 transition-transform duration-700 ease-out will-change-transform motion-reduce:transition-none">

                    @if ($ada)
                        <img src="{{ asset($s['src']) }}" alt="{{ $s['alt'] }}" draggable="false" class="pointer-events-none size-full object-cover">
                    @else
                        {{-- Placeholder: otomatis diganti gambar begitu file-nya ada --}}
                        <div class="flex size-full items-center justify-center {{ ['bg-gray-100', 'bg-gray-200', 'bg-gray-300'][$i % 3] }}">
                            <div class="rounded-2xl border-2 border-dashed border-gray-400 px-10 py-8 text-center">
                                <div class="text-base font-semibold text-ink">Slide {{ $i + 1 }}</div>
                                <div class="mt-1 text-sm text-gray-600">Letakkan gambar di</div>
                                <div class="mt-1 font-mono text-xs text-gray-800">public/{{ $s['src'] }}</div>
                                <div class="mt-3 text-xs font-semibold text-gray-700">Ukuran 1920 × 1536 px</div>
                            </div>
                        </div>
                    @endif

                    @if (!empty($s['caption']))
                        <div class="absolute bottom-6 left-6 rounded-full bg-white/85 px-4 py-2 text-sm font-semibold text-ink backdrop-blur">
                            {{ $s['caption'] }}
                        </div>
                    @endif
                </div>
            @endforeach

@if (count($slides) > 1)
    <div class="absolute bottom-6 right-6 flex items-center gap-1.5">
        @foreach ($slides as $i => $s)
            <button
                type="button"
                data-dot
                data-active="{{ $i === 0 ? 'true' : 'false' }}"
                aria-label="Tampilkan slide {{ $i + 1 }}"
                class="h-2 w-2 rounded-full bg-white/60 shadow-sm transition-all duration-300
                       data-[active=true]:w-7
                       data-[active=true]:bg-white">
            </button>
        @endforeach
    </div>
@endif
        </div>
    </section>

</div>

<script>
    /*
     * Slideshow:
     * - otomatis pindah tiap 3 detik (ubah angka INTERVAL, satuan milidetik)
     * - manual: geser (drag/swipe) dengan mouse atau sentuhan, klik titik indikator,
     *   atau tombol panah kiri/kanan di keyboard
     * - berputar terus (setelah slide terakhir kembali ke slide pertama)
     */
    (function () {
        var INTERVAL = 3000;

        var root = document.getElementById('login-slides');
        if (!root) return;

        var slides = [].slice.call(root.querySelectorAll('[data-slide]'));
        var dots = [].slice.call(root.querySelectorAll('[data-dot]'));
        var n = slides.length;
        if (n < 2) return;

        var current = 0, timer = null, dragging = false, startX = 0, dx = 0;
        var prev = slides.map(function () { return 0; });

        // posisi tiap slide relatif ke slide aktif: -1 (kiri), 0 (tampil), 1 (kanan)
        function offsetOf(k) {
            var o = (((k - current) % n) + n) % n;
            return o > n / 2 ? o - n : o;
        }

        function render() {
            slides.forEach(function (el, k) {
                var o = offsetOf(k);
                var jump = Math.abs(o - prev[k]) > 1;      // loncat dari ujung ke ujung: tanpa animasi
                var instant = jump || dragging;

                if (instant) el.style.transition = 'none';
                el.style.transform = 'translate3d(calc(' + (o * 100) + '% + ' + dx + 'px),0,0)';
                if (instant) { void el.offsetWidth; el.style.transition = ''; }

                el.setAttribute('aria-hidden', String(o !== 0));
                prev[k] = o;
            });
            dots.forEach(function (el, k) { el.dataset.active = String(k === current); });
        }

        function go(k) {
            current = ((k % n) + n) % n;
            render();
            play();
        }

        function stop() { clearInterval(timer); timer = null; }
        function play() {
            stop();
            timer = setInterval(function () { go(current + 1); }, INTERVAL);
        }

        // ----- geser manual (mouse dan sentuhan) -----
        root.addEventListener('pointerdown', function (e) {
            if (e.target.closest('[data-dot]')) return;
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            dragging = true; startX = e.clientX; dx = 0;
            stop();
            try { root.setPointerCapture(e.pointerId); } catch (err) {}
        });

        root.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            dx = e.clientX - startX;
            render();
        });

        function endDrag() {
            if (!dragging) return;
            dragging = false;
            var moved = dx;
            dx = 0;
            if (Math.abs(moved) > root.clientWidth * 0.12) current = (((current + (moved < 0 ? 1 : -1)) % n) + n) % n;
            render();
            play();
        }
        root.addEventListener('pointerup', endDrag);
        root.addEventListener('pointercancel', endDrag);

        // ----- titik indikator dan keyboard -----
        dots.forEach(function (el, k) { el.addEventListener('click', function () { go(k); }); });

        root.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { e.preventDefault(); go(current + 1); }
            if (e.key === 'ArrowLeft') { e.preventDefault(); go(current - 1); }
        });

        // hemat tenaga: berhenti saat tab tidak terlihat
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stop(); else play();
        });

        // posisi awal tanpa animasi
        slides.forEach(function (el) { el.style.transition = 'none'; });
        render();
        void root.offsetWidth;
        slides.forEach(function (el) { el.style.transition = ''; });
        play();
    })();
</script>

</body>
</html>
