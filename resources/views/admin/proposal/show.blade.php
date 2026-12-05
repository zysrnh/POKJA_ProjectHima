@extends('admin.layouts.app')

@section('title', 'Progress Proposal: ' . $kelompok->nama_kelompok)
@section('header_title', 'Detail Pengumpulan Progress Proposal')

@section('content')
@php
    $driveFolderUrl = $kelompok->proposalDriveFolderUrl();
    $formatNama = fn ($nama) => \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower(trim((string) $nama)));
@endphp
<div class="space-y-5 sm:space-y-6">

    <!-- Top Back & Sync Actions -->
    <div class="snap-in-1 flex flex-wrap items-center justify-between gap-3">
        <a
            href="{{ route('admin.proposal.index') }}"
            class="btn-smooth inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-100 text-gray-900 border-2 border-black text-xs font-black uppercase shadow-[3px_3px_0px_0px_#000000]"
        >
            <span>&larr; Kembali ke Daftar Proposal</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($driveFolderUrl)
                <a
                    href="{{ $driveFolderUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-smooth inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-300 hover:bg-amber-400 text-black border-2 border-black text-xs font-black uppercase shadow-[3px_3px_0px_0px_#000000]"
                >
                    Buka Folder Tim di Drive
                </a>
            @endif

            @if ($pendingDriveCount > 0)
                <form action="{{ route('admin.proposal.sync-drive', $kelompok->id) }}" method="POST" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="btn-smooth inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#1A467C] hover:bg-[#0F2A4A] text-white border-2 border-black text-xs font-black uppercase shadow-[3px_3px_0px_0px_#000000] cursor-pointer"
                    >
                        Sync Ulang ke Drive ({{ $pendingDriveCount }} File)
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Header Summary Card -->
    <div class="snap-in-1 bg-white border-2 border-black p-4 sm:p-6 shadow-[5px_5px_0px_0px_#000000] space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="bg-gray-100 border border-black px-2 py-0.5 font-mono text-xs font-black">{{ $kelompok->kode_invite }}</span>
                @if ($kelompok->proposalSubmissions->isNotEmpty())
                    <span class="bg-green-100 text-green-950 border-2 border-black px-2.5 py-0.5 text-xs font-black uppercase">
                        Sudah Mengumpulkan ({{ $kelompok->proposalSubmissions->count() }} File)
                    </span>
                @else
                    <span class="bg-gray-100 text-gray-700 border-2 border-black px-2.5 py-0.5 text-xs font-black uppercase">
                        Belum Mengumpulkan
                    </span>
                @endif
            </div>

            <span class="text-[11px] font-bold text-gray-600">
                Ketua: <strong class="text-gray-950">{{ $kelompok->ketua ? $formatNama($kelompok->ketua->nama) : '-' }}</strong>
                ({{ $kelompok->ketua->nim ?? '-' }} • {{ $kelompok->ketua->kelas ?? '-' }})
            </span>
        </div>

        <div>
            <h2 class="text-base sm:text-xl font-black uppercase text-[#1A467C]">
                {{ $kelompok->nama_kelompok }}
            </h2>
            <p class="text-xs sm:text-sm font-bold text-gray-900 mt-1">
                Judul Proposal: {{ $kelompok->judul_proposal ?: 'Belum diisi / belum ada unggahan draft' }}
            </p>
        </div>
    </div>

    <!-- Main 2-Column Area -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 items-start">

        <!-- Left 2 Cols: Submissions & Reviews Timeline -->
        <div class="lg:col-span-2 space-y-5">

            <!-- Card Riwayat Versi Draft Proposal -->
            <div class="snap-in-2 bg-white border-2 border-black shadow-[5px_5px_0px_0px_#000000] overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 border-b-2 border-black bg-[#0F2A4A] text-white flex items-center justify-between">
                    <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider">
                        Riwayat Pengumpulan Progress Proposal
                    </h3>
                    <span class="bg-white text-[#0F2A4A] border border-black px-2 py-0.5 font-mono text-[11px] font-black">
                        {{ $kelompok->proposalSubmissions->count() }} File
                    </span>
                </div>

                @if ($kelompok->proposalSubmissions->isEmpty())
                    <div class="p-6 text-center text-xs sm:text-sm font-semibold text-gray-600">
                        Kelompok ini belum mengunggah file progress proposal (PDF/DOCX).
                    </div>
                @else
                    <div class="divide-y-2 divide-gray-200">
                        @foreach ($kelompok->proposalSubmissions as $submission)
                            <div class="p-4 sm:p-5 {{ $loop->first ? 'bg-blue-50/50' : 'bg-white' }} space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="bg-[#1A467C] text-white border border-black px-2 py-0.5 font-mono text-xs font-black">
                                                FILE #{{ $submission->versi }}
                                            </span>
                                            @if ($submission->drive_url)
                                                <span class="bg-green-100 text-green-900 border border-black px-2 py-0.5 text-[10px] font-black uppercase">
                                                    Drive OK
                                                </span>
                                            @else
                                                <span class="bg-red-100 text-red-900 border border-black px-2 py-0.5 text-[10px] font-black uppercase">
                                                    Belum ke Drive
                                                </span>
                                            @endif
                                        </div>
                                        <h4 class="text-xs sm:text-sm font-black text-gray-950 mt-2">
                                            {{ $submission->judul_proposal }}
                                        </h4>
                                        <p class="text-[11px] font-mono font-semibold text-gray-600 mt-0.5">
                                            {{ $submission->original_filename }} • {{ $submission->formattedFileSize() }} •
                                            {{ $submission->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                            @if ($submission->uploader)
                                                oleh {{ $formatNama($submission->uploader->nama) }}
                                            @endif
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <a
                                            href="{{ route('admin.proposal.download', $submission->id) }}"
                                            target="_blank"
                                            class="btn-smooth px-3 py-1.5 bg-white hover:bg-gray-100 text-gray-950 border-2 border-black text-[11px] font-black uppercase shadow-[2px_2px_0px_0px_#000000]"
                                        >
                                            Preview / Unduh
                                        </a>
                                        @if ($submission->drive_url)
                                            <a
                                                href="{{ $submission->drive_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="btn-smooth px-3 py-1.5 bg-amber-300 hover:bg-amber-400 text-black border-2 border-black text-[11px] font-black uppercase shadow-[2px_2px_0px_0px_#000000]"
                                            >
                                                Buka Drive
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                @if (!empty($submission->catatan_ketua))
                                    <div class="p-2.5 bg-white border border-black text-xs text-gray-800">
                                        <span class="font-black text-[10px] uppercase text-[#1A467C] block mb-0.5">Catatan Progress Tim:</span>
                                        {{ $submission->catatan_ketua }}
                                    </div>
                                @endif

                                @if (!empty($submission->drive_sync_error))
                                    <div class="p-2.5 bg-red-50 border border-black text-[11px] font-semibold text-red-900">
                                        Info Drive Error: {{ $submission->drive_sync_error }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <!-- Right Col: Info Pengumpulan & Members -->
        <div class="lg:col-span-1 space-y-5">

            <div class="snap-in-2 bg-white border-2 border-black p-4 sm:p-5 shadow-[5px_5px_0px_0px_#000000] space-y-3">
                <div class="border-b-2 border-black pb-2.5">
                    <h3 class="text-sm font-black uppercase text-[#1A467C]">
                        Info Pengumpulan Progress
                    </h3>
                </div>
                <p class="text-xs font-semibold text-gray-700 leading-relaxed">
                    Halaman ini berfungsi sebagai <strong>bukti pengumpulan progress pengerjaan proposal</strong> kelompok. Pemeriksaan substansi / cross-check proposal dilakukan langsung bersama pemateri.
                </p>
                <div class="p-3 bg-sky-50 border border-black text-[11px] font-semibold text-[#1A467C]">
                    Setiap file yang diunggah Ketua atau Anggota otomatis tersimpan di server &amp; masuk ke subfolder Google Drive kelompok.
                </div>
            </div>

            <!-- Anggota Kelompok Card -->
            <div class="snap-in-3 bg-white border-2 border-black p-4 shadow-[5px_5px_0px_0px_#000000] space-y-3">
                <h4 class="text-xs font-black uppercase tracking-wider text-[#1A467C] border-b-2 border-black pb-2">
                    Anggota Kelompok ({{ $kelompok->members->count() }})
                </h4>
                <div class="space-y-2">
                    @foreach ($kelompok->members as $member)
                        @if ($member->pendaftaran)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-gray-900 truncate">{{ $formatNama($member->pendaftaran->nama) }}</p>
                                    <p class="font-mono text-[10px] text-gray-500">{{ $member->pendaftaran->nim }} • {{ $member->pendaftaran->kelas }}</p>
                                </div>
                                <span class="{{ $member->role === 'ketua' ? 'bg-amber-300 text-black' : 'bg-gray-100 text-gray-700' }} border border-black px-1.5 py-0.5 text-[9px] font-black uppercase shrink-0">
                                    {{ $member->role }}
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

        </div>
    </div>

</div>
@endsection
