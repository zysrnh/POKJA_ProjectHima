<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalSubmission extends Model
{
    use HasFactory;

    protected $table = 'proposal_submissions';

    protected $fillable = [
        'kelompok_id',
        'uploaded_by',
        'versi',
        'judul_proposal',
        'catatan_ketua',
        'original_filename',
        'stored_filename',
        'local_path',
        'mime_type',
        'file_size',
        'status',
        'drive_file_id',
        'drive_url',
        'drive_folder_id',
        'drive_folder_url',
        'drive_sync_error',
        'drive_synced_at',
    ];

    protected $casts = [
        'versi' => 'integer',
        'file_size' => 'integer',
        'drive_synced_at' => 'datetime',
    ];

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function uploader()
    {
        return $this->belongsTo(Pendaftaran::class, 'uploaded_by');
    }

    public function reviews()
    {
        return $this->hasMany(ProposalReview::class, 'proposal_submission_id')->orderByDesc('id');
    }

    /**
     * Format ukuran file yang mudah dibaca (KB / MB).
     */
    public function formattedFileSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
