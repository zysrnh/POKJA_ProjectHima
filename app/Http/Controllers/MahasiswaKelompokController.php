<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use App\Models\KelompokMember;
use App\Models\Pendaftaran;
use App\Models\ProposalReview;
use App\Models\ProposalSubmission;
use App\Services\ProposalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MahasiswaKelompokController extends Controller
{
    public const MIN_ANGGOTA = 3;
    public const MAX_ANGGOTA = 5;

    /**
     * Ambil data mahasiswa yang sedang login dan validasi single-device session.
     */
    private function getAuthenticatedMahasiswa(Request $request): ?Pendaftaran
    {
        if (!session()->has('mahasiswa_id')) {
            return null;
        }

        if (!MahasiswaController::validateActiveDeviceSession($request)) {
            return null;
        }

        return Pendaftaran::find(session('mahasiswa_id'));
    }

    /**
     * Tolak seluruh aksi pembentukan, undangan, dan perubahan keanggotaan oleh mahasiswa.
     */
    private function rejectStudentGroupManagement(
        Request $request,
        string $message = 'Pembentukan kelompok dan pengaturan anggota hanya dilakukan oleh Super Admin POKJA.'
    ): RedirectResponse {
        session()->forget('pending_kelompok_kode');

        $mahasiswa = $this->getAuthenticatedMahasiswa($request);
        if (!$mahasiswa) {
            return redirect()->route('mahasiswa.login')
                ->with('error', 'Silakan masuk ke akun Anda terlebih dahulu.');
        }

        return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
            ->with('error', $message);
    }

    /**
     * Pembuatan kelompok mandiri dinonaktifkan (khusus Super Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Memperbarui ide judul proposal dan foto profil kelompok (khusus Ketua).
     * Nama kelompok dan susunan anggota tetap terkunci di Super Admin.
     */
    public function update(Request $request): RedirectResponse
    {
        $mahasiswa = $this->getAuthenticatedMahasiswa($request);
        if (!$mahasiswa) {
            return redirect()->route('mahasiswa.login')->with('error', 'Sesi login Anda tidak valid. Silakan login kembali.');
        }

        $membership = KelompokMember::with('kelompok')->where('pendaftaran_id', $mahasiswa->id)->first();
        if (!$membership || !$membership->kelompok || (int) $membership->kelompok->ketua_id !== (int) $mahasiswa->id) {
            return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
                ->with('error', 'Hanya Ketua kelompok yang dapat memperbarui judul proposal dan foto tim.');
        }

        $kelompok = $membership->kelompok;

        $request->merge([
            'judul_proposal' => trim(strip_tags((string) $request->input('judul_proposal', ''))),
        ]);

        $request->validate([
            'judul_proposal' => ['nullable', 'string', 'max:200'],
            'hapus_foto' => ['nullable', 'boolean'],
            'foto' => [
                'nullable',
                'file',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048',
                'dimensions:min_width=50,min_height=50,max_width=4096,max_height=4096',
            ],
        ], [
            'judul_proposal.max' => 'Ide/judul proposal maksimal 200 karakter.',
            'foto.image' => 'File foto kelompok harus berupa gambar asli.',
            'foto.mimes' => 'Format foto kelompok harus JPG, JPEG, PNG, atau WEBP.',
            'foto.mimetypes' => 'Konten file foto kelompok bukan gambar yang valid.',
            'foto.max' => 'Ukuran file foto kelompok maksimal 2 MB.',
            'foto.dimensions' => 'Resolusi foto kelompok minimal 50x50 piksel dan maksimal 4096x4096 piksel.',
        ]);

        if ($request->boolean('hapus_foto') && !$request->hasFile('foto')) {
            Kelompok::deleteFotoFile($kelompok->foto);
            $kelompok->foto = null;
        }

        if ($request->hasFile('foto')) {
            $savedFilename = Kelompok::storeValidatedFoto($request->file('foto'), $kelompok);
            if (!$savedFilename) {
                return back()->withErrors(['foto' => 'File gambar rusak atau terdeteksi tidak aman.'])->withInput();
            }
            $kelompok->foto = $savedFilename;
        }

        $kelompok->judul_proposal = $request->judul_proposal ?: null;
        $kelompok->save();

        return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
            ->with('success', 'Judul proposal dan foto kelompok berhasil diperbarui!');
    }

    /**
     * Unggah draft / revisi proposal PKM oleh Ketua Kelompok (tersimpan lokal + otomatis Google Drive).
     */
    public function uploadProposal(Request $request, ProposalWorkflowService $workflowService): RedirectResponse
    {
        $mahasiswa = $this->getAuthenticatedMahasiswa($request);
        if (!$mahasiswa) {
            return redirect()->route('mahasiswa.login')
                ->with('error', 'Sesi login Anda tidak valid. Silakan login kembali.');
        }

        $membership = KelompokMember::with('kelompok')
            ->where('pendaftaran_id', $mahasiswa->id)
            ->first();

        if (!$membership || !$membership->kelompok) {
            return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
                ->with('error', 'Kamu belum tergabung dalam kelompok.');
        }

        $kelompok = $membership->kelompok;
        if ((int) $kelompok->ketua_id !== (int) $mahasiswa->id) {
            return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
                ->with('error', 'Hanya Ketua Kelompok yang dapat mengunggah atau merevisi draft proposal.');
        }

        if (!$kelompok->canKetuaUploadProposal()) {
            return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
                ->with('error', 'Proposal kelompok sudah berstatus ACC Final dan terkunci. Hubungi panitia jika perlu membuka revisi ulang.');
        }

        $request->merge([
            'judul_proposal' => trim(strip_tags((string) $request->input('judul_proposal', ''))),
            'catatan_ketua' => trim(strip_tags((string) $request->input('catatan_ketua', ''))),
        ]);

        $request->validate([
            'judul_proposal' => ['required', 'string', 'max:200'],
            'catatan_ketua' => ['nullable', 'string', 'max:500'],
            'proposal_file' => [
                'required',
                'file',
                'mimes:pdf,docx',
                'max:' . ProposalWorkflowService::MAX_FILE_KB,
            ],
        ], [
            'judul_proposal.required' => 'Judul proposal wajib diisi.',
            'judul_proposal.max' => 'Judul proposal maksimal 200 karakter.',
            'catatan_ketua.max' => 'Catatan versi maksimal 500 karakter.',
            'proposal_file.required' => 'Silakan pilih file draft proposal (PDF atau DOCX).',
            'proposal_file.mimes' => 'File proposal harus berformat PDF atau DOCX.',
            'proposal_file.max' => 'Ukuran file proposal maksimal 10 MB.',
        ]);

        $result = $workflowService->submitDraft(
            $kelompok,
            $mahasiswa,
            $request->file('proposal_file'),
            $request->judul_proposal,
            $request->catatan_ketua ?: null
        );

        if (!($result['ok'] ?? false)) {
            return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
                ->withInput()
                ->with('error', $result['error'] ?? 'Gagal mengunggah draft proposal.');
        }

        /** @var ProposalSubmission $submission */
        $submission = $result['submission'];
        $driveSuffix = ($result['drive_synced'] ?? false)
            ? ' & otomatis masuk Google Drive.'
            : ' (tersimpan di server, sinkronisasi Google Drive tertunda).';

        return redirect()->route('mahasiswa.dashboard', ['tab' => 'kelompok'])
            ->with('success', "Draft proposal v{$submission->versi} berhasil diunggah{$driveSuffix}");
    }

    /**
     * Validasi keanggotaan mahasiswa agar hanya anggota tim terkait yang bisa mengunduh file proposal.
     */
    private function authorizeGroupFileAccess(Request $request, int $kelompokId): void
    {
        $mahasiswa = $this->getAuthenticatedMahasiswa($request);
        if (!$mahasiswa) {
            abort(403, 'Silakan login sebagai mahasiswa terlebih dahulu.');
        }

        $isMember = KelompokMember::where('kelompok_id', $kelompokId)
            ->where('pendaftaran_id', $mahasiswa->id)
            ->exists();

        if (!$isMember) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen kelompok lain.');
        }
    }

    /**
     * Unduh / preview file draft proposal milik kelompok mahasiswa.
     */
    public function downloadProposal(Request $request, int $submissionId, ProposalWorkflowService $workflowService): BinaryFileResponse
    {
        $submission = ProposalSubmission::findOrFail($submissionId);
        $this->authorizeGroupFileAccess($request, (int) $submission->kelompok_id);

        return $workflowService->streamStoredFile(
            $submission->local_path,
            $submission->original_filename,
            $submission->mime_type
        );
    }

    /**
     * Unduh / preview file lampiran catatan revisi dari panitia untuk kelompok mahasiswa.
     */
    public function downloadReviewFile(Request $request, int $reviewId, ProposalWorkflowService $workflowService): BinaryFileResponse
    {
        $review = ProposalReview::findOrFail($reviewId);
        $this->authorizeGroupFileAccess($request, (int) $review->kelompok_id);

        abort_if(empty($review->revisi_local_path), 404, 'Lampiran revisi tidak tersedia.');

        return $workflowService->streamStoredFile(
            $review->revisi_local_path,
            $review->revisi_original_filename ?: ('Revisi_' . $review->id . '.pdf'),
            $review->revisi_mime_type
        );
    }

    /**
     * Join kelompok via link dinonaktifkan (khusus Super Admin).
     */
    public function joinByLink(Request $request, string $kode): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Join kelompok via kode/QR dinonaktifkan (khusus Super Admin).
     */
    public function joinByCode(Request $request): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Kirim undangan ke teman dinonaktifkan (khusus Super Admin).
     */
    public function sendInvite(Request $request): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Batalkan undangan dinonaktifkan (khusus Super Admin).
     */
    public function cancelInvite(Request $request, int $invitationId): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Respon undangan inbox dinonaktifkan (khusus Super Admin).
     */
    public function respondInvite(Request $request, int $invitationId): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Keluarkan anggota oleh Ketua dinonaktifkan (khusus Super Admin).
     */
    public function removeMember(Request $request, int $memberId): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Transfer Ketua oleh mahasiswa dinonaktifkan (khusus Super Admin).
     */
    public function transferKetua(Request $request, int $memberId): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }

    /**
     * Keluar / bubarkan kelompok oleh mahasiswa dinonaktifkan (khusus Super Admin).
     */
    public function leaveOrDisband(Request $request): RedirectResponse
    {
        return $this->rejectStudentGroupManagement($request);
    }
}
