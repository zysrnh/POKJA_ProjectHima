<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\ProposalReview;
use App\Models\ProposalSubmission;
use App\Services\ProposalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProposalAdminController extends Controller
{
    /**
     * Daftar seluruh kelompok dan progres upload / revisi / ACC proposal PKM.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', 'all'));

        $query = Kelompok::with([
            'ketua',
            'latestProposalSubmission',
            'proposalReviews' => fn ($q) => $q->limit(1),
        ])->withCount(['members', 'proposalSubmissions', 'proposalReviews']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelompok', 'like', "%{$search}%")
                    ->orWhere('kode_invite', 'like', "%{$search}%")
                    ->orWhere('judul_proposal', 'like', "%{$search}%")
                    ->orWhereHas('ketua', function ($ketuaQ) use ($search) {
                        $ketuaQ->where('nama', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%")
                            ->orWhere('kelas', 'like', "%{$search}%");
                    });
            });
        }

        if ($statusFilter === Kelompok::PROPOSAL_STATUS_BELUM) {
            $query->where(function ($q) {
                $q->whereNull('status_proposal')
                    ->orWhere('status_proposal', '')
                    ->orWhere('status_proposal', Kelompok::PROPOSAL_STATUS_BELUM);
            });
        } elseif ($statusFilter === 'sudah_upload') {
            $query->whereIn('status_proposal', [
                Kelompok::PROPOSAL_STATUS_MENUNGGU,
                Kelompok::PROPOSAL_STATUS_REVISI,
                Kelompok::PROPOSAL_STATUS_ACC,
            ]);
        } elseif (in_array($statusFilter, [
            Kelompok::PROPOSAL_STATUS_MENUNGGU,
            Kelompok::PROPOSAL_STATUS_REVISI,
            Kelompok::PROPOSAL_STATUS_ACC,
        ], true)) {
            $query->where('status_proposal', $statusFilter);
        } else {
            $statusFilter = 'all';
        }

        $kelompoks = $query->orderByRaw("
            CASE status_proposal
                WHEN 'menunggu_review' THEN 0
                WHEN 'perlu_revisi' THEN 1
                WHEN 'acc' THEN 2
                ELSE 3
            END ASC
        ")->orderByDesc('revisi_terakhir_at')->orderBy('id', 'asc')->paginate(15)->withQueryString();

        $totalKelompok = Kelompok::count();
        $totalMenunggu = Kelompok::where('status_proposal', Kelompok::PROPOSAL_STATUS_MENUNGGU)->count();
        $totalRevisi = Kelompok::where('status_proposal', Kelompok::PROPOSAL_STATUS_REVISI)->count();
        $totalAcc = Kelompok::where('status_proposal', Kelompok::PROPOSAL_STATUS_ACC)->count();
        $totalBelumUpload = max(0, $totalKelompok - ($totalMenunggu + $totalRevisi + $totalAcc));

        return view('admin.proposal.index', compact(
            'kelompoks',
            'search',
            'statusFilter',
            'totalKelompok',
            'totalMenunggu',
            'totalRevisi',
            'totalAcc',
            'totalBelumUpload'
        ));
    }

    /**
     * Halaman detail review & riwayat revisi proposal milik satu kelompok.
     */
    public function show(int $id)
    {
        $kelompok = Kelompok::with([
            'ketua',
            'members' => fn ($q) => $q
                ->orderByRaw("CASE WHEN role = 'ketua' THEN 0 ELSE 1 END")
                ->orderBy('joined_at', 'asc')
                ->with('pendaftaran'),
            'proposalSubmissions.uploader',
            'proposalSubmissions.reviews',
            'proposalReviews',
        ])->findOrFail($id);

        $latestSubmission = $kelompok->proposalSubmissions->first();
        $pendingDriveCount = $kelompok->proposalSubmissions->whereNull('drive_url')->count()
            + $kelompok->proposalReviews->filter(fn ($r) => !empty($r->revisi_local_path) && empty($r->revisi_drive_url))->count();

        return view('admin.proposal.show', compact(
            'kelompok',
            'latestSubmission',
            'pendingDriveCount'
        ));
    }

    /**
     * Simpan keputusan review panitia: Perlu Revisi, ACC Final, atau Buka Revisi Ulang.
     */
    public function review(Request $request, int $id, ProposalWorkflowService $workflowService): RedirectResponse
    {
        $kelompok = Kelompok::findOrFail($id);

        $request->merge([
            'catatan_revisi' => trim(strip_tags((string) $request->input('catatan_revisi', ''))),
        ]);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:perlu_revisi,acc,buka_revisi'],
            'catatan_revisi' => [
                in_array($request->input('keputusan'), [ProposalReview::KEPUTUSAN_REVISI, ProposalReview::KEPUTUSAN_BUKA_REVISI], true)
                    ? 'required'
                    : 'nullable',
                'string',
                'max:2000',
            ],
            'nilai_proposal' => ['nullable', 'integer', 'min:0', 'max:100'],
            'revisi_file' => [
                'nullable',
                'file',
                'mimes:pdf,docx',
                'max:' . ProposalWorkflowService::MAX_FILE_KB,
            ],
        ], [
            'keputusan.required' => 'Pilih keputusan review terlebih dahulu.',
            'keputusan.in' => 'Keputusan review tidak valid.',
            'catatan_revisi.required' => 'Catatan revisi wajib diisi saat meminta revisi atau membuka revisi ulang.',
            'catatan_revisi.max' => 'Catatan revisi maksimal 2000 karakter.',
            'nilai_proposal.integer' => 'Nilai proposal harus berupa angka bulat.',
            'nilai_proposal.min' => 'Nilai proposal minimal 0.',
            'nilai_proposal.max' => 'Nilai proposal maksimal 100.',
            'revisi_file.mimes' => 'File lampiran revisi harus berformat PDF atau DOCX.',
            'revisi_file.max' => 'Ukuran lampiran revisi maksimal 25 MB.',
        ]);

        $nilai = isset($validated['nilai_proposal']) && $validated['nilai_proposal'] !== ''
            ? (int) $validated['nilai_proposal']
            : null;

        $result = $workflowService->submitReview(
            $kelompok,
            Auth::user(),
            $validated['keputusan'],
            $validated['catatan_revisi'] ?: null,
            $request->file('revisi_file'),
            $nilai
        );

        if (!($result['ok'] ?? false)) {
            return redirect()->route('admin.proposal.show', $kelompok->id)
                ->withInput()
                ->with('error', $result['error'] ?? 'Gagal menyimpan review proposal.');
        }

        $label = match ($validated['keputusan']) {
            ProposalReview::KEPUTUSAN_ACC => 'ACC Final berhasil ditetapkan untuk kelompok "' . $kelompok->nama_kelompok . '"!',
            ProposalReview::KEPUTUSAN_BUKA_REVISI => 'Akses upload revisi dibuka ulang untuk kelompok "' . $kelompok->nama_kelompok . '".',
            default => 'Catatan revisi berhasil dikirim ke kelompok "' . $kelompok->nama_kelompok . '".',
        };

        if ($request->hasFile('revisi_file')) {
            $label .= ($result['drive_synced'] ?? false)
                ? ' Lampiran revisi ikut diunggah ke Google Drive.'
                : ' (Lampiran tersimpan lokal, sinkronisasi Google Drive tertunda).';
        }

        return redirect()->route('admin.proposal.show', $kelompok->id)
            ->with('success', $label);
    }

    /**
     * Sinkronkan ulang draft & file revisi kelompok yang belum terunggah ke Google Drive.
     */
    public function syncDrive(int $id, ProposalWorkflowService $workflowService): RedirectResponse
    {
        $kelompok = Kelompok::findOrFail($id);
        $summary = $workflowService->syncPendingDriveForKelompok($kelompok);

        if ($summary['synced'] === 0 && $summary['failed'] === 0) {
            return redirect()->route('admin.proposal.show', $kelompok->id)
                ->with('success', 'Seluruh file proposal kelompok ini sudah tersinkron dengan Google Drive.');
        }

        if ($summary['failed'] > 0) {
            return redirect()->route('admin.proposal.show', $kelompok->id)
                ->with('error', "{$summary['synced']} file berhasil diunggah ke Drive, namun {$summary['failed']} file gagal. Periksa log error Drive di bawah.");
        }

        return redirect()->route('admin.proposal.show', $kelompok->id)
            ->with('success', "{$summary['synced']} file proposal berhasil disinkronkan ke Google Drive!");
    }

    /**
     * Unduh / preview draft proposal oleh Admin.
     */
    public function downloadSubmission(int $submissionId, ProposalWorkflowService $workflowService): BinaryFileResponse
    {
        $submission = ProposalSubmission::findOrFail($submissionId);

        return $workflowService->streamStoredFile(
            $submission->local_path,
            $submission->original_filename,
            $submission->mime_type
        );
    }

    /**
     * Unduh / preview file lampiran catatan revisi oleh Admin.
     */
    public function downloadReviewFile(int $reviewId, ProposalWorkflowService $workflowService): BinaryFileResponse
    {
        $review = ProposalReview::findOrFail($reviewId);
        abort_if(empty($review->revisi_local_path), 404, 'Lampiran revisi tidak tersedia.');

        return $workflowService->streamStoredFile(
            $review->revisi_local_path,
            $review->revisi_original_filename ?: ('Revisi_' . $review->id . '.pdf'),
            $review->revisi_mime_type
        );
    }
}
