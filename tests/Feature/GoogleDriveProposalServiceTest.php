<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleDriveProposalServiceTest extends TestCase
{
    public function test_ping_and_upload_send_expected_apps_script_payload(): void
    {
        Config::set('services.google_drive.webhook_url', 'https://script.google.com/macros/s/demo-exec/exec');
        Config::set('services.google_drive.proposal_folder_id', '1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf');
        Config::set('services.google_drive.webhook_secret', 'rahasia-pokja');

        Http::fake([
            'script.google.com/*' => function (HttpRequest $request) {
                $body = $request->data();
                if (($body['action'] ?? '') === 'ping_drive') {
                    return Http::response([
                        'status' => 'success',
                        'message' => 'Koneksi ke folder Google Drive berhasil.',
                        'folder_id' => $body['folder_id'],
                        'folder_name' => 'Proposal PKM POKJA Hima IF',
                        'folder_url' => 'https://drive.google.com/drive/folders/' . $body['folder_id'],
                    ], 200);
                }

                return Http::response([
                    'status' => 'success',
                    'message' => 'File berhasil diunggah ke Google Drive.',
                    'file_id' => 'file_abc_123',
                    'file_url' => 'https://drive.google.com/file/d/file_abc_123/view',
                    'folder_id' => 'subfolder_xyz',
                    'folder_url' => 'https://drive.google.com/drive/folders/subfolder_xyz',
                ], 200);
            },
        ]);

        $this->artisan('proposal:test-drive', ['--upload' => true])
            ->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(function (HttpRequest $request) {
            $data = $request->data();
            if (($data['action'] ?? '') !== 'upload_proposal_file') {
                return false;
            }

            return ($data['folder_id'] ?? '') === '1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf'
                && ($data['kelompok_folder'] ?? '') === '_TEST_INTEGRASI'
                && ($data['secret'] ?? '') === 'rahasia-pokja'
                && str_contains((string) base64_decode((string) ($data['file_base64'] ?? '')), 'Uji Integrasi Google Drive');
        });
    }

    public function test_non_json_apps_script_response_returns_clear_error(): void
    {
        Config::set('services.google_drive.webhook_url', 'https://script.google.com/macros/s/demo-exec/exec');
        Config::set('services.google_drive.proposal_folder_id', '1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf');

        Http::fake([
            'script.google.com/*' => Http::response('<html><body>Sign in - Google Accounts</body></html>', 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $this->artisan('proposal:test-drive')
            ->expectsOutputToContain('Anyone')
            ->assertFailed();
    }

    public function test_unconfigured_webhook_fails_gracefully(): void
    {
        Config::set('services.google_drive.webhook_url', '');

        $this->artisan('proposal:test-drive')
            ->assertFailed();
    }
}
