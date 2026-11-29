<?php

namespace App\Services;

use App\Models\Kelompok;
use App\Models\Pendaftaran;
use App\Models\ProposalReview;
use App\Models\ProposalSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProposalWorkflowService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'docx'];
    public const MAX_FILE_KB = 25600;

    public function __construct(
        private readonly GoogleDriveProposalService $driveService
    ) {
    }

    /**
     * Validasi magic-bytes PDF atau DOCX (ZIP Office) dan simpan ke direktori privat storage/app/proposals.
     *
     * @return array{ok: bool, error?: string, original_filename?: string, stored_filename?: string, relative_path?: string, mime_type?: string, file_size?: int}
     */
    public function storeValidatedProposalFile(UploadedFile $file, int $kelompokId, string $prefix): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return ['ok' => false, 'error' => 'Format file harus PDF atau DOCX.'];
        }

        $realPath = $file->getRealPath();
        $handle = $realPath ? @fopen($realPath, 'rb') : false;
        $header = $handle ? @fread($handle, 8) : false;
        if ($handle) {
            @fclose($handle);
        }

        if ($header === false) {
            return ['ok' => false, 'error' => 'Gagal membaca konten file yang diunggah.'];
        }

        // PDF dimulai dengan "%PDF-", DOCX berupa arsip ZIP dimulai dengan "PK\x03\x04"
        $isValidBinary = ($ext === 'pdf' && str_starts_with($header, '%PDF-'))
            || ($ext === 'docx' && str_starts_with($header, "PK\x03\x04"));

        if (!$isValidBinary) {
            return ['ok' => false, 'error' => 'Isi file tidak cocok dengan format ' . strtoupper($ext) . ' yang asli.'];
        }

        $mimeType = $ext === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

        $originalName = trim((string) $file->getClientOriginalName()) ?: ($prefix . '.' . $ext);
        $safeBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
        $safeBase = $safeBase !== '' ? Str::limit($safeBase, 60, '') : 'proposal';
        $storedFilename = $prefix . '_' . $safeBase . '_' . Str::lower(Str::random(6)) . '.' . $ext;

        $relativeDir = 'kelompok_' . $kelompokId;
        $targetDir = storage_path('app/proposals/' . $relativeDir);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $fileSize = (int) ($file->getSize() ?: filesize($realPath));
        $file->move($targetDir, $storedFilename);

        return [
            'ok' => true,
            'original_filename' => Str::limit($originalName, 250, ''),
            'stored_filename' => $storedFilename,
            'relative_path' => $relativeDir . '/' . $storedFilename,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
    }

    /**
     * Unggah draft proposal baru oleh Ketua Kelompok + sinkron otomatis ke Google Drive.
     */
    public function submitDraft(
        Kelompok $kelompok,
        Pendaftaran $ketua,
        UploadedFile $file,
        string $judulProposal,
        ?string $catatanKetua = null
    ): array {
        $preCheckKelompok = Kelompok::findOrFail($kelompok->id);
        if (!$preCheckKelompok->canKetuaUploadProposal()) {
            return [
                'ok' => false,
                'error' => 'Proposal sudah berstatus ACC Final dan terkunci. Hubungi panitia jika perlu membuka revisi ulang.',
            ];
        }

        $nextDraftNumber = ((int) ProposalSubmission::where('kelompok_id', $kelompok->id)->max('versi')) + 1;
        $filePrefix = Str::slug($kelompok->kode_invite, '_') . '_v' . $nextDraftNumber;
        $stored = $this->storeValidatedProposalFile($file, $kelompok->id, $filePrefix);
        if (!$stored['ok']) {
            return $stored;
        }

        $submission = DB::transaction(function () use ($kelompok, $ketua, $stored, $judulProposal, $catatanKetua) {
            $lockedKelompok = Kelompok::where('id', $kelompok->id)->lockForUpdate()->firstOrFail();
            if (!$lockedKelompok->canKetuaUploadProposal()) {
                return null;
            }

            $versi = ((int) ProposalSubmission::where('kelompok_id', $lockedKelompok->id)->max('versi')) + 1;

            $created = ProposalSubmission::create([
                'kelompok_id' => $lockedKelompok->id,
                'uploaded_by' => $ketua->id,
                'versi' => $versi,
                'judul_proposal' => $judulProposal,
                'catatan_ketua' => $catatanKetua ?: null,
                'original_filename' => $stored['original_filename'],
                'stored_filename' => $stored['stored_filename'],
                'local_path' => $stored['relative_path'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'status' => Kelompok::PROPOSAL_STATUS_MENUNGGU,
            ]);

            $lockedKelompok->judul_proposal = $judulProposal;
            $lockedKelompok->status_proposal = Kelompok::PROPOSAL_STATUS_MENUNGGU;
            $lockedKelompok->revisi_terakhir_at = now();
            $lockedKelompok->save();

            return $created;
        });

        if (!$submission) {
            @unlink($this->resolveAbsolutePath($stored['relative_path']) ?? '');
            return [
                'ok' => false,
                'error' => 'Proposal sudah berstatus ACC Final dan terkunci.',
            ];
        }

        $driveSynced = $this->syncSubmissionToDrive($submission, $kelompok->fresh());

        return [
            'ok' => true,
            'submission' => $submission->fresh(),
            'drive_synced' => $driveSynced,
        ];
    }

    /**
     * Simpan review panitia (Perlu Revisi / ACC / Buka Revisi Ulang) + upload lampiran revisi ke Drive jika ada.
     */
    public function submitReview(
        Kelompok $kelompok,
        User $reviewer,
        string $keputusan,
        ?string $catatanRevisi = null,
        ?UploadedFile $revisiFile = null,
        ?int $nilaiProposal = null
    ): array {
        $latest = ProposalSubmission::where('kelompok_id', $kelompok->id)
            ->orderByDesc('versi')
            ->first();

        if (!$latest && $keputusan !== ProposalReview::KEPUTUSAN_BUKA_REVISI) {
            return [
                'ok' => false,
                'error' => 'Kelompok ini belum pernah mengunggah draft proposal untuk direview.',
            ];
        }

        $storedRevisi = null;
        if ($revisiFile) {
            $revPrefix = 'REVISI_' . Str::slug($kelompok->kode_invite, '_') . '_v' . ($latest->versi ?? 1);
            $storedRevisi = $this->storeValidatedProposalFile($revisiFile, $kelompok->id, $revPrefix);
            if (!$storedRevisi['ok']) {
                return $storedRevisi;
            }
        }

        $review = DB::transaction(function () use ($kelompok, $latest, $reviewer, $keputusan, $catatanRevisi, $nilaiProposal, $storedRevisi) {
            $lockedKelompok = Kelompok::where('id', $kelompok->id)->lockForUpdate()->firstOrFail();

            $createdReview = ProposalReview::create([
                'proposal_submission_id' => $latest?->id,
                'kelompok_id' => $lockedKelompok->id,
                'reviewer_id' => $reviewer->id,
                'reviewer_name' => $reviewer->name,
                'keputusan' => $keputusan,
                'catatan_revisi' => $catatanRevisi ?: null,
                'nilai_proposal' => $nilaiProposal,
                'revisi_original_filename' => $storedRevisi['original_filename'] ?? null,
                'revisi_local_path' => $storedRevisi['relative_path'] ?? null,
                'revisi_mime_type' => $storedRevisi['mime_type'] ?? null,
                'revisi_file_size' => $storedRevisi['file_size'] ?? null,
            ]);

            $targetStatus = $keputusan === ProposalReview::KEPUTUSAN_ACC
                ? Kelompok::PROPOSAL_STATUS_ACC
                : Kelompok::PROPOSAL_STATUS_REVISI;

            if ($latest) {
                $latest->update(['status' => $targetStatus]);
            }

            $lockedKelompok->status_proposal = $targetStatus;
            $lockedKelompok->revisi_terakhir_at = now();
            if ($nilaiProposal !== null) {
                $lockedKelompok->nilai_proposal = $nilaiProposal;
            }
            $lockedKelompok->save();

            return $createdReview;
        });

        $driveSynced = true;
        if ($storedRevisi) {
            $driveSynced = $this->syncReviewAttachmentToDrive($review, $kelompok->fresh());
        }

        return [
            'ok' => true,
            'review' => $review->fresh(),
            'drive_synced' => $driveSynced,
        ];
    }

    /**
     * Sinkronisasi satu record ProposalSubmission ke Google Drive.
     */
    public function syncSubmissionToDrive(ProposalSubmission $submission, Kelompok $kelompok): bool
    {
        if (!empty($submission->drive_url)) {
            return true;
        }

        $absolutePath = $this->resolveAbsolutePath($submission->local_path);
        if (!$absolutePath) {
            $submission->update(['drive_sync_error' => 'File lokal draft tidak ditemukan di server.']);
            return false;
        }

        $res = $this->driveService->uploadFile(
            $absolutePath,
            'Draft_v' . $submission->versi . '_' . $submission->original_filename,
            $submission->mime_type ?: 'application/octet-stream',
            $kelompok->driveSubfolderName()
        );

        if ($res['success']) {
            $submission->update([
                'drive_file_id' => $res['file_id'],
                'drive_url' => $res['file_url'],
                'drive_folder_id' => $res['folder_id'],
                'drive_folder_url' => $res['folder_url'],
                'drive_sync_error' => null,
                'drive_synced_at' => now(),
            ]);
            return true;
        }

        $submission->update(['drive_sync_error' => $res['message']]);
        return false;
    }

    /**
     * Sinkronisasi file lampiran revisi panitia ke Google Drive.
     */
    public function syncReviewAttachmentToDrive(ProposalReview $review, Kelompok $kelompok): bool
    {
        if (empty($review->revisi_local_path) || !empty($review->revisi_drive_url)) {
            return true;
        }

        $absolutePath = $this->resolveAbsolutePath($review->revisi_local_path);
        if (!$absolutePath) {
            $review->update(['revisi_drive_error' => 'File lampiran revisi lokal tidak ditemukan.']);
            return false;
        }

        $res = $this->driveService->uploadFile(
            $absolutePath,
            'Revisi_Panitia_' . ($review->revisi_original_filename ?: 'catatan.pdf'),
            $review->revisi_mime_type ?: 'application/octet-stream',
            $kelompok->driveSubfolderName()
        );

        if ($res['success']) {
            $review->update([
                'revisi_drive_file_id' => $res['file_id'],
                'revisi_drive_url' => $res['file_url'],
                'revisi_drive_error' => null,
            ]);
            return true;
        }

        $review->update(['revisi_drive_error' => $res['message']]);
        return false;
    }

    /**
     * Sync ulang semua draft & lampiran revisi milik satu kelompok yang belum terunggah ke Drive.
     *
     * @return array{synced: int, failed: int}
     */
    public function syncPendingDriveForKelompok(Kelompok $kelompok): array
    {
        $synced = 0;
        $failed = 0;

        $pendingSubmissions = ProposalSubmission::where('kelompok_id', $kelompok->id)
            ->whereNull('drive_url')
            ->orderBy('versi')
            ->get();

        foreach ($pendingSubmissions as $sub) {
            if ($this->syncSubmissionToDrive($sub, $kelompok)) {
                $synced++;
            } else {
                $failed++;
            }
        }

        $pendingReviews = ProposalReview::where('kelompok_id', $kelompok->id)
            ->whereNotNull('revisi_local_path')
            ->whereNull('revisi_drive_url')
            ->orderBy('id')
            ->get();

        foreach ($pendingReviews as $rev) {
            if ($this->syncReviewAttachmentToDrive($rev, $kelompok)) {
                $synced++;
            } else {
                $failed++;
            }
        }

        return compact('synced', 'failed');
    }

    /**
     * Resolve path absolut file di storage/app/proposals dengan proteksi anti path traversal.
     */
    public function resolveAbsolutePath(?string $relativePath): ?string
    {
        if (empty($relativePath)) {
            return null;
        }

        $baseDir = realpath(storage_path('app/proposals'));
        $candidate = realpath(storage_path('app/proposals/' . ltrim($relativePath, '/\\')));

        if (!$baseDir || !$candidate || !str_starts_with($candidate, $baseDir) || !is_file($candidate)) {
            return null;
        }

        return $candidate;
    }

    /**
     * Stream file PDF inline (preview di tab baru) atau unduh DOCX secara aman.
     */
    public function streamStoredFile(string $relativePath, string $downloadFilename, ?string $mimeType): BinaryFileResponse
    {
        $absolutePath = $this->resolveAbsolutePath($relativePath);
        abort_if(!$absolutePath, 404, 'File proposal tidak ditemukan di server.');

        $safeName = str_replace(['"', "\r", "\n"], '', $downloadFilename);
        $headers = [
            'Content-Type' => $mimeType ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (($mimeType === 'application/pdf') || str_ends_with(strtolower($safeName), '.pdf')) {
            return response()->file($absolutePath, array_merge($headers, [
                'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            ]));
        }

        return response()->download($absolutePath, $safeName, $headers);
    }
}
