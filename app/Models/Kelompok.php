<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class Kelompok extends Model
{
    use HasFactory;

    public const PROPOSAL_STATUS_BELUM = 'belum_upload';
    public const PROPOSAL_STATUS_MENUNGGU = 'menunggu_review';
    public const PROPOSAL_STATUS_REVISI = 'perlu_revisi';
    public const PROPOSAL_STATUS_ACC = 'acc';

    protected $table = 'kelompoks';

    protected $fillable = [
        'nama_kelompok',
        'kode_invite',
        'ketua_id',
        'judul_proposal',
        'foto',
        'nilai_proposal',
        'status_proposal',
        'revisi_terakhir_at',
    ];

    protected $casts = [
        'nilai_proposal' => 'integer',
        'revisi_terakhir_at' => 'datetime',
    ];

    /**
     * Generate kode undangan unik dengan prefix PKJ-.
     */
    public static function generateUniqueInviteCode(): string
    {
        do {
            $code = 'PKJ-' . strtoupper(Str::random(6));
        } while (self::where('kode_invite', $code)->exists());

        return $code;
    }

    /**
     * Hapus file foto kelompok dari disk secara aman (pencegahan path traversal via basename).
     */
    public static function deleteFotoFile(?string $fotoFilename): void
    {
        if (empty($fotoFilename)) {
            return;
        }

        $oldPath = public_path('uploads/kelompok/' . basename($fotoFilename));
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    /**
     * Validasi binary gambar asli (Anti-Webshell) & simpan foto profil kelompok.
     */
    public static function storeValidatedFoto(UploadedFile $file, self $kelompok): ?string
    {
        $imageInfo = @getimagesize($file->getRealPath());
        $allowedMimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if ($imageInfo === false || !isset($imageInfo['mime']) || !array_key_exists($imageInfo['mime'], $allowedMimeMap)) {
            return null;
        }

        $safeExtension = $allowedMimeMap[$imageInfo['mime']];
        $filename = 'kelompok_' . $kelompok->id . '_' . Str::random(12) . '_' . time() . '.' . $safeExtension;
        $destinationPath = public_path('uploads/kelompok');

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        self::deleteFotoFile($kelompok->foto);
        $file->move($destinationPath, $filename);

        return $filename;
    }

    /**
     * Ambil URL foto profil kelompok jika tersedia di disk.
     */
    public function fotoUrl(): ?string
    {
        $filename = basename((string) $this->foto);
        if (!empty($filename) && is_file(public_path('uploads/kelompok/' . $filename))) {
            return route('kelompok.foto.serve', ['filename' => $filename]);
        }

        return null;
    }

    /**
     * Ambil 2 huruf inisial kelompok untuk avatar fallback.
     */
    public function initials(): string
    {
        $cleanWords = preg_split('/\s+/', trim((string) $this->nama_kelompok)) ?: [];
        if (count($cleanWords) >= 2) {
            return strtoupper(substr($cleanWords[0], 0, 1) . substr($cleanWords[1], 0, 1));
        }

        return strtoupper(substr(trim((string) $this->nama_kelompok), 0, 2)) ?: 'KL';
    }

    /**
     * Mahasiswa yang menjadi ketua kelompok.
     */
    public function ketua()
    {
        return $this->belongsTo(Pendaftaran::class, 'ketua_id');
    }

    /**
     * Daftar anggota yang tergabung dalam kelompok ini (termasuk ketua).
     */
    public function members()
    {
        return $this->hasMany(KelompokMember::class, 'kelompok_id');
    }

    /**
     * Daftar undangan yang dikirim dari kelompok ini.
     */
    public function invitations()
    {
        return $this->hasMany(KelompokInvitation::class, 'kelompok_id');
    }

    /**
     * Riwayat versi draft proposal yang pernah diunggah kelompok (terbaru dulu).
     */
    public function proposalSubmissions()
    {
        return $this->hasMany(ProposalSubmission::class, 'kelompok_id')->orderByDesc('versi');
    }

    /**
     * Draft proposal versi terbaru milik kelompok.
     */
    public function latestProposalSubmission()
    {
        return $this->hasOne(ProposalSubmission::class, 'kelompok_id')->latestOfMany('versi');
    }

    /**
     * Riwayat review / revisi / ACC dari panitia untuk kelompok ini.
     */
    public function proposalReviews()
    {
        return $this->hasMany(ProposalReview::class, 'kelompok_id')->orderByDesc('id');
    }

    /**
     * Normalisasi status_proposal agar nilai null/kosong terbaca sebagai belum_upload.
     */
    public function normalizedProposalStatus(): string
    {
        $status = trim((string) $this->status_proposal);
        if (in_array($status, [
            self::PROPOSAL_STATUS_MENUNGGU,
            self::PROPOSAL_STATUS_REVISI,
            self::PROPOSAL_STATUS_ACC,
        ], true)) {
            return $status;
        }

        return self::PROPOSAL_STATUS_BELUM;
    }

    public function isProposalAcc(): bool
    {
        return $this->normalizedProposalStatus() === self::PROPOSAL_STATUS_ACC;
    }

    public function canKetuaUploadProposal(): bool
    {
        return !$this->isProposalAcc();
    }

    /**
     * Nama subfolder kelompok di Google Drive agar selalu rapi dan unik per tim.
     */
    public function driveSubfolderName(): string
    {
        return trim($this->nama_kelompok . ' (' . $this->kode_invite . ')');
    }

    /**
     * URL folder Google Drive kelompok dari submission atau review yang sudah tersinkron.
     */
    public function proposalDriveFolderUrl(): ?string
    {
        if ($this->relationLoaded('proposalSubmissions')) {
            return $this->proposalSubmissions
                ->first(fn ($s) => !empty($s->drive_folder_url))
                ?->drive_folder_url;
        }

        return $this->proposalSubmissions()
            ->whereNotNull('drive_folder_url')
            ->value('drive_folder_url');
    }

    /**
     * Metadata tampilan status proposal (label & kelas badge Tailwind).
     *
     * @return array{key: string, label: string, badge_class: string}
     */
    public static function proposalStatusMeta(?string $status): array
    {
        return match ($status) {
            self::PROPOSAL_STATUS_MENUNGGU => [
                'key' => self::PROPOSAL_STATUS_MENUNGGU,
                'label' => 'Menunggu Review',
                'badge_class' => 'bg-sky-200 text-[#1A467C]',
            ],
            self::PROPOSAL_STATUS_REVISI => [
                'key' => self::PROPOSAL_STATUS_REVISI,
                'label' => 'Perlu Revisi',
                'badge_class' => 'bg-amber-300 text-black',
            ],
            self::PROPOSAL_STATUS_ACC => [
                'key' => self::PROPOSAL_STATUS_ACC,
                'label' => 'ACC Final',
                'badge_class' => 'bg-green-200 text-green-950',
            ],
            default => [
                'key' => self::PROPOSAL_STATUS_BELUM,
                'label' => 'Belum Upload',
                'badge_class' => 'bg-gray-200 text-gray-800',
            ],
        };
    }

    /**
     * Hapus seluruh file proposal lokal kelompok dari storage ketika kelompok dihapus.
     */
    public static function deleteProposalStorageDir(int $kelompokId): void
    {
        $dir = storage_path('app/proposals/kelompok_' . $kelompokId);
        if (!is_dir($dir)) {
            return;
        }

        $items = glob($dir . DIRECTORY_SEPARATOR . '*') ?: [];
        foreach ($items as $item) {
            if (is_file($item)) {
                @unlink($item);
            }
        }
        @rmdir($dir);
    }
}

