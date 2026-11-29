<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>@yield('title', 'Admin Panel') - POKJA HIMA IF</title>
    
    <!-- Favicon & Web Icons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    <!-- Google Font: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600;1,700;1,800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        hima: {
                            'blue-light': '#2A82C6',
                            'blue-dark': '#1A467C',
                            'red-light': '#CA2C2A',
                            'red-dark': '#901C1A',
                        }
                    }
                }
            }
        }

        function toggleDesktopSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            if (!sidebar) return;
            const isCollapsed = sidebar.classList.contains('lg:w-0');
            if (isCollapsed) {
                sidebar.classList.remove('lg:w-0', 'lg:-translate-x-full', 'lg:overflow-hidden', 'lg:border-r-0');
                sidebar.classList.add('lg:w-64', 'lg:translate-x-0');
                localStorage.setItem('admin_sidebar_desktop', 'open');
            } else {
                sidebar.classList.remove('lg:w-64', 'lg:translate-x-0');
                sidebar.classList.add('lg:w-0', 'lg:-translate-x-full', 'lg:overflow-hidden', 'lg:border-r-0');
                localStorage.setItem('admin_sidebar_desktop', 'closed');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (window.innerWidth >= 1024) {
                const savedState = localStorage.getItem('admin_sidebar_desktop');
                const sidebar = document.getElementById('admin-sidebar');
                if (sidebar && savedState === 'closed') {
                    sidebar.classList.remove('lg:w-64', 'lg:translate-x-0');
                    sidebar.classList.add('lg:w-0', 'lg:-translate-x-full', 'lg:overflow-hidden', 'lg:border-r-0');
                }
            }
        });
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #E8F2FA;
            background-image: radial-gradient(#1A467C 1.2px, transparent 1.2px);
            background-size: 24px 24px;
        }

        .btn-smooth {
            transition: transform 0.15s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.15s cubic-bezier(0.2, 0.8, 0.2, 1), background-color 0.15s ease;
        }
        .btn-smooth:hover {
            transform: translate(-2px, -2px);
        }
        .btn-smooth:active {
            transform: translate(2px, 2px);
        }

        /* Solid Spring Slam Toast Animation (ZERO Opacity Fade) */
        @keyframes toastSlamIn {
            0% {
                transform: translateY(-140%) scale(0.92);
            }
            65% {
                transform: translateY(10px) scale(1.02);
            }
            85% {
                transform: translateY(-4px) scale(0.99);
            }
            100% {
                transform: translateY(0) scale(1);
            }
        }
        @keyframes toastSlamOut {
            0% {
                transform: translateY(0) scale(1);
            }
            100% {
                transform: translateY(-160%) scale(0.88);
            }
        }

        /* Staggered Solid Spring Tactile Slam (ZERO Opacity Fade) */
        @keyframes tactileSnapDown {
            0% {
                transform: translateY(-28px) scale(0.96);
            }
            60% {
                transform: translateY(6px) scale(1.012);
            }
            85% {
                transform: translateY(-2px) scale(0.998);
            }
            100% {
                transform: translateY(0) scale(1);
            }
        }
        .snap-in-1 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.03s both; }
        .snap-in-2 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.09s both; }
        .snap-in-3 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.15s both; }
        .snap-in-4 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.21s both; }
        .snap-in-5 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.27s both; }
        .snap-in-6 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.33s both; }
        .snap-in-7 { animation: tactileSnapDown 0.35s cubic-bezier(0.18, 0.89, 0.32, 1.28) 0.39s both; }
    </style>
</head>
<body class="text-[#000000] h-screen overflow-hidden flex flex-col antialiased selection:bg-[#2A82C6] selection:text-white">

    <!-- ============================================================== -->
    <!-- FLOATING NEUBRUTALISM TOAST NOTIFICATION (Solid Spring Slam)   -->
    <!-- ============================================================== -->
    @if (session('success') || session('error'))
        <div 
            id="toast-notification"
            role="alert"
            class="fixed top-4 right-4 sm:top-6 sm:right-6 z-[100] w-[calc(100%-2rem)] sm:w-96 bg-white border-[3px] border-[#000000] shadow-[6px_6px_0px_0px_#000000] p-4 text-[#000000]"
            style="animation: toastSlamIn 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-2.5 min-w-0">
                    @if (session('success'))
                        <div class="shrink-0 w-8 h-8 bg-[#15803d] border-2 border-[#000000] flex items-center justify-center text-white font-black text-sm shadow-[2px_2px_0px_0px_#000000]">
                            ✓
                        </div>
                        <div class="min-w-0">
                            <span class="inline-block bg-[#15803d] text-white text-[10px] font-black px-1.5 py-0.5 uppercase tracking-wider border border-[#000000]">SUKSES</span>
                            <p class="font-bold text-xs sm:text-sm text-gray-900 mt-1 leading-snug break-words">
                                {{ session('success') }}
                            </p>
                        </div>
                    @else
                        <div class="shrink-0 w-8 h-8 bg-[#CA2C2A] border-2 border-[#000000] flex items-center justify-center text-white font-black text-sm shadow-[2px_2px_0px_0px_#000000]">
                            ✕
                        </div>
                        <div class="min-w-0">
                            <span class="inline-block bg-[#CA2C2A] text-white text-[10px] font-black px-1.5 py-0.5 uppercase tracking-wider border border-[#000000]">ERROR</span>
                            <p class="font-bold text-xs sm:text-sm text-gray-900 mt-1 leading-snug break-words">
                                {{ session('error') }}
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Close Button -->
                <button 
                    type="button" 
                    onclick="dismissToast()" 
                    class="shrink-0 w-7 h-7 bg-white hover:bg-gray-100 border-2 border-[#000000] flex items-center justify-center text-xs font-black shadow-[2px_2px_0px_0px_#000000] active:translate-x-0.5 active:translate-y-0.5 active:shadow-none transition-all cursor-pointer"
                    title="Tutup Notifikasi"
                >
                    ✕
                </button>
            </div>
        </div>

        <script>
            function dismissToast() {
                const toast = document.getElementById('toast-notification');
                if (!toast) return;
                toast.style.animation = 'toastSlamOut 0.25s cubic-bezier(0.6, -0.28, 0.735, 0.045) forwards';
                setTimeout(() => toast.remove(), 260);
            }

            // Otomatis tutup setelah 4.5 detik
            setTimeout(() => {
                dismissToast();
            }, 4500);
        </script>
    @endif

    @php
        $isPointKuMode = request()->routeIs('admin.poin.*');
        $isKuesionerMode = request()->routeIs('admin.kuesioner.*');
    @endphp

    <div class="flex flex-1 h-screen overflow-hidden relative">

        <!-- Sidebar Navigation (Desktop Fixed Pinned Neubrutalism, Hidden on Mobile) -->
        <aside 
            id="admin-sidebar" 
            class="hidden lg:flex flex-col justify-between h-screen z-40 w-64 bg-[#1A467C] text-white transition-all duration-200 ease-in-out border-r-2 border-[#000000] shrink-0"
        >
            <div class="flex flex-col flex-1 min-h-0 overflow-y-auto w-64">
                <!-- Brand Header in Sidebar with Logo -->
                <div class="h-16 flex items-center justify-between px-4 bg-[#0F2A4A] border-b-2 border-[#000000] shrink-0">
                    <div class="flex items-center gap-2.5">
                        <img 
                            src="{{ asset('logo/logo.png') }}" 
                            alt="Logo HIMA IF" 
                            class="w-9 h-9 object-contain bg-white p-1 border-2 border-white"
                        >
                        <div>
                            <span class="font-black text-xs uppercase tracking-wider text-white block">POKJA HIMA IF</span>
                            <span class="text-[10px] {{ ($isPointKuMode || $isKuesionerMode) ? 'text-amber-400' : 'text-[#2A82C6]' }} font-bold uppercase tracking-wider block">
                                {{ $isPointKuMode ? 'PointKu Panel' : ($isKuesionerMode ? 'Kuesioner Panel' : 'Admin Panel') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Workspace Switcher Button (Tepat di bawah Brand Header Sidebar) -->
                <div class="px-3.5 pt-3.5 pb-2 border-b-2 border-[#000000] bg-[#0F2A4A]/60">
                    @if ($isPointKuMode || $isKuesionerMode)
                        <a 
                            href="{{ route('admin.dashboard') }}" 
                            class="btn-smooth w-full flex items-center justify-center gap-2 px-3 py-2.5 bg-white hover:bg-gray-100 text-[#1A467C] text-[11px] font-black uppercase tracking-wider border-2 border-black shadow-[3px_3px_0px_0px_#000000]"
                            title="Kembali ke Panel Pendaftaran & Presensi POKJA"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Panel Pendaftaran</span>
                        </a>
                    @else
                        <div class="space-y-2">
                            <a 
                                href="{{ route('admin.poin.index') }}" 
                                class="btn-smooth w-full flex items-center justify-center gap-2 px-3 py-2.5 bg-amber-400 hover:bg-amber-300 text-black text-[11px] font-black uppercase tracking-wider border-2 border-black shadow-[3px_3px_0px_0px_#000000]"
                                title="Buka Overview & Manajemen PointKu"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="square" stroke-width="2.5" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                </svg>
                                <span>Overview PointKu</span>
                            </a>

                            <a 
                                href="{{ route('admin.kuesioner.index') }}" 
                                class="btn-smooth w-full flex items-center justify-center gap-2 px-3 py-2.5 bg-sky-200 hover:bg-sky-100 text-black text-[11px] font-black uppercase tracking-wider border-2 border-black shadow-[3px_3px_0px_0px_#000000]"
                                title="Buka Overview & Manajemen Kuesioner"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="square" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                <span>Overview Kuesioner</span>
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Navigation Links -->
                <nav class="p-3.5 space-y-2 text-xs font-bold uppercase tracking-wider flex-1">
                    @if ($isPointKuMode)
                        <!-- MENU KHUSUS POINTKU PANEL -->
                        <div class="px-1 pb-1 text-[10px] font-black uppercase tracking-widest text-amber-300">
                            Menu PointKu
                        </div>

                        <!-- PointKu 1: Overview PointKu -->
                        <a 
                            href="{{ route('admin.poin.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.poin.index') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Overview Point</span>
                        </a>

                        <!-- PointKu 2: Daftar Mahasiswa / List Point -->
                        <a 
                            href="{{ route('admin.poin.mahasiswa') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.poin.mahasiswa') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                            <span>Daftar Point</span>
                        </a>

                        <!-- PointKu 3: Leaderboard Peringkat -->
                        <a 
                            href="{{ route('admin.poin.leaderboard') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.poin.leaderboard') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>Leaderboard</span>
                        </a>

                        <!-- PointKu 4: Log Aktivitas Point -->
                        <a 
                            href="{{ route('admin.poin.aktivitas') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.poin.aktivitas') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Log Aktivitas</span>
                        </a>
                    @elseif ($isKuesionerMode)
                        <!-- MENU KHUSUS KUESIONER PANEL -->
                        <div class="px-1 pb-1 text-[10px] font-black uppercase tracking-widest text-amber-300">
                            Menu Kuesioner
                        </div>

                        <a 
                            href="{{ route('admin.kuesioner.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.kuesioner.index') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Overview Kuesioner</span>
                        </a>

                        <a 
                            href="{{ route('admin.kuesioner.pertanyaan') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.kuesioner.pertanyaan') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Kelola Pertanyaan</span>
                        </a>

                        <a 
                            href="{{ route('admin.kuesioner.rekap') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.kuesioner.rekap') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            <span>Rekap Jawaban</span>
                        </a>
                    @else
                        <!-- MENU PANEL UTAMA POKJA -->
                        <!-- Menu 1: Data Pendaftar -->
                        <a 
                            href="{{ route('admin.dashboard') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.pendaftar.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                            <span>Data Pendaftar</span>
                        </a>

                        <!-- Menu 2: Presensi Kelas 7 Pertemuan -->
                        <a 
                            href="{{ route('admin.presensi.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.presensi.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            <span>Presensi Kelas</span>
                        </a>

                        <!-- Menu 3: Kelola Kelas -->
                        <a 
                            href="{{ route('admin.kelas.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.kelas.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            <span>Kelola Kelas</span>
                        </a>

                        @if (Auth::user()?->isSuperAdmin())
                            <!-- Menu 3.5: Kelola Kelompok (Khusus Super Admin) -->
                            <a 
                                href="{{ route('admin.kelompok.index') }}" 
                                class="flex items-center justify-between gap-2 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.kelompok.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="square" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span class="truncate">Kelola Kelompok</span>
                                </span>
                                <span class="bg-amber-400 text-black border border-black px-1 py-0.2 text-[9px] font-black shrink-0">SU</span>
                            </a>
                        @endif

                        @php
                            try {
                                $proposalPendingBadge = \App\Models\Kelompok::where('status_proposal', \App\Models\Kelompok::PROPOSAL_STATUS_MENUNGGU)->count();
                            } catch (\Throwable $e) {
                                $proposalPendingBadge = 0;
                            }
                        @endphp
                        <!-- Menu 3.6: Review & ACC Proposal PKM (Semua Admin) -->
                        <a 
                            href="{{ route('admin.proposal.index') }}" 
                            class="flex items-center justify-between gap-2 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.proposal.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="square" stroke-width="2.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                <span class="truncate">Proposal PKM</span>
                            </span>
                            @if ($proposalPendingBadge > 0)
                                <span class="bg-amber-400 text-black border border-black px-1.5 py-0.2 font-mono text-[10px] font-black shrink-0">{{ $proposalPendingBadge }}</span>
                            @endif
                        </a>

                        <!-- Menu 4: Kelola Admin -->
                        <a 
                            href="{{ route('admin.users.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.users.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Kelola Admin</span>
                        </a>

                        <!-- Menu 5: Kuesioner -->
                        <a 
                            href="{{ route('admin.kuesioner.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.kuesioner.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            <span>Kuesioner</span>
                        </a>

                        <!-- Menu 6: Pengaturan Acara -->
                        <a 
                            href="{{ route('admin.pengaturan.index') }}" 
                            class="flex items-center gap-3 px-3.5 py-3 border-2 transition {{ request()->routeIs('admin.pengaturan.*') ? 'bg-[#2A82C6] border-white text-white shadow-[3px_3px_0px_0px_#000000]' : 'border-transparent text-gray-200 hover:bg-[#0F2A4A] hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Pengaturan Acara</span>
                        </a>
                    @endif
                </nav>
            </div>

            <!-- Sidebar Footer (Interactive Profile Card docked at the bottom) -->
            <div class="w-64 p-3.5 border-t-2 border-[#000000] bg-[#0F2A4A] shrink-0">
                @php
                    $authAdmin = Auth::user();
                    $authAvatar = $authAdmin?->avatarUrl();
                @endphp
                <a 
                    href="{{ $authAdmin ? route('admin.users.edit', $authAdmin->id) : '#' }}" 
                    class="flex items-center gap-2.5 p-2 bg-[#1A467C] hover:bg-[#2A82C6] border-2 border-white transition shadow-[2px_2px_0px_0px_#000000] group"
                    title="Klik untuk Pengaturan Profil Saya"
                >
                    <div class="w-9 h-9 bg-[#2A82C6] text-white border-2 border-white flex items-center justify-center font-black text-xs shrink-0 overflow-hidden">
                        @if ($authAvatar)
                            <img src="{{ $authAvatar }}" alt="Avatar" class="w-full h-full object-cover">
                        @else
                            {{ $authAdmin ? $authAdmin->initials() : 'AD' }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1">
                            <p class="font-black text-xs text-white truncate">{{ $authAdmin->name ?? 'Administrator' }}</p>
                        </div>
                        <p class="truncate text-[10px] text-blue-100 font-mono">{{ $authAdmin->email ?? 'admin@pokja.com' }}</p>
                        <span class="inline-block mt-0.5 text-[9px] font-black uppercase px-1.5 py-0.2 border border-black {{ $authAdmin?->isSuperAdmin() ? 'bg-amber-400 text-black' : 'bg-white text-[#1A467C]' }}">
                            {{ $authAdmin?->isSuperAdmin() ? 'SUPER ADMIN' : 'PROFIL SAYA' }}
                        </span>
                    </div>
                </a>
            </div>
        </aside>

        <!-- Main Content Area (Scrolls Independently, Keeps Sidebar & Header Locked) -->
        <div class="flex-1 flex flex-col h-screen overflow-y-auto min-w-0 transition-all duration-200">

            <!-- Top Header (Always Sticky at Top) -->
            <header class="bg-white border-b-2 border-[#1A467C] h-16 flex items-center justify-between px-3 sm:px-6 lg:px-8 sticky top-0 z-30 shadow-[0_2px_0px_0px_#1A467C] shrink-0">
                <!-- Left: Desktop Toggle / Mobile Brand -->
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <!-- Desktop Sidebar Toggle Button -->
                    <button 
                        type="button" 
                        onclick="toggleDesktopSidebar()" 
                        class="btn-smooth hidden lg:inline-flex p-2 bg-white border-2 border-[#1A467C] text-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C] cursor-pointer"
                        title="Buka / Tutup Sidebar"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="square" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <!-- Mobile Brand Icon & Title -->
                    <div class="flex items-center gap-2 lg:hidden">
                        <img 
                            src="{{ asset('logo/logo.png') }}" 
                            alt="Logo HIMA IF" 
                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain bg-white p-0.5 border border-[#1A467C] shrink-0"
                        >
                        <div class="min-w-0">
                            <span class="font-black text-[11px] text-[#1A467C] leading-none block uppercase truncate">POKJA HIMA IF</span>
                            <span class="text-[9px] font-bold text-[#CA2C2A] leading-none block uppercase truncate mt-0.5">@yield('header_title', 'Admin Panel')</span>
                        </div>
                    </div>

                    <!-- Desktop Header Title -->
                    <h2 class="hidden lg:block text-sm lg:text-base font-black text-[#1A467C] uppercase tracking-wide truncate">
                        @yield('header_title', 'Dashboard')
                    </h2>
                </div>

                <!-- Right: Profile Button, External Link & Logout -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    @if (Auth::check())
                        <a 
                            href="{{ route('admin.users.edit', Auth::id()) }}" 
                            class="btn-smooth inline-flex items-center gap-1.5 px-2 py-1 sm:px-2.5 sm:py-1 border-2 border-[#1A467C] text-[11px] sm:text-xs font-black uppercase tracking-wider text-[#1A467C] bg-[#F8FBFE] hover:bg-blue-50 shadow-[2px_2px_0px_0px_#1A467C]"
                            title="Pengaturan Profil Saya"
                        >
                            <div class="w-5 h-5 sm:w-6 sm:h-6 bg-[#2A82C6] text-white border border-[#1A467C] flex items-center justify-center font-black text-[10px] shrink-0 overflow-hidden">
                                @if (Auth::user()->avatarUrl())
                                    <img src="{{ Auth::user()->avatarUrl() }}" alt="Avatar" class="w-full h-full object-cover">
                                @else
                                    {{ Auth::user()->initials() }}
                                @endif
                            </div>
                            <span class="hidden md:inline">Profil Saya</span>
                        </a>
                    @endif

                    <a 
                        href="{{ route('pendaftaran.index') }}" 
                        target="_blank" 
                        class="btn-smooth inline-flex items-center gap-1 px-2.5 py-1.5 sm:px-3 sm:py-1.5 border-2 border-[#1A467C] text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#1A467C] bg-white shadow-[2px_2px_0px_0px_#1A467C]"
                        title="Buka Halaman Form Pendaftaran"
                    >
                        <span class="hidden sm:inline">Lihat Form</span>
                        <span class="sm:hidden">Web</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="square" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>

                    <button 
                        type="button" 
                        onclick="openAdminLogoutModal()"
                        class="btn-smooth px-3 py-1.5 sm:px-3.5 sm:py-1.5 bg-[#CA2C2A] hover:bg-[#901C1A] active:bg-[#901C1A] text-white text-[11px] sm:text-xs font-bold uppercase tracking-wider border-2 border-[#901C1A] shadow-[2px_2px_0px_0px_#901C1A] cursor-pointer"
                    >
                        Keluar
                    </button>
                </div>
            </header>

            <!-- Page Body Content (Added pb-28 for mobile so bottom toolbar never blocks content) -->
            <main class="flex-1 p-3 sm:p-6 lg:p-8 space-y-4 sm:space-y-6 pb-28 lg:pb-8">
                @yield('content')
            </main>

        </div>

    </div>

    <!-- ============================================================== -->
    <!-- MOBILE BOTTOM APP TOOLBAR (Fixed Neubrutalism Bottom Nav)       -->
    <!-- ============================================================== -->
    <nav 
        aria-label="Mobile Navigation Toolbar" 
        class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white border-t-2 border-[#1A467C] shadow-[0px_-4px_12px_rgba(26,70,124,0.15)] px-1 pt-1.5 pb-2 flex items-center justify-around overflow-x-auto"
    >
        @if ($isPointKuMode)
            <!-- Mobile PointKu Tab 1: Overview -->
            <a 
                href="{{ route('admin.poin.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.poin.index') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.poin.index') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.poin.index') ? 'font-black text-[#1A467C]' : '' }}">
                    Overview
                </span>
            </a>

            <!-- Mobile PointKu Tab 2: Daftar Point -->
            <a 
                href="{{ route('admin.poin.mahasiswa') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.poin.mahasiswa') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.poin.mahasiswa') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.poin.mahasiswa') ? 'font-black text-[#1A467C]' : '' }}">
                    Daftar
                </span>
            </a>

            <!-- Mobile PointKu Tab 3: Leaderboard -->
            <a 
                href="{{ route('admin.poin.leaderboard') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.poin.leaderboard') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.poin.leaderboard') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.poin.leaderboard') ? 'font-black text-[#1A467C]' : '' }}">
                    Rank
                </span>
            </a>

            <!-- Mobile PointKu Tab 4: Log Aktivitas -->
            <a 
                href="{{ route('admin.poin.aktivitas') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.poin.aktivitas') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.poin.aktivitas') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.poin.aktivitas') ? 'font-black text-[#1A467C]' : '' }}">
                    Aktivitas
                </span>
            </a>

            <!-- Mobile PointKu Tab 4: Kembali ke Panel Pendaftaran -->
            <a 
                href="{{ route('admin.dashboard') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 text-[#1A467C]"
            >
                <div class="p-1 border-2 bg-amber-400 text-black border-black shadow-[2px_2px_0px_0px_#000000]">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-black text-[#1A467C]">
                    Panel Utama
                </span>
            </a>
        @elseif ($isKuesionerMode)
            <!-- Mobile Kuesioner Tab 1: Overview -->
            <a 
                href="{{ route('admin.kuesioner.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.kuesioner.index') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.kuesioner.index') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.kuesioner.index') ? 'font-black text-[#1A467C]' : '' }}">
                    Overview
                </span>
            </a>

            <!-- Mobile Kuesioner Tab 2: Pertanyaan -->
            <a 
                href="{{ route('admin.kuesioner.pertanyaan') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.kuesioner.pertanyaan') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.kuesioner.pertanyaan') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.kuesioner.pertanyaan') ? 'font-black text-[#1A467C]' : '' }}">
                    Pertanyaan
                </span>
            </a>

            <!-- Mobile Kuesioner Tab 3: Rekap -->
            <a 
                href="{{ route('admin.kuesioner.rekap') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.kuesioner.rekap') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.kuesioner.rekap') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.kuesioner.rekap') ? 'font-black text-[#1A467C]' : '' }}">
                    Rekap
                </span>
            </a>

            <!-- Mobile Kuesioner Tab 4: Panel Utama -->
            <a 
                href="{{ route('admin.dashboard') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 text-[#1A467C]"
            >
                <div class="p-1 border-2 bg-amber-400 text-black border-black shadow-[2px_2px_0px_0px_#000000]">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-black text-[#1A467C]">
                    Panel Utama
                </span>
            </a>
        @else
            <!-- Tab 1: Data Pendaftar -->
            <a 
                href="{{ route('admin.dashboard') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.pendaftar.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.pendaftar.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.pendaftar.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Pendaftar
                </span>
            </a>

            <!-- Tab 2: Presensi Kelas -->
            <a 
                href="{{ route('admin.presensi.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.presensi.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.presensi.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.presensi.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Presensi
                </span>
            </a>

            <!-- Tab 3: Switch ke Overview PointKu -->
            <a 
                href="{{ route('admin.poin.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 text-[#1A467C]"
            >
                <div class="p-1 border-2 bg-amber-400 text-black border-black shadow-[2px_2px_0px_0px_#000000]">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-black text-[#1A467C]">
                    PointKu
                </span>
            </a>

            <!-- Tab 4: Kelola Kelas -->
            <a 
                href="{{ route('admin.kelas.index') }}" 
                class="flex-1 min-w-[44px] flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.kelas.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.kelas.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.kelas.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Kelas
                </span>
            </a>

            @if (Auth::user()?->isSuperAdmin())
                <!-- Tab 4.5: Kelola Kelompok (Khusus Super Admin) -->
                <a 
                    href="{{ route('admin.kelompok.index') }}" 
                    class="flex-1 min-w-[44px] flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.kelompok.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
                >
                    <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.kelompok.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="square" stroke-width="2.2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.kelompok.*') ? 'font-black text-[#1A467C]' : '' }}">
                        Tim
                    </span>
                </a>
            @endif

            <!-- Tab 4.6: Proposal PKM (Semua Admin) -->
            <a 
                href="{{ route('admin.proposal.index') }}" 
                class="flex-1 min-w-[44px] flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.proposal.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.proposal.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.proposal.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Proposal
                </span>
            </a>

            <!-- Tab 5: Kelola Admin -->
            <a 
                href="{{ route('admin.users.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.users.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.users.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.users.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Admin
                </span>
            </a>

            <!-- Tab 6: Kuesioner -->
            <a 
                href="{{ route('admin.kuesioner.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.kuesioner.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="square" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.kuesioner.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Kuesioner
                </span>
            </a>

            <!-- Tab 7: Pengaturan Acara -->
            <a 
                href="{{ route('admin.pengaturan.index') }}" 
                class="flex-1 flex flex-col items-center justify-center py-1 transition-all active:scale-95 {{ request()->routeIs('admin.pengaturan.*') ? 'text-[#1A467C]' : 'text-gray-500 hover:text-[#1A467C]' }}"
            >
                <div class="p-1 border-2 transition-all {{ request()->routeIs('admin.pengaturan.*') ? 'bg-[#2A82C6] text-white border-[#1A467C] shadow-[2px_2px_0px_0px_#1A467C]' : 'border-transparent text-gray-500' }}">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-width="2.2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="text-[9px] uppercase tracking-tight mt-0.5 font-bold {{ request()->routeIs('admin.pengaturan.*') ? 'font-black text-[#1A467C]' : '' }}">
                    Acara
                </span>
            </a>
        @endif
    </nav>

    <!-- ============================================================== -->
    <!-- MODAL KONFIRMASI LOGOUT ADMIN (Neubrutalism)                   -->
    <!-- ============================================================== -->
    <div id="admin-logout-modal" class="hidden fixed inset-0 z-50 bg-black/75 flex items-center justify-center p-4">
        <div class="bg-white border-[3px] border-black shadow-[8px_8px_0px_0px_#000000] max-w-sm w-full p-5 sm:p-6 text-center space-y-4">
            <div class="w-12 h-12 bg-[#CA2C2A] text-white border-2 border-black flex items-center justify-center mx-auto shadow-[3px_3px_0px_0px_#000000]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="square" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </div>
            <div>
                <h3 class="text-base sm:text-lg font-black uppercase text-gray-950 tracking-tight">Keluar dari Panel Admin?</h3>
                <p class="text-xs font-semibold text-gray-600 mt-1">
                    Anda harus login kembali untuk mengakses manajemen data pendaftar dan presensi POKJA.
                </p>
            </div>
            <div class="flex items-center gap-2.5 pt-2">
                <button 
                    type="button" 
                    onclick="closeAdminLogoutModal()" 
                    class="btn-smooth flex-1 py-2.5 bg-white hover:bg-gray-100 text-gray-900 border-2 border-black text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_#000000] cursor-pointer"
                >
                    Batal
                </button>
                <form action="{{ route('admin.logout') }}" method="POST" class="flex-1">
                    @csrf
                    <button 
                        type="submit" 
                        class="btn-smooth w-full py-2.5 bg-[#CA2C2A] hover:bg-[#901C1A] text-white border-2 border-black text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_#000000] cursor-pointer"
                    >
                        Ya, Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openAdminLogoutModal() {
            const modal = document.getElementById('admin-logout-modal');
            if (modal) modal.classList.remove('hidden');
        }

        function closeAdminLogoutModal() {
            const modal = document.getElementById('admin-logout-modal');
            if (modal) modal.classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeAdminLogoutModal();
            }
        });

        document.getElementById('admin-logout-modal')?.addEventListener('click', (e) => {
            if (e.target.id === 'admin-logout-modal') {
                closeAdminLogoutModal();
            }
        });
    </script>

</body>
</html>