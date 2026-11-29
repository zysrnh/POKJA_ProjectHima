<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RateLimitProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migrations = glob(database_path('migrations/*.php')) ?: [];
        sort($migrations);

        foreach ($migrations as $migrationFile) {
            if (str_contains(basename($migrationFile), 'add_pertemuan_to_kuesioner_tables')) {
                continue;
            }

            Artisan::call('migrate', ['--path' => 'database/migrations/' . basename($migrationFile)]);
        }

        if (Schema::hasTable('kuesioner_pertanyaans') && !Schema::hasColumn('kuesioner_pertanyaans', 'pertemuan')) {
            Schema::table('kuesioner_pertanyaans', function (Blueprint $table) {
                $table->unsignedSmallInteger('pertemuan')->nullable();
            });
        }

        if (Schema::hasTable('kuesioner_jawabans') && !Schema::hasColumn('kuesioner_jawabans', 'pertemuan')) {
            Schema::table('kuesioner_jawabans', function (Blueprint $table) {
                $table->unsignedSmallInteger('pertemuan')->default(1);
            });
        }

        Pengaturan::create([
            'nama_acara' => 'POKJA HIMA IF',
            'pertemuan_aktif' => 1,
            'is_scan_aktif' => false,
        ]);
    }

    private function createMahasiswa(string $nim, string $nama, string $password = 'Password123'): Pendaftaran
    {
        return Pendaftaran::create([
            'nama' => $nama,
            'nim' => $nim,
            'email' => $nim . '@student.test',
            'password' => Hash::make($password),
            'kelas' => '2IF-01',
            'no_telp' => '081234567890',
            'status_kehadiran' => 'terdaftar',
            'total_point' => 0,
        ]);
    }

    public function test_different_clients_behind_reverse_proxy_do_not_lock_each_other(): void
    {
        $mhs1 = $this->createMahasiswa('250414101', 'Mahasiswa Proxy Satu');
        $mhs2 = $this->createMahasiswa('250414102', 'Mahasiswa Proxy Dua');

        // HP 1 salah password berulang hingga kena lockout akun
        for ($i = 0; $i < 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
                ->withHeaders(['CF-Connecting-IP' => '114.122.10.1'])
                ->post(route('mahasiswa.login.post'), [
                    'identifier' => $mhs1->nim,
                    'password' => 'SalahTerus',
                ])
                ->assertRedirect();
        }

        // HP 2 di balik proxy server yang sama tetap dapat login normal tanpa 429
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeaders(['CF-Connecting-IP' => '114.122.10.2'])
            ->post(route('mahasiswa.login.post'), [
                'identifier' => $mhs2->nim,
                'password' => 'Password123',
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_shared_wifi_supports_many_users_resetting_password_and_logging_in_despite_avatar_traffic(): void
    {
        Mail::fake();

        $sharedWifiIp = '202.93.10.50';

        // Simulasikan ratusan request gambar avatar pada leaderboard (bebas dari throttle global)
        for ($i = 0; $i < 150; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $sharedWifiIp])
                ->get('/avatar-file/missing_' . $i . '.jpg');
            $response->assertNotFound();
        }

        // Buat 10 mahasiswa di IP WiFi yang sama lalu semua minta reset password & login
        for ($i = 1; $i <= 10; $i++) {
            $nim = '2504142' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $mhs = $this->createMahasiswa($nim, "Mahasiswa WiFi {$i}");

            // Sebelumnya limit /lupa-password cuma 3/menit per IP sehingga user ke-4 langsung kena 429
            $resetRes = $this->withServerVariables(['REMOTE_ADDR' => $sharedWifiIp])
                ->from(route('mahasiswa.login'))
                ->post(route('mahasiswa.lupaPassword.post'), [
                    'reset_identifier' => $mhs->nim,
                ]);
            $this->assertNotEquals(429, $resetRes->getStatusCode());
            $resetRes->assertRedirect(route('mahasiswa.login'));

            $loginRes = $this->withServerVariables(['REMOTE_ADDR' => $sharedWifiIp])
                ->post(route('mahasiswa.login.post'), [
                    'identifier' => $mhs->nim,
                    'password' => 'Password123',
                ]);
            $this->assertNotEquals(429, $loginRes->getStatusCode());
            $loginRes->assertRedirect(route('mahasiswa.dashboard'));
        }
    }

    public function test_updating_password_via_signed_link_clears_previous_login_lockout(): void
    {
        $mhs = $this->createMahasiswa('250414301', 'Mahasiswa Ganti Pass');
        $clientIp = '114.122.99.1';

        // Picu lockout 5x gagal login terlebih dahulu
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
                ->post(route('mahasiswa.login.post'), [
                    'identifier' => $mhs->nim,
                    'password' => 'SalahPassword',
                ]);
        }

        // Pastikan percobaan ke-6 mendapat pesan tunggu
        $lockedRes = $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->post(route('mahasiswa.login.post'), [
                'identifier' => $mhs->nim,
                'password' => 'Password123',
            ]);
        $lockedRes->assertSessionHas('error');
        $this->assertStringContainsString('Terlalu banyak percobaan login gagal', (string) session('error'));

        // Mahasiswa mengganti password melalui tautan bertanda tangan
        $signedUrl = URL::temporarySignedRoute(
            'mahasiswa.updatePassword',
            now()->addMinutes(30),
            ['id' => $mhs->id]
        );

        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->post($signedUrl, [
                'password' => 'PasswordBaru99',
                'password_confirmation' => 'PasswordBaru99',
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));

        // Logout lalu coba login kembali dengan password baru -> langsung berhasil tanpa menunggu sisa timer lockout
        $this->post(route('mahasiswa.logout'));

        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->post(route('mahasiswa.login.post'), [
                'identifier' => $mhs->nim,
                'password' => 'PasswordBaru99',
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_bruteforce_throttle_still_blocks_excessive_attempts_on_same_target_only(): void
    {
        Mail::fake();

        $mhsTarget = $this->createMahasiswa('250414401', 'Target Spam');
        $mhsOther = $this->createMahasiswa('250414402', 'User Lain Aman');
        $sharedIp = '182.1.50.10';

        // 10 permintaan reset password untuk target yang sama diperbolehkan, ke-11 diblokir
        for ($i = 0; $i < 10; $i++) {
            $res = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                ->post(route('mahasiswa.lupaPassword.post'), [
                    'reset_identifier' => $mhsTarget->nim,
                ]);
            $this->assertNotEquals(429, $res->getStatusCode());
        }

        $blockedRes = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->post(route('mahasiswa.lupaPassword.post'), [
                'reset_identifier' => $mhsTarget->nim,
            ]);
        $blockedRes->assertStatus(429);

        // Mahasiswa berbeda pada IP WiFi yang sama tetap bisa minta reset password & login
        $otherReset = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->post(route('mahasiswa.lupaPassword.post'), [
                'reset_identifier' => $mhsOther->nim,
            ]);
        $this->assertNotEquals(429, $otherReset->getStatusCode());

        // 20 percobaan login pada 1 akun memicu 429 untuk akun itu, tetapi akun lain tetap bisa login
        for ($i = 0; $i < 20; $i++) {
            $res = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                ->post(route('mahasiswa.login.post'), [
                    'identifier' => $mhsTarget->nim,
                    'password' => 'WrongPass',
                ]);
            $this->assertNotEquals(429, $res->getStatusCode());
        }

        $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->post(route('mahasiswa.login.post'), [
                'identifier' => $mhsTarget->nim,
                'password' => 'WrongPass',
            ])
            ->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->post(route('mahasiswa.login.post'), [
                'identifier' => $mhsOther->nim,
                'password' => 'Password123',
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));
    }
}
