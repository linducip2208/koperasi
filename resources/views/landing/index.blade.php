<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Koperasi Indonesia — Konvensional + Syariah dalam Satu Platform | {{ config('support.whatsapp_display') }}</title>
    <meta name="description" content="Platform manajemen koperasi terintegrasi. Kelola anggota, simpanan, pembiayaan, akuntansi, SHU, RAT, POS, dan unit usaha dalam satu sistem. Konvensional & syariah, standalone license.">
    <meta name="keywords" content="aplikasi koperasi, software koperasi, koperasi syariah, KSP, KSPPS, KSU, simpan pinjam, akuntansi koperasi, SHU, RAT, POS koperasi, SaaS koperasi">
    <meta name="author" content="KoperasiApp">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <meta name="theme-color" content="#0f9d76">
    <link rel="canonical" href="{{ url('/') }}">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="KoperasiApp — Platform Koperasi Modern Terintegrasi">
    <meta property="og:description" content="Kelola koperasi lebih modern dan transparan. Konvensional & syariah, akuntansi terintegrasi, RAT digital, POS, dan portal anggota.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('marketing/screens/02-dashboard.png') }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="KoperasiApp — Platform Koperasi Modern Terintegrasi">
    <meta name="twitter:description" content="Konvensional & syariah, akuntansi, SHU, RAT, POS, dan unit usaha dalam satu platform.">
    <meta name="twitter:image" content="{{ asset('marketing/screens/02-dashboard.png') }}">

    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'KoperasiApp',
        'description' => 'Platform manajemen koperasi modern untuk koperasi konvensional dan syariah.',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'url' => url('/'),
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'IDR',
            'price' => '0',
            'url' => 'https://wa.me/'.config('support.whatsapp'),
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'KoperasiApp',
            'telephone' => '+'.config('support.whatsapp'),
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root { --brand: #0f9d76; --brand-dark: #087f5f; --ink: #0f172a; }
        body { -webkit-font-smoothing: antialiased; text-rendering: geometricPrecision; }
        .hero-field {
            background:
                radial-gradient(900px 460px at 82% 4%, rgba(15,157,118,.16), transparent 64%),
                radial-gradient(620px 320px at 6% 22%, rgba(20,184,166,.10), transparent 70%),
                linear-gradient(180deg, #f8fdfb 0%, #eff9f5 100%);
        }
        .dot-field {
            background-image: radial-gradient(rgba(15,118,110,.20) 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .soft-grid {
            background-image:
                linear-gradient(rgba(255,255,255,.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.08) 1px, transparent 1px);
            background-size: 56px 56px;
        }
        .screen-frame { box-shadow: 0 34px 80px -28px rgba(6,78,59,.42), 0 2px 0 rgba(255,255,255,.8) inset; }
        .faq summary::-webkit-details-marker { display: none; }
        .faq[open] .faq-plus { transform: rotate(45deg); }
        [x-cloak] { display: none !important; }
        .benefit-line + .benefit-line { border-top: 1px solid #e8f0ec; }
        .reveal { opacity: 0; transform: translateY(18px); transition: opacity .7s cubic-bezier(.16,1,.3,1), transform .7s cubic-bezier(.16,1,.3,1); }
        .reveal.visible { opacity: 1; transform: translateY(0); }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            html { scroll-behavior: auto; }
        }
    </style>
</head>

@php
    $wa = 'https://wa.me/'.config('support.whatsapp');
    $waDemo = $wa.'?text='.urlencode('Halo, saya ingin menjadwalkan demo KoperasiApp.');
    $waPrice = $wa.'?text='.urlencode('Halo, saya ingin konsultasi paket KoperasiApp.');

    $icons = [
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'wallet' => '<path d="M3 7h18v12H3z"/><path d="M3 7l2-3h14l2 3"/><path d="M16 13h2"/>',
        'loan' => '<rect x="4" y="6" width="16" height="12" rx="2"/><path d="M8 11h8M8 14h5"/>',
        'calculator' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M12 11h2M16 11h.01M8 15h2M12 15h2M16 15h.01"/>',
        'chart' => '<path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15l3-4 3 2 4-6"/>',
        'store' => '<path d="M4 9l1-4h14l1 4"/><path d="M4 9h16v11H4z"/><path d="M9 20v-6h6v6"/>',
        'moon' => '<path d="M21 12.8A8.5 8.5 0 1 1 11.2 3 6.5 6.5 0 0 0 21 12.8z"/>',
        'building' => '<path d="M4 21V5l8-3v19M12 21h8V9l-8-4"/><path d="M8 8h1M8 12h1M8 16h1M16 11h1M16 15h1"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'cloud' => '<path d="M7 18a4 4 0 1 1 .5-8 5 5 0 0 1 9.5 2A3.5 3.5 0 0 1 17 18H7z"/><path d="M12 12v6m-3-3l3 3 3-3"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 3l3 3M14 6l3 3"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'play' => '<circle cx="12" cy="12" r="9"/><path d="M10 8l6 4-6 4z"/>',
        'chat' => '<path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.6A8.5 8.5 0 1 1 21 11.5z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        'code' => '<path d="M8 9l-4 3 4 3M16 9l4 3-4 3M14 5l-4 14"/>',
        'refresh' => '<path d="M20 11a8 8 0 0 0-14-5L4 8M4 4v4h4M4 13a8 8 0 0 0 14 5l2-2M20 20v-4h-4"/>',
    ];

    $strip = [
        ['users', 'Manajemen Anggota', 'Data anggota rapi & terpusat'],
        ['wallet', 'Simpan Pinjam', 'Konvensional & syariah'],
        ['calculator', 'Akuntansi', 'Auto-jurnal & laporan'],
        ['chart', 'SHU & RAT', 'Hitung & distribusi otomatis'],
        ['store', 'POS & Unit Usaha', 'Toko, produsen, jasa'],
    ];

    $features = [
        ['users', 'Anggota & Portal', 'Kelola data anggota dan berikan akses portal simpanan, pinjaman, serta riwayat transaksi.'],
        ['wallet', 'Simpanan', 'Kelola berbagai jenis simpanan dengan pencatatan saldo, mutasi, blokir, dan bagi hasil yang fleksibel.'],
        ['loan', 'Pinjaman & Pembiayaan', 'Proses simpan pinjam lebih mudah dengan alur approval, analisa kredit, jadwal angsuran, dan kolektabilitas.'],
        ['calculator', 'Akuntansi & Laporan', 'Catat transaksi otomatis, hasilkan jurnal, neraca, laba rugi, arus kas, dan laporan keuangan lengkap.'],
        ['chart', 'SHU & RAT', 'Hitung SHU dan distribusi per anggota, kelola RAT digital dengan quorum, voting, dan notulen.'],
        ['store', 'POS & Unit Usaha', 'Kelola unit usaha koperasi dengan POS, stok, pembelian, unit produsen, dan unit jasa terintegrasi.'],
    ];

    $security = [
        ['shield', 'Manajemen RAT & DPS', 'Quorum, voting, dokumen RAT, serta persetujuan DPS tercatat rapi.'],
        ['lock', 'Role-Based Access', 'Hak akses per peran: admin, kasir, manajer, pembukuan, pengawas, dan DPS.'],
        ['building', 'Multi-Cabang & Unit Usaha', 'Konsolidasi laporan, transfer antar cabang, dan pemisahan unit usaha.'],
        ['cloud', 'Backup & Restore Data', 'Backup database harian, restore terarah, dan audit trail aktivitas pengguna.'],
        ['key', 'Lisensi & Domain', 'Lisensi per domain dengan validasi berkala dan dukungan standalone server.'],
    ];

    $plans = [
        [
            'name' => '1 Domain',
            'label' => 'Regular',
            'desc' => 'Untuk satu koperasi dengan kebutuhan operasional lengkap.',
            'featured' => false,
            'points' => ['Semua fitur inti koperasi', 'Source code standalone', 'Update 1 tahun', 'Support email'],
            'cta' => 'Konsultasikan Paket',
        ],
        [
            'name' => '3 Domain',
            'label' => 'Extended',
            'desc' => 'Untuk koperasi dengan cabang atau beberapa unit usaha.',
            'featured' => true,
            'points' => ['Semua fitur + multi-cabang', 'Source code & maintenance', 'Update 2 tahun', 'Support prioritas WhatsApp'],
            'cta' => 'Konsultasikan Paket',
        ],
        [
            'name' => 'Unlimited',
            'label' => 'Whitelabel',
            'desc' => 'Untuk pengelolaan banyak koperasi dengan brand sendiri.',
            'featured' => false,
            'points' => ['Multi-tenant unlimited', 'Custom domain per tenant', 'Branding 100% milik Anda', 'SLA uptime 99,9%'],
            'cta' => 'Konsultasikan Paket',
        ],
    ];

    $faqs = [
        ['Apakah aplikasi mendukung koperasi konvensional?', 'Ya. Tersedia metode bunga flat, efektif, dan anuitas lengkap dengan simpanan konvensional, SHU, dan laporan keuangan.'],
        ['Apakah aplikasi mendukung koperasi syariah?', 'Ya. Akad murabahah, mudharabah, musyarakah, ijarah, ijarah muntahiya bittamlik, qardh, rahn, salam, istishna, wakalah, kafalah, dan hawalah didukung dengan nisbah, margin, serta jurnal syariah.'],
        ['Apakah bisa instalasi standalone?', 'Bisa. Aplikasi dapat dipasang di server koperasi sendiri dengan lisensi per domain dan source code.'],
        ['Apakah tersedia portal anggota?', 'Tersedia portal web dan API mobile untuk cek simpanan, akad, jadwal angsuran, bagi hasil, setoran, dan pengajuan pinjaman.'],
        ['Bagaimana pengamanan data dan lisensi?', 'Role-based access, audit trail, backup harian, enkripsi data sensitif, validasi lisensi per domain, dan opsi restore terarah.'],
        ['Berapa lama proses implementasi?', 'Instalasi dasar sekitar 10 menit. Konfigurasi produk, akun, dan migrasi data awal dibantu sampai siap operasional.'],
    ];
@endphp

<body class="bg-white font-sans text-slate-900 antialiased" x-data="{ mobileOpen: false }">

{{-- NAV --}}
<header class="fixed inset-x-0 top-0 z-50 border-b border-emerald-950/5 bg-white/88 backdrop-blur-xl">
    <div class="mx-auto flex h-[72px] max-w-[1240px] items-center justify-between px-5 sm:px-7 lg:px-8">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5" aria-label="KoperasiApp">
            <span class="grid h-9 w-9 place-items-center rounded-[11px] bg-emerald-600 text-[15px] font-extrabold text-white shadow-[0_8px_18px_-8px_rgba(5,150,105,.9)]">K</span>
            <span class="text-[17px] font-extrabold tracking-[-0.03em] text-slate-900 sm:text-[19px]">Koperasi<span class="text-emerald-600">App</span></span>
        </a>

        <nav class="hidden items-center gap-7 text-[13px] font-semibold text-slate-600 lg:flex" aria-label="Navigasi utama">
            <a href="#fitur" class="transition hover:text-slate-950">Fitur</a>
            <a href="#syariah" class="flex items-center gap-1 transition hover:text-slate-950">Konvensional &amp; Syariah <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></a>
            <a href="#showcase" class="transition hover:text-slate-950">Showcase</a>
            <a href="#harga" class="transition hover:text-slate-950">Harga</a>
            <a href="#faq" class="transition hover:text-slate-950">FAQ</a>
        </nav>

        <div class="flex items-center gap-2.5">
            <a href="{{ url('/admin') }}" class="hidden items-center gap-1.5 rounded-full px-3 py-2 text-[13px] font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950 sm:flex">
                Login
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
            </a>
            <a href="{{ $waDemo }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3.5 py-2.5 text-[11px] font-bold text-white shadow-[0_8px_20px_-10px_rgba(5,150,105,.9)] transition hover:bg-emerald-700 sm:px-4 sm:text-[12.5px]">
                <span class="hidden sm:inline">Jadwalkan</span> Demo
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            <button @click="mobileOpen = !mobileOpen" class="grid h-10 w-10 place-items-center rounded-full text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                <svg x-show="!mobileOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="mobileOpen" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    <div x-show="mobileOpen" x-cloak class="border-t border-slate-100 bg-white px-5 py-4 lg:hidden">
        <nav class="grid gap-1 text-sm font-semibold text-slate-700">
            <a href="#fitur" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 hover:bg-emerald-50">Fitur</a>
            <a href="#syariah" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 hover:bg-emerald-50">Konvensional &amp; Syariah</a>
            <a href="#showcase" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 hover:bg-emerald-50">Showcase</a>
            <a href="#harga" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 hover:bg-emerald-50">Harga</a>
            <a href="#faq" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 hover:bg-emerald-50">FAQ</a>
            <a href="{{ url('/admin') }}" class="rounded-xl px-3 py-2.5 hover:bg-emerald-50">Login</a>
        </nav>
    </div>
</header>

{{-- HERO --}}
<section class="hero-field relative overflow-hidden pt-[112px] pb-16 sm:pt-[128px] lg:pt-[142px] lg:pb-24">
    <div class="dot-field pointer-events-none absolute inset-x-0 top-0 h-[62%] opacity-[0.28] [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
    <div class="relative mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-[0.92fr_1.08fr] lg:gap-14">
            <div class="reveal">
                <p class="mb-5 flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">
                    <span class="h-px w-7 bg-emerald-500"></span>
                    Platform Manajemen Koperasi Terintegrasi
                </p>
                <h1 class="max-w-[600px] text-[42px] font-extrabold leading-[1.02] tracking-[-0.055em] text-slate-950 sm:text-[54px] lg:text-[63px]">
                    Kelola Koperasi.<br>
                    <span class="text-emerald-600">Lebih Modern.</span><br>
                    <span class="text-emerald-600">Lebih Transparan.</span>
                </h1>
                <p class="mt-6 max-w-[500px] text-[15px] leading-[1.8] text-slate-600 sm:text-base">
                    Kelola anggota, simpanan, pembiayaan, akuntansi, SHU dan RAT dalam satu platform yang mudah digunakan.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ $waDemo }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3.5 text-[13.5px] font-bold text-white shadow-[0_14px_30px_-14px_rgba(5,150,105,.85)] transition hover:-translate-y-0.5 hover:bg-emerald-700">
                        Jadwalkan Demo
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <a href="#showcase" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-[13.5px] font-bold text-slate-700 transition hover:border-emerald-200 hover:text-slate-950">
                        <svg class="h-4 w-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M10 8l6 4-6 4z"/></svg>
                        Lihat Fitur
                    </a>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2.5 text-[11.5px] font-semibold text-slate-500">
                    @foreach (['Konvensional & Syariah', 'Akuntansi Terintegrasi', 'Standalone License'] as $trust)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="grid h-4 w-4 place-items-center rounded-full bg-emerald-100 text-emerald-700">
                                <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6L9 17l-5-5"/></svg>
                            </span>
                            {{ $trust }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="reveal relative">
                <div class="absolute -right-8 -top-8 h-40 w-40 rounded-full bg-emerald-300/20 blur-3xl"></div>
                <div class="screen-frame relative overflow-hidden rounded-[24px] border border-white/80 bg-white p-1.5 sm:p-2">
                    <img src="{{ asset('marketing/screens/02-dashboard.png') }}"
                         alt="Dashboard KoperasiApp menampilkan ringkasan anggota, simpanan, pembiayaan, dan aktivitas"
                         class="h-auto w-full rounded-[18px] object-cover"
                         width="2160" height="1350" fetchpriority="high">
                </div>
                <div class="absolute -bottom-4 left-5 hidden items-center gap-2 rounded-full border border-emerald-100 bg-white/95 px-3.5 py-2 text-[10.5px] font-bold text-emerald-800 shadow-lg shadow-emerald-950/5 backdrop-blur sm:flex">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Data koperasi terhubung otomatis
                </div>
            </div>
        </div>
    </div>
</section>

{{-- QUICK STRIP --}}
<section class="border-y border-slate-100 bg-white">
    <div class="mx-auto grid max-w-[1240px] grid-cols-2 gap-px bg-slate-100 px-5 sm:grid-cols-3 sm:px-7 lg:grid-cols-5 lg:px-8">
        @foreach ($strip as [$icon, $title, $desc])
            <div class="flex items-center gap-3 bg-white px-4 py-5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                </span>
                <div>
                    <div class="text-[11.5px] font-extrabold leading-tight text-slate-900">{{ $title }}</div>
                    <div class="mt-0.5 text-[10px] leading-snug text-slate-500">{{ $desc }}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- FEATURES --}}
<section id="fitur" class="bg-[#f6faf8] py-20 sm:py-24">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">Fitur Unggulan</p>
            <h2 class="text-[32px] font-extrabold leading-[1.12] tracking-[-0.045em] text-slate-950 sm:text-[40px]">
                Seluruh operasional koperasi,<br class="hidden sm:block"> dalam satu sistem.
            </h2>
            <p class="mx-auto mt-4 max-w-xl text-[14px] leading-7 text-slate-600">
                Dari manajemen anggota hingga laporan keuangan, semua terintegrasi dan siap digunakan.
            </p>
        </div>

        <div class="mt-11 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($features as [$icon, $title, $desc])
                <article class="reveal rounded-2xl border border-emerald-950/[0.06] bg-white p-6 shadow-[0_8px_24px_-22px_rgba(15,23,42,.28)] transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-[0_20px_38px_-26px_rgba(6,78,59,.3)]">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                    </span>
                    <h3 class="mt-4 text-[16px] font-extrabold tracking-[-0.02em] text-slate-950">{{ $title }}</h3>
                    <p class="mt-2 text-[12.5px] leading-6 text-slate-600">{{ $desc }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- DUAL MODE --}}
<section id="syariah" class="relative overflow-hidden bg-emerald-700 py-20 text-white sm:py-24">
    <div class="soft-grid absolute inset-0 opacity-40"></div>
    <div class="absolute -right-24 top-0 h-80 w-80 rounded-full bg-emerald-300/15 blur-3xl"></div>
    <div class="relative mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="grid items-center gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:gap-14">
            <div class="reveal">
                <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-100/80">Dual Mode</p>
                <h2 class="max-w-[440px] text-[34px] font-extrabold leading-[1.1] tracking-[-0.045em] sm:text-[43px]">
                    Konvensional &amp; Syariah,<br> satu platform.
                </h2>
                <p class="mt-4 max-w-[420px] text-[13.5px] leading-7 text-emerald-50/85">
                    Kelola koperasi konvensional dan syariah secara bersamaan dengan sistem yang fleksibel dan sesuai kebutuhan.
                </p>
                <a href="#showcase" class="mt-7 inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-3 text-[12px] font-bold text-white transition hover:bg-white/15">
                    Pelajari Lebih Lanjut
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="reveal rounded-2xl bg-white p-6 text-slate-900 shadow-[0_22px_50px_-30px_rgba(6,78,59,.65)]">
                    <div class="flex items-center justify-between">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $icons['building'] !!}</svg>
                        </span>
                        <span class="text-[9px] font-extrabold uppercase tracking-[0.16em] text-slate-400">Konvensional</span>
                    </div>
                    <h3 class="mt-4 text-lg font-extrabold tracking-[-0.03em]">Standar koperasi umum</h3>
                    <ul class="mt-4 space-y-2.5 text-[12px] text-slate-600">
                        @foreach (['Pinjaman Flat', 'Pinjaman Efektif', 'Pinjaman Anuitas', 'Bunga Simpanan'] as $item)
                            <li class="flex items-center gap-2"><svg class="h-3.5 w-3.5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="reveal rounded-2xl bg-white p-6 text-slate-900 shadow-[0_22px_50px_-30px_rgba(6,78,59,.65)]">
                    <div class="flex items-center justify-between">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $icons['moon'] !!}</svg>
                        </span>
                        <span class="text-[9px] font-extrabold uppercase tracking-[0.16em] text-slate-400">Syariah</span>
                    </div>
                    <h3 class="mt-4 text-lg font-extrabold tracking-[-0.03em]">Akad sesuai kebutuhan</h3>
                    <ul class="mt-4 grid grid-cols-2 gap-x-3 gap-y-2.5 text-[12px] text-slate-600">
                        @foreach (['Murabahah', 'Mudharabah', 'Musyarakah', 'Ijarah', 'IMBT', 'Qardh', 'Rahn', 'Salam', 'Istishna', 'Wadiah'] as $item)
                            <li class="flex items-center gap-1.5"><svg class="h-3 w-3 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- SHOWCASE --}}
<section id="showcase" class="py-20 sm:py-24" x-data="{ tab: 'dashboard' }">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">Showcase Produk</p>
            <h2 class="text-[32px] font-extrabold leading-[1.12] tracking-[-0.045em] text-slate-950 sm:text-[40px]">Tampilan aplikasi yang profesional</h2>
            <p class="mt-4 text-[14px] leading-7 text-slate-600">Antarmuka modern dan mudah digunakan untuk pengelolaan koperasi yang lebih efisien.</p>
        </div>

        <div class="reveal mt-8 flex flex-wrap justify-center gap-1.5 rounded-full bg-[#f2f8f5] p-1.5">
            @foreach ([
                'dashboard' => ['Dashboard', '02-dashboard.png'],
                'simpanan' => ['Simpanan', '05-simpanan.png'],
                'pinjaman' => ['Pinjaman', '07-pinjaman.png'],
                'laporan' => ['Laporan', '16-laporan-keuangan.png'],
            ] as $key => [$label, $image])
                <button type="button" @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-950'"
                        class="rounded-full px-4 py-2 text-[11.5px] font-bold transition sm:px-5">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="mt-8 grid items-center gap-8 lg:grid-cols-[1.18fr_.82fr] lg:gap-12">
            <div class="screen-frame reveal overflow-hidden rounded-[22px] border border-slate-200/80 bg-white p-1.5">
                @foreach (['dashboard' => '02-dashboard.png', 'simpanan' => '05-simpanan.png', 'pinjaman' => '07-pinjaman.png', 'laporan' => '16-laporan-keuangan.png'] as $key => $image)
                    <img x-show="tab === '{{ $key }}'" @if($key !== 'dashboard') x-cloak @endif
                         src="{{ asset('marketing/screens/'.$image) }}"
                         alt="Tampilan {{ $key }} aplikasi KoperasiApp"
                         class="h-auto w-full rounded-[17px]" width="2160" height="1350" loading="lazy">
                @endforeach
            </div>

            <div class="reveal">
                <p class="text-[10.5px] font-extrabold uppercase tracking-[0.2em] text-emerald-700">Satu dashboard, semua terkendali</p>
                <h3 class="mt-3 text-[25px] font-extrabold leading-tight tracking-[-0.04em] text-slate-950">Dashboard Lengkap</h3>
                <p class="mt-3 text-[13px] leading-7 text-slate-600">Pantau kinerja koperasi secara real-time melalui dashboard yang informatif.</p>

                <div class="mt-6">
                    @foreach ([
                        ['chart', 'Grafik Interaktif', 'Lihat tren simpanan, pembiayaan, dan aktivitas koperasi.'],
                        ['wallet', 'Ringkasan Keuangan', 'Saldo, outstanding, dan performa unit usaha dalam satu pandangan.'],
                        ['clock', 'Aktivitas Terbaru', 'Riwayat transaksi dan persetujuan terbaru selalu terlihat.'],
                    ] as [$icon, $title, $desc])
                        <div class="benefit-line flex gap-3 py-4 first:pt-0 last:pb-0">
                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                            </span>
                            <div>
                                <h4 class="text-[12.5px] font-extrabold text-slate-900">{{ $title }}</h4>
                                <p class="mt-1 text-[11.5px] leading-5 text-slate-500">{{ $desc }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ACCOUNTING --}}
<section class="bg-[#f6faf8] py-20 sm:py-24">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">Akuntansi</p>
            <h2 class="text-[32px] font-extrabold leading-[1.12] tracking-[-0.045em] text-slate-950 sm:text-[40px]">Angka operasional terhubung dengan laporan keuangan.</h2>
            <p class="mt-4 text-[14px] leading-7 text-slate-600">Setiap transaksi otomatis membentuk jurnal dan laporan yang siap ditinjau.</p>
        </div>

        <div class="mt-10 grid items-center gap-6 lg:grid-cols-[1.25fr_.75fr]">
            <div class="screen-frame reveal overflow-hidden rounded-[20px] border border-slate-200/80 bg-white p-1.5">
                <img src="{{ asset('marketing/screens/12-jurnal.png') }}"
                     alt="Jurnal transaksi koperasi dengan debit dan kredit otomatis"
                     class="h-auto w-full rounded-[15px]" width="2160" height="1350" loading="lazy">
            </div>

            <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                @foreach ([
                    ['calculator', 'Neraca', 'Seimbang & akurat', 'Posisi aset, kewajiban, dan ekuitas koperasi.'],
                    ['chart', 'Laba Rugi', 'Transparan', 'Pendapatan, beban, dan SHU berjalan.'],
                    ['wallet', 'Arus Kas', 'Terkendali', 'Arus kas masuk, keluar, dan saldo bersih.'],
                ] as [$icon, $title, $badge, $desc])
                    <div class="reveal flex items-start gap-3 rounded-2xl border border-emerald-950/[0.06] bg-white p-4">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-[13px] font-extrabold text-slate-900">{{ $title }}</h3>
                                <span class="rounded-full bg-emerald-50 px-1.5 py-0.5 text-[8.5px] font-bold text-emerald-700">{{ $badge }}</span>
                            </div>
                            <p class="mt-1 text-[11px] leading-5 text-slate-500">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- SECURITY --}}
<section class="py-20 sm:py-24">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">Keamanan &amp; Tata Kelola</p>
            <h2 class="text-[32px] font-extrabold leading-[1.12] tracking-[-0.045em] text-slate-950 sm:text-[40px]">Data dan sistem tetap dalam kendali koperasi.</h2>
        </div>

        <div class="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($security as [$icon, $title, $desc])
                <div class="reveal rounded-2xl border border-slate-200/80 bg-white p-4">
                    <span class="grid h-9 w-9 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                    </span>
                    <h3 class="mt-3 text-[11.5px] font-extrabold leading-snug text-slate-900">{{ $title }}</h3>
                    <p class="mt-1.5 text-[10.5px] leading-5 text-slate-500">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- INSTALL --}}
<section class="border-y border-emerald-100/70 bg-[#f3faf7] py-16">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="reveal text-center">
            <p class="text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">Mudah Diinstal</p>
            <h2 class="mt-3 text-[25px] font-extrabold tracking-[-0.04em] text-slate-950 sm:text-[30px]">Persiapkan server, instal dan mulai operasional.</h2>
        </div>
        <div class="relative mx-auto mt-9 grid max-w-4xl gap-7 sm:grid-cols-3">
            <div class="absolute left-[16.66%] right-[16.66%] top-4 hidden h-px bg-emerald-200 sm:block"></div>
            @foreach ([
                ['1', 'Persiapkan Server dan Database', 'Siapkan hosting atau server lokal beserta database MySQL.'],
                ['2', 'Instalasi & Aktivasi Lisensi', 'Jalankan installer, hubungkan domain, dan aktivasi lisensi.'],
                ['3', 'Konfigurasi & Mulai Operasional', 'Atur produk, pengguna, dan mulai kelola koperasi.'],
            ] as [$num, $title, $desc])
                <div class="relative text-center">
                    <span class="relative z-10 mx-auto grid h-8 w-8 place-items-center rounded-full bg-emerald-600 text-[11px] font-extrabold text-white shadow-[0_0_0_5px_#f3faf7]">{{ $num }}</span>
                    <h3 class="mt-4 text-[12px] font-extrabold text-slate-900">{{ $title }}</h3>
                    <p class="mx-auto mt-1.5 max-w-[230px] text-[10.5px] leading-5 text-slate-500">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- PRICING --}}
<section id="harga" class="py-20 sm:py-24">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">Harga &amp; Lisensi</p>
            <h2 class="text-[32px] font-extrabold leading-[1.12] tracking-[-0.045em] text-slate-950 sm:text-[40px]">Pilih paket yang sesuai dengan kebutuhan koperasi Anda.</h2>
        </div>

        <div class="mx-auto mt-10 grid max-w-5xl gap-4 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <div class="reveal relative flex flex-col rounded-2xl border p-6 {{ $plan['featured'] ? 'border-emerald-500/70 bg-emerald-50/50 shadow-[0_18px_40px_-28px_rgba(5,150,105,.55)]' : 'border-slate-200 bg-white' }}">
                    @if ($plan['featured'])
                        <span class="absolute left-1/2 top-0 -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-600 px-3 py-1 text-[9px] font-extrabold uppercase tracking-[0.12em] text-white">Paling Populer</span>
                    @endif
                    <div class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-slate-400">{{ $plan['label'] }}</div>
                    <h3 class="mt-2 text-[31px] font-extrabold tracking-[-0.045em] text-slate-950">{{ $plan['name'] }}</h3>
                    <p class="mt-2 text-[11.5px] leading-5 text-slate-500">{{ $plan['desc'] }}</p>
                    <a href="{{ $waPrice }}" target="_blank" rel="noopener"
                       class="mt-5 inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-[11.5px] font-bold transition {{ $plan['featured'] ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'border border-slate-200 text-slate-700 hover:border-emerald-200 hover:text-emerald-700' }}">
                        {{ $plan['cta'] }}
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <ul class="mt-5 space-y-2.5 border-t border-slate-200/70 pt-5 text-[11.5px] text-slate-600">
                        @foreach ($plan['points'] as $point)
                            <li class="flex items-start gap-2"><svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <p class="mt-5 text-center text-[10px] text-slate-400">Harga menyesuaikan kebutuhan implementasi. Konsultasi gratis tanpa komitmen.</p>
    </div>
</section>

{{-- FAQ --}}
<section id="faq" class="bg-[#f6faf8] py-20 sm:py-24">
    <div class="mx-auto max-w-[1120px] px-5 sm:px-7 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-[.72fr_1.28fr] lg:gap-12">
            <div class="reveal">
                <p class="mb-4 text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">FAQ</p>
                <h2 class="max-w-[330px] text-[31px] font-extrabold leading-[1.12] tracking-[-0.045em] text-slate-950">Pertanyaan yang sering diajukan.</h2>
                <div class="relative mt-7 overflow-hidden rounded-2xl bg-emerald-600 p-6 text-white">
                    <div class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/10"></div>
                    <div class="absolute -bottom-10 -left-8 h-28 w-28 rounded-full bg-emerald-400/20"></div>
                    <span class="relative grid h-11 w-11 place-items-center rounded-full bg-white/15">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $icons['chat'] !!}</svg>
                    </span>
                    <h3 class="relative mt-4 text-[17px] font-extrabold leading-snug">Butuh bantuan memilih paket?</h3>
                    <p class="relative mt-1.5 text-[11px] leading-5 text-emerald-50/85">Tim kami siap membantu menyesuaikan dengan kebutuhan koperasi Anda.</p>
                    <a href="{{ $waDemo }}" target="_blank" rel="noopener" class="relative mt-4 inline-flex items-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-[10.5px] font-extrabold text-emerald-700 transition hover:bg-emerald-50">
                        Hubungi via WhatsApp
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </div>

            <div class="reveal space-y-2.5">
                @foreach ($faqs as [$question, $answer])
                    <details class="faq group overflow-hidden rounded-xl border border-slate-200/90 bg-white transition hover:border-emerald-200">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-[12.5px] font-bold text-slate-800">
                            <span>{{ $question }}</span>
                            <span class="faq-plus grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-700 transition-transform">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
                            </span>
                        </summary>
                        <div class="px-5 pb-4 text-[11.5px] leading-6 text-slate-500">{{ $answer }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="relative overflow-hidden bg-emerald-700 py-16 text-white sm:py-20">
    <svg class="pointer-events-none absolute inset-y-0 right-0 h-full w-[58%] opacity-[0.13]" viewBox="0 0 600 300" fill="currentColor" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 300V190h38v-32h42v44h30V95h44v67h33V48h55v114h30V125h48v75h35V82h52v108h30v-40h41v50h32v-90h50v140H0z"/>
    </svg>
    <div class="relative mx-auto flex max-w-[1120px] flex-col items-start justify-between gap-7 px-5 sm:px-7 lg:flex-row lg:items-center lg:px-8">
        <div>
            <p class="text-[10.5px] font-extrabold uppercase tracking-[0.22em] text-emerald-100/75">Mulai Transformasi</p>
            <h2 class="mt-3 max-w-[560px] text-[30px] font-extrabold leading-[1.12] tracking-[-0.045em] sm:text-[38px]">Saatnya koperasi bekerja lebih terintegrasi.</h2>
            <p class="mt-3 text-[12.5px] text-emerald-50/80">Kelola seluruh operasional koperasi dengan solusi modern dan terpercaya.</p>
        </div>
        <a href="{{ $waDemo }}" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white px-5 py-3.5 text-[12px] font-extrabold text-emerald-800 shadow-lg shadow-emerald-950/10 transition hover:-translate-y-0.5 hover:bg-emerald-50">
            Jadwalkan Demo
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
</section>

{{-- FOOTER --}}
<footer class="bg-[#0b211e] py-12 text-slate-400">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-7 lg:px-8">
        <div class="grid gap-8 border-b border-white/10 pb-9 sm:grid-cols-2 lg:grid-cols-[1.5fr_.8fr_.9fr_1fr]">
            <div>
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-[11px] bg-emerald-600 text-sm font-extrabold text-white">K</span>
                    <span class="text-[18px] font-extrabold tracking-[-0.03em] text-white">Koperasi<span class="text-emerald-400">App</span></span>
                </a>
                <p class="mt-4 max-w-[265px] text-[11px] leading-6 text-slate-400">Solusi lengkap untuk pengelolaan koperasi modern, konvensional dan syariah.</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp" class="grid h-7 w-7 place-items-center rounded-full border border-white/15 text-slate-300 transition hover:border-emerald-400 hover:text-emerald-400">
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $icons['chat'] !!}</svg>
                    </a>
                    <a href="mailto:support@whitelabel.co.id" aria-label="Email" class="grid h-7 w-7 place-items-center rounded-full border border-white/15 text-slate-300 transition hover:border-emerald-400 hover:text-emerald-400">
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $icons['mail'] !!}</svg>
                    </a>
                    <a href="{{ url('/docs') }}" aria-label="Dokumentasi" class="grid h-7 w-7 place-items-center rounded-full border border-white/15 text-slate-300 transition hover:border-emerald-400 hover:text-emerald-400">
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $icons['code'] !!}</svg>
                    </a>
                </div>
                <p class="mt-4 text-[10.5px] text-slate-500">support@whitelabel.co.id<br>{{ config('support.whatsapp_display') }}</p>
            </div>

            <div>
                <h4 class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-white">Menu</h4>
                <ul class="mt-3 space-y-2 text-[11px]">
                    <li><a href="#fitur" class="transition hover:text-white">Fitur</a></li>
                    <li><a href="#harga" class="transition hover:text-white">Harga</a></li>
                    <li><a href="#faq" class="transition hover:text-white">FAQ</a></li>
                    <li><a href="{{ url('/blog') }}" class="transition hover:text-white">Blog</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-white">Dokumentasi</h4>
                <ul class="mt-3 space-y-2 text-[11px]">
                    <li><a href="{{ url('/docs') }}" class="transition hover:text-white">Panduan Instalasi</a></li>
                    <li><a href="{{ url('/docs') }}" class="transition hover:text-white">Dokumentasi</a></li>
                    <li><a href="{{ url('/demo') }}" class="transition hover:text-white">Demo Aplikasi</a></li>
                    <li><a href="{{ url('/admin') }}" class="transition hover:text-white">Login Admin</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-white">Kontak</h4>
                <ul class="mt-3 space-y-2.5 text-[11px]">
                    <li class="flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-white/5"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $icons['mail'] !!}</svg></span><a href="mailto:support@whitelabel.co.id" class="hover:text-white">support@whitelabel.co.id</a></li>
                    <li class="flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-white/5"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $icons['chat'] !!}</svg></span><a href="{{ $wa }}" target="_blank" rel="noopener" class="hover:text-white">{{ config('support.whatsapp_display') }}</a></li>
                    <li class="flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-white/5"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $icons['clock'] !!}</svg></span><span>Respon &lt; 5 menit</span></li>
                </ul>
            </div>
        </div>

        <div class="flex flex-col items-start justify-between gap-3 pt-6 text-[10px] text-slate-500 sm:flex-row sm:items-center">
            <p>© {{ date('Y') }} KoperasiApp. Semua hak dilindungi.</p>
            <div class="flex flex-wrap gap-4">
                <a href="{{ url('/sitemap.xml') }}" class="hover:text-slate-300">Sitemap</a>
                <a href="{{ url('/robots.txt') }}" class="hover:text-slate-300">Robots</a>
                <a href="{{ url('/docs') }}" class="hover:text-slate-300">Kebijakan Privasi</a>
                <a href="{{ url('/docs') }}" class="hover:text-slate-300">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </div>
</footer>

<script>
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.reveal').forEach((el) => revealObserver.observe(el));
</script>

</body>
</html>
