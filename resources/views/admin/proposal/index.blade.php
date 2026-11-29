@extends('admin.layouts.app')

@section('title', 'Proposal PKM Kelompok')
@section('header_title', 'Review & ACC Proposal PKM')

@section('content')
@php
    $driveRootFolderId = config('services.google_drive.proposal_folder_id');
    $formatNama = fn ($nama) => \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower(trim((string) $nama)));
@endphp
<div class="space-y-5 sm:space-y-6">

    <!-- Header Action Bar -->
    <div class="snap-in-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border-2 border-[#000000] p-4 sm:p-5 shadow-[5px_5px_0px_0px_#000000]">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="bg-[#1A467C] text-white border border-black text-[10px] font-black uppercase px-2 py-0.5 tracking-wider">
                    SEMUA PANITIA ADMIN
                </span>
                <span class="bg-green-200 text-green-950 border border-black text-[10px] font-black uppercase px-2 py-0.5">
                    TERINTEGRASI GOOGLE DRIVE
                </span>
            </div>
            <h3 class="text-sm sm:text-base font-black uppercase tracking-tight text-[#1A467C]">
                Monitoring Draft, Revisi &amp; ACC Proposal PKM Per Kelompok
            </h3>
            <p class="text-xs font-semibold text-gray-600 mt-0.5">
                Ketua Kelompok mengunggah draft (PDF/DOCX), lalu panitia memberi catatan/file revisi hingga ACC Final.
            </p>
        </div>

        @if (!empty($driveRootFolderId))
            <a
                href="https://drive.google.com/drive/folders/{{ $driveRootFolderId }}"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-smooth inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-amber-300 hover:bg-amber-400 text-black border-2 border-black text-xs font-black uppercase tracking-wider shadow-[3px_3px_0px_0px_#000000] shrink-0"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="square" stroke-width="2.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
                <span>Buka Folder Utama Drive</span>
            </a>
        @endif
    </div>

    <!-- Summary Metrics -->
    <div class="snap-in-2 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white border-2 border-black p-4 shadow-[4px_4px_0px_0px_#000000]">
            <span class="block text-[10px] font-black uppercase tracking-wider text-[#1A467C]">Total Kelompok</span>
            <span class="block font-mono text-2xl font-black text-gray-950 mt-1">{{ $totalKelompok }}</span>
            <span class="block text-[11px] font-semibold text-gray-500 mt-0.5">{{ $totalBelumUpload }} belum upload draft</span>
        </div>

        <div class="bg-sky-50 border-2 border-black p-4 shadow-[4px_4px_0px_0px_#000000]">
            <span class="block text-[10px] font-black uppercase tracking-wider text-[#1A467C]">Menunggu Review</span>
            <span class="block font-mono text-2xl font-black text-[#1A467C] mt-1">{{ $totalMenunggu }}</span>
            <span class="block text-[11px] font-semibold text-gray-600 mt-0.5">Perlu dicek panitia</span>
        </div>

        <div class="bg-amber-50 border-2 border-black p-4 shadow-[4px_4px_0px_0px_#000000]">
            <span class="block text-[10px] font-black uppercase tracking-wider text-amber-900">Perlu Revisi</span>
            <span class="block font-mono text-2xl font-black text-amber-950 mt-1">{{ $totalRevisi }}</span>
            <span class="block text-[11px] font-semibold text-gray-700 mt-0.5">Menunggu perbaikan ketua</span>
        </div>

        <div class="bg-green-50 border-2 border-black p-4 shadow-[4px_4px_0px_0px_#000000]">
            <span class="block text-[10px] font-black uppercase tracking-wider text-[#15803d]">ACC Final</span>
            <span class="block font-mono text-2xl font-black text-[#15803d] mt-1">{{ $totalAcc }}</span>
            <span class="block text-[11px] font-semibold text-gray-700 mt-0.5">Proposal disetujui</span>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="snap-in-2 bg-white border-2 border-black p-4 shadow-[4px_4px_0px_0px_#000000]">
        <form action="{{ route('admin.proposal.index') }}" method="GET" class="flex flex-col md:flex-row gap-3">
            <div class="flex-1">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama kelompok, kode PKJ, judul proposal, nama/NIM ketua..."
                    class="w-full px-3.5 py-2.5 bg-[#F8FBFE] border-2 border-[#1A467C] text-xs sm:text-sm font-bold text-gray-950 focus:bg-white focus:outline-none focus:shadow-[2px_2px_0px_0px_#1A467C]"
                >
            </div>

            <div class="w-full md:w-56">
                <select
                    name="status"
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2.5 bg-[#F8FBFE] border-2 border-[#1A467C] text-xs sm:text-sm font-bold text-gray-950 focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Tahap Status</option>
                    <option value="menunggu_review" {{ $statusFilter === 'menunggu_review' ? 'selected' : '' }}>Menunggu Review</option>
                    <option value="perlu_revisi" {{ $statusFilter === 'perlu_revisi' ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="acc" {{ $statusFilter === 'acc' ? 'selected' : '' }}>ACC Final</option>
                    <option value="belum_upload" {{ $statusFilter === 'belum_upload' ? 'selected' : '' }}>Belum Upload</option>
                </select>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="submit"
                    class="btn-smooth px-4 py-2.5 bg-[#1A467C] hover:bg-[#0F2A4A] text-white border-2 border-black text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_#000000] cursor-pointer"
                >
                    Cari
                </button>
                @if ($search !== '' || $statusFilter !== 'all')
                    <a
                        href="{{ route('admin.proposal.index') }}"
                        class="btn-smooth px-3.5 py-2.5 bg-white hover:bg-gray-100 text-gray-900 border-2 border-black text-xs font-black uppercase tracking-wider"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Mobile Cards -->
    <div class="snap-in-3 block lg:hidden space-y-3">
        @forelse ($kelompoks as $kelompok)
            @php
                $meta = \App\Models\Kelompok::proposalStatusMeta($kelompok->normalizedProposalStatus());
                $latest = $kelompok->latestProposalSubmission;
            @endphp
            <div class="bg-white border-2 border-black p-4 shadow-[4px_4px_0px_0px_#000000] space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                            <span class="bg-gray-100 border border-black px-2 py-0.5 font-mono text-[10px] font-black">{{ $kelompok->kode_invite }}</span>
                            <span class="{{ $meta['badge_class'] }} border border-black px-2 py-0.5 text-[10px] font-black uppercase">{{ $meta['label'] }}</span>
                            @if ($latest)
                                <span class="bg-[#1A467C] text-white border border-black px-2 py-0.5 font-mono text-[10px] font-black">v{{ $latest->versi }}</span>
                            @endif
                        </div>
                        <h4 class="font-black text-sm uppercase text-gray-950 break-words">{{ $kelompok->nama_kelompok }}</h4>
                        <p class="text-[11px] font-semibold text-gray-600 mt-0.5">
                            Ketua: {{ $kelompok->ketua ? $formatNama($kelompok->ketua->nama) : '-' }} ({{ $kelompok->members_count }} Anggota)
                        </p>
                    </div>
                    @if ((int) ($kelompok->nilai_proposal ?? 0) > 0)
                        <span class="bg-green-100 border-2 border-black px-2 py-1 font-mono text-xs font-black text-green-950 shrink-0">
                            {{ (int) $kelompok->nilai_proposal }}
                        </span>
                    @endif
                </div>

                <div class="p-2.5 bg-gray-50 border border-black text-xs">
                    <span class="block text-[10px] font-black uppercase text-gray-500">Judul Proposal</span>
                    <span class="font-bold text-gray-900">{{ $kelompok->judul_proposal ?: 'Belum ada judul proposal' }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <a
                        href="{{ route('admin.proposal.show', $kelompok->id) }}"
                        class="btn-smooth flex-1 text-center px-3 py-2 bg-[#2A82C6] hover:bg-[#1A467C] text-white border-2 border-black text-xs font-black uppercase shadow-[2px_2px_0px_0px_#000000]"
                    >
                        Detail &amp; Review ({{ $kelompok->proposal_submissions_count }} Draft)
                    </a>
                    @if ($latest && $latest->drive_url)
                        <a
                            href="{{ $latest->drive_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn-smooth px-3 py-2 bg-amber-300 hover:bg-amber-400 text-black border-2 border-black text-xs font-black uppercase shadow-[2px_2px_0px_0px_#000000]"
                        >
                            Drive
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white border-2 border-black p-8 text-center shadow-[4px_4px_0px_0px_#000000]">
                <p class="font-black text-sm uppercase text-gray-900">Belum Ada Kelompok Ditemukan</p>
                <p class="text-xs font-semibold text-gray-600 mt-1">Ubah filter pencarian atau tunggu Super Admin membentuk kelompok.</p>
            </div>
        @endforelse
    </div>

    <!-- Desktop Table -->
    <div class="snap-in-3 hidden lg:block bg-white border-2 border-black shadow-[5px_5px_0px_0px_#000000] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#0F2A4A] text-white text-[11px] font-black uppercase tracking-wider border-b-2 border-black">
                        <th class="px-4 py-3.5 w-12 text-center">#</th>
                        <th class="px-4 py-3.5">Kelompok &amp; Ketua</th>
                        <th class="px-4 py-3.5">Judul Proposal</th>
                        <th class="px-4 py-3.5 text-center">Versi / Log</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-center">Nilai</th>
                        <th class="px-4 py-3.5 text-center">Google Drive</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-gray-200 text-xs">
                    @forelse ($kelompoks as $index => $kelompok)
                        @php
                            $meta = \App\Models\Kelompok::proposalStatusMeta($kelompok->normalizedProposalStatus());
                            $latest = $kelompok->latestProposalSubmission;
                        @endphp
                        <tr class="hover:bg-blue-50/40 transition">
                            <td class="px-4 py-3.5 text-center font-mono font-black text-gray-600">
                                {{ ($kelompoks->currentPage() - 1) * $kelompoks->perPage() + $index + 1 }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-black text-sm uppercase text-gray-950">{{ $kelompok->nama_kelompok }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="bg-gray-100 border border-black px-1.5 py-0.2 font-mono text-[10px] font-black">{{ $kelompok->kode_invite }}</span>
                                    <span class="text-[11px] font-semibold text-gray-600">
                                        Ketua: <strong class="text-gray-900">{{ $kelompok->ketua ? $formatNama($kelompok->ketua->nama) : '-' }}</strong>
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 max-w-xs">
                                <p class="font-bold text-gray-900 line-clamp-2">{{ $kelompok->judul_proposal ?: '-' }}</p>
                                @if ($kelompok->revisi_terakhir_at)
                                    <p class="text-[10px] font-mono font-semibold text-gray-500 mt-0.5">
                                        Update: {{ $kelompok->revisi_terakhir_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if ($latest)
                                    <span class="inline-block bg-[#1A467C] text-white border border-black px-2 py-0.5 font-mono text-[11px] font-black">
                                        v{{ $latest->versi }}
                                    </span>
                                    <div class="text-[10px] font-semibold text-gray-600 mt-1">
                                        {{ $kelompok->proposal_reviews_count }}x review
                                    </div>
                                @else
                                    <span class="text-[11px] font-semibold text-gray-400">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <span class="inline-block {{ $meta['badge_class'] }} border border-black px-2.5 py-1 text-[10px] font-black uppercase">
                                    {{ $meta['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono font-black text-sm">
                                {{ (int) ($kelompok->nilai_proposal ?? 0) > 0 ? (int) $kelompok->nilai_proposal : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if ($latest && $latest->drive_url)
                                    <a
                                        href="{{ $latest->drive_url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn-smooth inline-flex items-center gap-1 px-2.5 py-1 bg-amber-300 hover:bg-amber-400 text-black border border-black text-[10px] font-black uppercase"
                                    >
                                        Buka File Drive
                                    </a>
                                @elseif ($latest && $latest->drive_sync_error)
                                    <span class="inline-block bg-red-100 text-red-900 border border-black px-2 py-0.5 text-[10px] font-black uppercase">
                                        Tertunda
                                    </span>
                                @else
                                    <span class="text-[11px] font-semibold text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('admin.proposal.show', $kelompok->id) }}"
                                    class="btn-smooth inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#2A82C6] hover:bg-[#1A467C] text-white border-2 border-black text-[11px] font-black uppercase shadow-[2px_2px_0px_0px_#000000]"
                                >
                                    Review / Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-gray-600 font-bold">
                                Tidak ada kelompok yang cocok dengan pencarian/filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($kelompoks->hasPages())
        <div class="pt-2">
            {{ $kelompoks->links() }}
        </div>
    @endif

</div>
@endsection
