<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalReview extends Model
{
    use HasFactory;

    public const KEPUTUSAN_REVISI = 'perlu_revisi';
    public const KEPUTUSAN_ACC = 'acc';
    public const KEPUTUSAN_BUKA_REVISI = 'buka_revisi';

    protected $table = 'proposal_reviews';

    protected $fillable = [
        'proposal_submission_id',
        'kelompok_id',
        'reviewer_id',
        'reviewer_name',
        'keputusan',
        'catatan_revisi',
        'nilai_proposal',
        'revisi_original_filename',
        'revisi_local_path',
        'revisi_mime_type',
        'revisi_file_size',
        'revisi_drive_file_id',
        'revisi_drive_url',
        'revisi_drive_error',
    ];

    protected $casts = [
        'nilai_proposal' => 'integer',
        'revisi_file_size' => 'integer',
    ];

    public function submission()
    {
        return $this->belongsTo(ProposalSubmission::class, 'proposal_submission_id');
    }

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Metadata tampilan untuk badge keputusan panitia.
     *
     * @return array{label: string, badge_class: string}
     */
    public function keputusanMeta(): array
    {
        return match ($this->keputusan) {
            self::KEPUTUSAN_ACC => [
                'label' => 'ACC / DISETUJUI',
                'badge_class' => 'bg-green-200 text-green-950',
            ],
            self::KEPUTUSAN_BUKA_REVISI => [
                'label' => 'REVISI DIBUKA ULANG',
                'badge_class' => 'bg-sky-200 text-[#1A467C]',
            ],
            default => [
                'label' => 'PERLU REVISI',
                'badge_class' => 'bg-amber-300 text-black',
            ],
        };
    }
}
