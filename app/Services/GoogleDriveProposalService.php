<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleDriveProposalService
{
    public const MAX_UPLOAD_BYTES = 25 * 1024 * 1024;

    public function webhookUrl(): string
    {
        return trim((string) config('services.google_drive.webhook_url', ''));
    }

    public function proposalFolderId(): string
    {
        return trim((string) config('services.google_drive.proposal_folder_id', '1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf'));
    }

    public function webhookSecret(): string
    {
        return trim((string) config('services.google_drive.webhook_secret', ''));
    }

    public function timeoutSeconds(): int
    {
        return max(10, (int) config('services.google_drive.timeout', 45));
    }

    public function shareAnyoneView(): bool
    {
        return (bool) config('services.google_drive.share_anyone_view', true);
    }

    public function isConfigured(): bool
    {
        return $this->webhookUrl() !== '' && $this->proposalFolderId() !== '';
    }

    /**
     * Uji koneksi ke Apps Script Web App & akses folder Google Drive tujuan.
     *
     * @return array{success: bool, message: string, folder_id: ?string, folder_name: ?string, folder_url: ?string}
     */
    public function ping(?string $folderId = null): array
    {
        $resolvedFolderId = trim((string) ($folderId ?: $this->proposalFolderId()));
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Webhook Google Drive belum dikonfigurasi di .env (GOOGLE_DRIVE_WEBHOOK_URL / GOOGLE_SHEET_WEBHOOK_URL).',
                'folder_id' => $resolvedFolderId ?: null,
                'folder_name' => null,
                'folder_url' => null,
            ];
        }

        $res = $this->sendPayload([
            'action' => 'ping_drive',
            'folder_id' => $resolvedFolderId,
        ]);

        if (!$res['success']) {
            return [
                'success' => false,
                'message' => $res['message'],
                'folder_id' => $resolvedFolderId ?: null,
                'folder_name' => null,
                'folder_url' => null,
            ];
        }

        $data = $res['data'];

        return [
            'success' => true,
            'message' => (string) ($data['message'] ?? 'Koneksi ke folder Google Drive berhasil.'),
            'folder_id' => $data['folder_id'] ?? $resolvedFolderId,
            'folder_name' => $data['folder_name'] ?? null,
            'folder_url' => $data['folder_url'] ?? null,
        ];
    }

    /**
     * Unggah file lokal dari disk ke subfolder kelompok di Google Drive.
     *
     * @return array{success: bool, message: string, file_id: ?string, file_url: ?string, folder_id: ?string, folder_url: ?string}
     */
    public function uploadFile(
        string $absolutePath,
        string $targetFilename,
        string $mimeType,
        string $kelompokFolderName,
        ?string $folderId = null
    ): array {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            return $this->uploadError('File lokal tidak ditemukan atau tidak dapat dibaca.');
        }

        $size = @filesize($absolutePath);
        if ($size === false || $size === 0) {
            return $this->uploadError('Ukuran file kosong sehingga tidak dapat diunggah ke Google Drive.');
        }

        if ($size > self::MAX_UPLOAD_BYTES) {
            return $this->uploadError('Ukuran file melebihi batas maksimum pengiriman ke Google Drive (25 MB).');
        }

        $rawContent = @file_get_contents($absolutePath);
        if ($rawContent === false) {
            return $this->uploadError('Gagal membaca isi file lokal untuk diunggah ke Google Drive.');
        }

        return $this->uploadContent($rawContent, $targetFilename, $mimeType, $kelompokFolderName, $folderId);
    }

    /**
     * Unggah konten biner mentah ke subfolder kelompok di Google Drive via Apps Script.
     *
     * @return array{success: bool, message: string, file_id: ?string, file_url: ?string, folder_id: ?string, folder_url: ?string}
     */
    public function uploadContent(
        string $rawContent,
        string $targetFilename,
        string $mimeType,
        string $kelompokFolderName,
        ?string $folderId = null
    ): array {
        if (!$this->isConfigured()) {
            return $this->uploadError('Webhook Google Drive belum dikonfigurasi di .env.');
        }

        if ($rawContent === '') {
            return $this->uploadError('Konten file kosong.');
        }

        $resolvedFolderId = trim((string) ($folderId ?: $this->proposalFolderId()));
        $res = $this->sendPayload([
            'action' => 'upload_proposal_file',
            'folder_id' => $resolvedFolderId,
            'kelompok_folder' => $kelompokFolderName,
            'filename' => $targetFilename,
            'mime_type' => $mimeType ?: 'application/octet-stream',
            'file_base64' => base64_encode($rawContent),
            'share_anyone_view' => $this->shareAnyoneView(),
        ]);

        if (!$res['success']) {
            return $this->uploadError($res['message']);
        }

        $data = $res['data'];

        return [
            'success' => true,
            'message' => (string) ($data['message'] ?? 'File berhasil diunggah ke Google Drive.'),
            'file_id' => $data['file_id'] ?? null,
            'file_url' => $data['file_url'] ?? null,
            'folder_id' => $data['folder_id'] ?? $resolvedFolderId,
            'folder_url' => $data['folder_url'] ?? null,
        ];
    }

    /**
     * Kirim request JSON ke Apps Script Web App dan validasi respons JSON-nya.
     *
     * @return array{success: bool, message: string, data: array<string, mixed>}
     */
    private function sendPayload(array $payload): array
    {
        $secret = $this->webhookSecret();
        if ($secret !== '') {
            $payload['secret'] = $secret;
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->acceptJson()
                ->post($this->webhookUrl(), $payload);

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => 'Google Apps Script mengembalikan HTTP ' . $response->status() . '.',
                    'data' => [],
                ];
            }

            $json = $response->json();
            if (!is_array($json)) {
                return [
                    'success' => false,
                    'message' => 'Respons Apps Script bukan JSON. Pastikan akses deployment Web App diatur ke "Anyone" (Siapa saja).',
                    'data' => [],
                ];
            }

            if (($json['status'] ?? '') !== 'success') {
                return [
                    'success' => false,
                    'message' => (string) ($json['message'] ?? 'Apps Script mengembalikan status gagal.'),
                    'data' => $json,
                ];
            }

            return [
                'success' => true,
                'message' => (string) ($json['message'] ?? 'OK'),
                'data' => $json,
            ];
        } catch (\Throwable $e) {
            Log::warning('GoogleDriveProposalService error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Gagal menghubungi Google Apps Script: ' . $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Format standar hasil error upload agar pemanggil konsisten menerima key yang sama.
     *
     * @return array{success: bool, message: string, file_id: null, file_url: null, folder_id: null, folder_url: null}
     */
    private function uploadError(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'file_id' => null,
            'file_url' => null,
            'folder_id' => null,
            'folder_url' => null,
        ];
    }
}
