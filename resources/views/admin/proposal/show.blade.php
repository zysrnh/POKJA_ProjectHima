@extends('admin.layouts.app')

@section('title', 'Review Proposal: ' . $kelompok->nama_kelompok)
@section('header_title', 'Review Proposal PKM')

@section('content')
@php
    $meta = \App\Models\Kelompok::proposalStatusMeta($kelompok->normalizedProposalStatus());
    $driveFolderUrl = $kelompok->proposalDriveFolderUrl();
    $formatNama = fn ($nama) => \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower(trim((string) $nama)));
    $defaultKeputusan = old('keputusan', $kelompok->isProposalAcc() ? 'buka_revisi' : 'perlu_revisi');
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
                <span class="{{ $meta['badge_class'] }} border-2 border-black px-2.5 py-0.5 text-xs font-black uppercase">{{ $meta['label'] }}</span>
                @if ((int) ($kelompok->nilai_proposal ?? 0) > 0)
                    <span class="bg-green-100 border-2 border-black px-2.5 py-0.5 font-mono text-xs font-black text-green-950">
                        Nilai: {{ (int) $kelompok->nilai_proposal }} / 100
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
                        Riwayat Upload Draft Proposal (Ketua)
                    </h3>
                    <span class="bg-white text-[#0F2A4A] border border-black px-2 py-0.5 font-mono text-[11px] font-black">
                        {{ $kelompok->proposalSubmissions->count() }} Versi
                    </span>
                </div>

                @if ($kelompok->proposalSubmissions->isEmpty())
                    <div class="p-6 text-center text-xs sm:text-sm font-semibold text-gray-600">
                        Ketua kelompok belum mengunggah draft proposal (PDF/DOCX).
                    </div>
                @else
                    <div class="divide-y-2 divide-gray-200">
                        @foreach ($kelompok->proposalSubmissions as $submission)
                            @php
                                $subMeta = \App\Models\Kelompok::proposalStatusMeta($submission->status);
                            @endphp
                            <div class="p-4 sm:p-5 {{ $loop->first ? 'bg-blue-50/50' : 'bg-white' }} space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="bg-[#1A467C] text-white border border-black px-2 py-0.5 font-mono text-xs font-black">
                                                VERSI {{ $submission->versi }}
                                            </span>
                                            <span class="{{ $subMeta['badge_class'] }} border border-black px-2 py-0.5 text-[10px] font-black uppercase">
                                                {{ $subMeta['label'] }}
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
                                        <span class="font-black text-[10px] uppercase text-[#1A467C] block mb-0.5">Catatan Ketua Tim:</span>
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

            <!-- Card Log Revisi & Keputusan Panitia -->
            <div class="snap-in-3 bg-white border-2 border-black shadow-[5px_5px_0px_0px_#000000] overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 border-b-2 border-black bg-[#1A467C] text-white flex items-center justify-between">
                    <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider">
                        Riwayat Catatan Revisi &amp; ACC Panitia
                    </h3>
                    <span class="bg-white text-[#1A467C] border border-black px-2 py-0.5 font-mono text-[11px] font-black">
                        {{ $kelompok->proposalReviews->count() }} Log
                    </span>
                </div>

                @if ($kelompok->proposalReviews->isEmpty())
                    <div class="p-6 text-center text-xs sm:text-sm font-semibold text-gray-600">
                        Belum ada catatan revisi atau keputusan ACC dari panitia.
                    </div>
                @else
                    <div class="divide-y-2 divide-gray-200">
                        @foreach ($kelompok->proposalReviews as $rev)
                            @php
                                $revMeta = $rev->keputusanMeta();
                            @endphp
                            <div class="p-4 sm:p-5 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="{{ $revMeta['badge_class'] }} border border-black px-2 py-0.5 text-[10px] font-black uppercase">
                                            {{ $revMeta['label'] }}
                                        </span>
                                        @if ($rev->submission)
                                            <span class="bg-gray-100 border border-black px-2 py-0.5 font-mono text-[10px] font-black">
                                                Draft v{{ $rev->submission->versi }}
                                            </span>
                                        @endif
                                        @if ($rev->nilai_proposal !== null)
                                            <span class="bg-green-100 text-green-950 border border-black px-2 py-0.5 font-mono text-[10px] font-black">
                                                Nilai: {{ $rev->nilai_proposal }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-mono font-semibold text-gray-500">
                                        {{ $rev->reviewer_name ?? 'Panitia' }} • {{ $rev->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                    </span>
                                </div>

                                @if (!empty($rev->catatan_revisi))
                                    <div class="p-3 bg-gray-50 border border-black text-xs text-gray-900 whitespace-pre-line">{{ $rev->catatan_revisi }}</div>
                                @endif

                                @if (!empty($rev->revisi_local_path))
                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        <a
                                            href="{{ route('admin.proposal.revisi.download', $rev->id) }}"
                                            target="_blank"
                                            class="btn-smooth px-3 py-1 bg-white hover:bg-gray-100 text-gray-900 border border-black text-[11px] font-black uppercase"
                                        >
                                            Unduh Lampiran Revisi ({{ $rev->revisi_original_filename }})
                                        </a>
                                        @if ($rev->revisi_drive_url)
                                            <a
                                                href="{{ $rev->revisi_drive_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="btn-smooth px-3 py-1 bg-amber-300 hover:bg-amber-400 text-black border border-black text-[11px] font-black uppercase"
                                            >
                                                Lampiran di Drive
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <!-- Right Col: Review Action Form & Members -->
        <div class="lg:col-span-1 space-y-5">

            <div class="snap-in-2 bg-white border-2 border-black p-4 sm:p-5 shadow-[5px_5px_0px_0px_#000000] space-y-4">
                <div class="border-b-2 border-black pb-3">
                    <h3 class="text-sm font-black uppercase text-[#1A467C]">
                        Form Keputusan Panitia
                    </h3>
                    <p class="text-[11px] font-semibold text-gray-600 mt-0.5">
                        Kirim catatan revisi ke kelompok atau tetapkan ACC Final.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="p-3 bg-red-50 border-2 border-black text-xs font-bold text-red-900">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (!$latestSubmission)
                    <div class="p-3.5 bg-amber-50 border-2 border-black text-xs font-bold text-amber-950">
                        Kelompok ini belum mengunggah draft proposal. Form review aktif begitu Ketua mengunggah draft v1.
                    </div>
                @else
                    <form action="{{ route('admin.proposal.review', $kelompok->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div class="space-y-2">
                            <label class="block text-[11px] font-black uppercase tracking-wider text-[#1A467C]">
                                Tahap / Keputusan *
                            </label>

                            @if (!$kelompok->isProposalAcc())
                                <label class="flex items-start gap-2.5 p-2.5 border-2 border-black bg-amber-50 cursor-pointer">
                                    <input type="radio" name="keputusan" value="perlu_revisi" {{ $defaultKeputusan === 'perlu_revisi' ? 'checked' : '' }} class="mt-0.5 accent-[#1A467C]">
                                    <span class="text-xs">
                                        <strong class="block uppercase text-amber-950">Minta Revisi</strong>
                                        <span class="text-[11px] font-semibold text-gray-700">Ketua bisa mengunggah versi perbaikan berikutnya.</span>
                                    </span>
                                </label>

                                <label class="flex items-start gap-2.5 p-2.5 border-2 border-black bg-green-50 cursor-pointer">
                                    <input type="radio" name="keputusan" value="acc" {{ $defaultKeputusan === 'acc' ? 'checked' : '' }} class="mt-0.5 accent-[#15803d]">
                                    <span class="text-xs">
                                        <strong class="block uppercase text-[#15803d]">ACC Final Proposal</strong>
                                        <span class="text-[11px] font-semibold text-gray-700">Proposal disetujui &amp; upload draft baru dikunci.</span>
                                    </span>
                                </label>
                            @else
                                <label class="flex items-start gap-2.5 p-2.5 border-2 border-black bg-sky-50 cursor-pointer">
                                    <input type="radio" name="keputusan" value="buka_revisi" checked class="mt-0.5 accent-[#1A467C]">
                                    <span class="text-xs">
                                        <strong class="block uppercase text-[#1A467C]">Buka Revisi Ulang</strong>
                                        <span class="text-[11px] font-semibold text-gray-700">Membuka kembali kunci upload Ketua apabila masih ada perbaikan.</span>
                                    </span>
                                </label>
                            @endif
                        </div>

                        <div>
                            <label for="catatan_revisi" class="block text-[11px] font-black uppercase tracking-wider text-[#1A467C] mb-1">
                                Catatan Panitia {{ $kelompok->isProposalAcc() ? '*' : '(Wajib untuk Revisi)' }}
                            </label>
                            <textarea
                                id="catatan_revisi"
                                name="catatan_revisi"
                                rows="4"
                                maxlength="2000"
                                placeholder="Tuliskan poin revisi bab/halaman atau catatan pengesahan ACC..."
                                class="w-full px-3 py-2 bg-[#F8FBFE] border-2 border-[#1A467C] text-xs font-semibold text-gray-900 focus:bg-white focus:outline-none"
                            >{{ old('catatan_revisi') }}</textarea>
                        </div>

                        <div>
                            <label for="nilai_proposal" class="block text-[11px] font-black uppercase tracking-wider text-[#1A467C] mb-1">
                                Nilai Proposal (Opsional, 0-100)
                            </label>
                            <input
                                type="number"
                                id="nilai_proposal"
                                name="nilai_proposal"
                                min="0"
                                max="100"
                                value="{{ old('nilai_proposal', (int) ($kelompok->nilai_proposal ?? 0) > 0 ? (int) $kelompok->nilai_proposal : '') }}"
                                placeholder="Contoh: 88"
                                class="w-full px-3 py-2 bg-[#F8FBFE] border-2 border-[#1A467C] font-mono text-xs font-bold text-gray-900 focus:bg-white focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="revisi_file" class="block text-[11px] font-black uppercase tracking-wider text-[#1A467C] mb-1">
                                Upload File Coretan / Revisi (Opsional)
                            </label>
                            <input
                                type="file"
                                id="revisi_file"
                                name="revisi_file"
                                accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                class="block w-full text-xs font-bold text-gray-800 file:mr-2 file:py-1.5 file:px-3 file:border-2 file:border-black file:bg-amber-300 file:text-black file:text-[10px] file:font-black file:uppercase cursor-pointer"
                            >
                            <span class="block text-[10px] font-semibold text-gray-500 mt-1">
                                PDF atau DOCX • Maks. 10 MB (otomatis ikut masuk subfolder Google Drive kelompok).
                            </span>
                        </div>

                        <button
                            type="submit"
                            class="btn-smooth w-full py-2.5 bg-[#1A467C] hover:bg-[#0F2A4A] text-white border-2 border-black text-xs font-black uppercase tracking-wider shadow-[3px_3px_0px_0px_#000000] cursor-pointer"
                        >
                            Simpan Keputusan Review
                        </button>
                    </form>
                @endif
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
