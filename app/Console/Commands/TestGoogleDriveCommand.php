<?php

namespace App\Console\Commands;

use App\Services\GoogleDriveProposalService;
use Illuminate\Console\Command;

class TestGoogleDriveCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'proposal:test-drive
        {--upload : Sekalian uji unggah file teks kecil ke subfolder _TEST_INTEGRASI}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Uji koneksi Google Apps Script Web App dan akses folder Google Drive Proposal PKM';

    /**
     * Execute the console command.
     */
    public function handle(GoogleDriveProposalService $driveService): int
    {
        $this->line('Memeriksa konfigurasi integrasi Google Drive...');
        $this->line('Folder ID : ' . ($driveService->proposalFolderId() ?: '(kosong)'));
        $this->line('Webhook   : ' . ($driveService->webhookUrl() !== '' ? '[TERPASANG]' : '(belum diisi di .env)'));

        if (!$driveService->isConfigured()) {
            $this->error('GOOGLE_DRIVE_WEBHOOK_URL atau GOOGLE_SHEET_WEBHOOK_URL belum diisi di file .env.');
            return self::FAILURE;
        }

        $pingResult = $driveService->ping();
        if (!$pingResult['success']) {
            $this->error('Ping Google Drive gagal: ' . $pingResult['message']);
            return self::FAILURE;
        }

        $this->info('Koneksi Drive OK! Folder ditemukan: ' . ($pingResult['folder_name'] ?? $pingResult['folder_id']));
        if (!empty($pingResult['folder_url'])) {
            $this->line('URL Folder: ' . $pingResult['folder_url']);
        }

        if ($this->option('upload')) {
            $this->line('Menguji unggah file sample ke subfolder _TEST_INTEGRASI...');
            $sampleContent = "POKJA HIMA IF - Uji Integrasi Google Drive\nWaktu: " . now()->timezone('Asia/Jakarta')->toDateTimeString() . " WIB\n";
            $uploadResult = $driveService->uploadContent(
                $sampleContent,
                'TEST_KONEKSI_POKJA_' . now()->format('Ymd_His') . '.txt',
                'text/plain',
                '_TEST_INTEGRASI'
            );

            if (!$uploadResult['success']) {
                $this->error('Uji unggah file gagal: ' . $uploadResult['message']);
                return self::FAILURE;
            }

            $this->info('Uji unggah file BERHASIL!');
            $this->line('File URL  : ' . ($uploadResult['file_url'] ?? '-'));
            $this->line('Subfolder : ' . ($uploadResult['folder_url'] ?? '-'));
        }

        return self::SUCCESS;
    }
}
