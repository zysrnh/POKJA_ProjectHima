<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('proposal_submissions')) {
            Schema::create('proposal_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelompok_id')->constrained('kelompoks')->onDelete('cascade');
                $table->foreignId('uploaded_by')->nullable()->constrained('pendaftarans')->nullOnDelete();
                $table->unsignedInteger('versi');
                $table->string('judul_proposal', 255);
                $table->text('catatan_ketua')->nullable();
                $table->string('original_filename', 255);
                $table->string('stored_filename', 255);
                $table->string('local_path', 500);
                $table->string('mime_type', 150)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('status', 50)->default('menunggu_review');
                $table->string('drive_file_id', 150)->nullable();
                $table->text('drive_url')->nullable();
                $table->string('drive_folder_id', 150)->nullable();
                $table->text('drive_folder_url')->nullable();
                $table->text('drive_sync_error')->nullable();
                $table->timestamp('drive_synced_at')->nullable();
                $table->timestamps();

                $table->unique(['kelompok_id', 'versi']);
                $table->index(['kelompok_id', 'status']);
            });
        }

        if (!Schema::hasTable('proposal_reviews')) {
            Schema::create('proposal_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('proposal_submission_id')->nullable()->constrained('proposal_submissions')->onDelete('cascade');
                $table->foreignId('kelompok_id')->constrained('kelompoks')->onDelete('cascade');
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reviewer_name', 120)->nullable();
                $table->string('keputusan', 50);
                $table->text('catatan_revisi')->nullable();
                $table->integer('nilai_proposal')->nullable();
                $table->string('revisi_original_filename', 255)->nullable();
                $table->string('revisi_local_path', 500)->nullable();
                $table->string('revisi_mime_type', 150)->nullable();
                $table->unsignedBigInteger('revisi_file_size')->nullable();
                $table->string('revisi_drive_file_id', 150)->nullable();
                $table->text('revisi_drive_url')->nullable();
                $table->text('revisi_drive_error')->nullable();
                $table->timestamps();

                $table->index(['kelompok_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposal_reviews');
        Schema::dropIfExists('proposal_submissions');
    }
};
