<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · JalanKita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
    {{-- Ikon dimuat di layer "base" supaya ukuran ikon bisa diatur dengan class Tailwind. --}}
    <style>
        @layer theme, base, components, utilities;
        @import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=block') layer(base);
    </style>
    {{-- Layar loading: gaya sendiri (tanpa Tailwind) supaya langsung tampil sebelum CSS utama selesai dimuat. --}}
    <script>try { if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('reveal-on'); } catch (e) {}</script>
    <script>try { if (sessionStorage.getItem('jk_loader')) document.documentElement.classList.add('no-loader', 'jk-enter'); } catch (e) {}</script>
    <style>
        #page-loader { position: fixed; inset: 0; z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 0; background: #f4f4f0; transition: opacity .8s ease, visibility .8s ease; animation: jk-loader-safety 0s 9s forwards; }
        #page-loader.is-done { opacity: 0; visibility: hidden; }
        html.no-loader #page-loader { display: none; }
        @keyframes jk-loader-safety { to { opacity: 0; visibility: hidden; } }
        .jk-win { display: flex; flex-direction: column; width: 100%; height: 100%; overflow: hidden; background: #f4f4f0; }
        .jk-bar { position: relative; display: flex; flex: none; align-items: center; height: 40px; padding: 0 14px; background: #1c1c1e; }
        .jk-lights { display: flex; gap: 8px; }
        .jk-lights i { display: block; width: 14px; height: 14px; border-radius: 50%; }
        .jk-lights i:nth-child(1) { background: #ff5f57; }
        .jk-lights i:nth-child(2) { background: #febc2e; }
        .jk-lights i:nth-child(3) { background: #28c840; }
        .jk-title { position: absolute; left: 50%; transform: translateX(-50%); padding: 2px 16px; border-radius: 999px; background: #3a3a3c; color: #e5e5e5; font: 500 14px/22px system-ui, sans-serif; white-space: nowrap; }
        .jk-body { display: flex; flex: 1; align-items: center; justify-content: center; gap: 32px; }
        .jk-dot { display: block; width: 60px; height: 60px; border-radius: 50%; will-change: transform; animation: jk-bounce 1.4s cubic-bezier(.45, 0, .55, 1) infinite; }
        .jk-dot:nth-child(1) { background: #2f6df6; }
        .jk-dot:nth-child(2) { background: #ff6b81; animation-delay: .18s; }
        .jk-dot:nth-child(3) { background: #ffa62b; animation-delay: .36s; }
        @keyframes jk-bounce { 0%, 100% { transform: translate3d(0, 18px, 0); } 50% { transform: translate3d(0, -30px, 0); } }
        @media (prefers-reduced-motion: reduce) { .jk-dot { animation: none; } }
        @media print { #page-loader { display: none; } }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="page-loader" role="status" aria-live="polite" aria-label="Memuat">
        <div class="jk-win">
            <div class="jk-bar">
                <div class="jk-lights"><i></i><i></i><i></i></div>
            </div>
            <div class="jk-body"><span class="jk-dot"></span><span class="jk-dot"></span><span class="jk-dot"></span></div>
        </div>
    </div>
    @yield('body')
    <script>
        (function () {
            var loader = document.getElementById('page-loader');
            var start = Date.now();
            function hide() {
                var wait = Math.max(0, 3200 - (Date.now() - start));
                setTimeout(function () {
                    loader.classList.add('is-done');
                    setTimeout(function () { document.documentElement.classList.add('jk-enter'); }, 450);
                    try { sessionStorage.setItem('jk_loader', '1'); } catch (e) {}
                }, wait);
            }
            if (document.readyState === 'complete') hide(); else window.addEventListener('load', hide);
        })();
    </script>
</body>
</html>