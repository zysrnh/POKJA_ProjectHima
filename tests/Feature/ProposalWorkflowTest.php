<?php

namespace Tests\Feature;

use App\Models\Kelompok;
use App\Models\KelompokMember;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\ProposalReview;
use App\Models\ProposalSubmission;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProposalWorkflowTest extends TestCase
{
    /** @var array<int, int> */
    private array $createdKelompokIds = [];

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

        Config::set('services.google_drive.webhook_url', 'https://script.google.com/macros/s/demo-exec/exec');
        Config::set('services.google_drive.proposal_folder_id', '1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf');
    }

    protected function tearDown(): void
    {
        foreach ($this->createdKelompokIds as $kid) {
            Kelompok::deleteProposalStorageDir($kid);
        }

        parent::tearDown();
    }

    private function createMahasiswa(string $nim, string $nama): Pendaftaran
    {
        return Pendaftaran::create([
            'nama' => $nama,
            'nim' => $nim,
            'email' => $nim . '@student.test',
            'password' => Hash::make('Password123'),
            'kelas' => '2IF-01',
            'no_telp' => '081234567890',
            'status_kehadiran' => 'terdaftar',
            'total_point' => 0,
        ]);
    }

    private function createKelompokWithMembers(): array
    {
        $ketua = $this->createMahasiswa('250414501', 'Ketua Tim PKM');
        $anggota = $this->createMahasiswa('250414502', 'Anggota Tim PKM');
        $outsider = $this->createMahasiswa('250414503', 'Mahasiswa Luar');

        $kelompok = Kelompok::create([
            'nama_kelompok' => 'Tim Inovasi IF',
            'kode_invite' => 'PKJ-TEST01',
            'ketua_id' => $ketua->id,
        ]);
        $this->createdKelompokIds[] = (int) $kelompok->id;

        KelompokMember::create([
            'kelompok_id' => $kelompok->id,
            'pendaftaran_id' => $ketua->id,
            'role' => 'ketua',
            'joined_at' => now(),
        ]);
        KelompokMember::create([
            'kelompok_id' => $kelompok->id,
            'pendaftaran_id' => $anggota->id,
            'role' => 'anggota',
            'joined_at' => now(),
        ]);

        return compact('kelompok', 'ketua', 'anggota', 'outsider');
    }

    private function actingAsMahasiswa(Pendaftaran $mhs): self
    {
        $sessionId = session()->getId();
        $token = 'device-token-' . $mhs->id;
        cache()->put('mhs_active_session_' . $mhs->id, [
            'session_id' => $sessionId,
            'device_token' => $token,
        ], now()->addHour());

        return $this->withSession([
            'mahasiswa_id' => $mhs->id,
            'mahasiswa_nim' => $mhs->nim,
            'mahasiswa_nama' => $mhs->nama,
            'mahasiswa_device_token' => $token,
        ]);
    }

    private function fakePdf(string $name = 'draft.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
    }

    private function fakeDocx(string $name = 'draft.docx'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "PK\x03\x04\x14\x00\x06\x00test docx payload");
    }

    public function test_only_ketua_can_upload_proposal_draft_and_files_sync_to_drive(): void
    {
        Http::fake([
            'script.google.com/*' => function (HttpRequest $request) {
                $data = $request->data();
                return Http::response([
                    'status' => 'success',
                    'file_id' => 'drv_file_' . md5((string) ($data['filename'] ?? '')),
                    'file_url' => 'https://drive.google.com/file/d/drv123/view',
                    'folder_id' => 'drv_folder_1',
                    'folder_url' => 'https://drive.google.com/drive/folders/drv_folder_1',
                ], 200);
            },
        ]);

        extract($this->createKelompokWithMembers());

        // Anggota non-ketua ditolak upload
        $this->actingAsMahasiswa($anggota)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Judul Tidak Sah',
                'proposal_file' => $this->fakePdf(),
            ])
            ->assertRedirect(route('mahasiswa.dashboard', ['tab' => 'kelompok']))
            ->assertSessionHas('error');

        $this->assertSame(0, ProposalSubmission::count());

        // File palsu dengan ekstensi .pdf tapi konten PHP harus ditolak magic-byte check
        $fakeWebshell = UploadedFile::fake()->createWithContent('malicious.pdf', "<?php system('id'); ?>");
        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Proposal Asli',
                'proposal_file' => $fakeWebshell,
            ])
            ->assertRedirect(route('mahasiswa.dashboard', ['tab' => 'kelompok']))
            ->assertSessionHas('error');

        $this->assertSame(0, ProposalSubmission::count());

        // Ketua upload PDF valid -> berhasil + sync Drive
        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Sistem Cerdas Deteksi Sampah',
                'catatan_ketua' => 'Draft pertama siap review',
                'proposal_file' => $this->fakePdf('proposal_tim_if.pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard', ['tab' => 'kelompok']))
            ->assertSessionHas('success');

        $submission = ProposalSubmission::firstOrFail();
        $kelompok->refresh();

        $this->assertSame(1, $submission->versi);
        $this->assertSame(Kelompok::PROPOSAL_STATUS_MENUNGGU, $kelompok->status_proposal);
        $this->assertSame('Sistem Cerdas Deteksi Sampah', $kelompok->judul_proposal);
        $this->assertSame('https://drive.google.com/file/d/drv123/view', $submission->drive_url);
        $this->assertSame('https://drive.google.com/drive/folders/drv_folder_1', $submission->drive_folder_url);

        // Anggota sekelompok boleh download; mahasiswa luar ditolak 403
        $this->actingAsMahasiswa($anggota)
            ->get(route('mahasiswa.kelompok.proposal.download', $submission->id))
            ->assertOk();

        $this->actingAsMahasiswa($outsider)
            ->get(route('mahasiswa.kelompok.proposal.download', $submission->id))
            ->assertForbidden();

        // Pastikan tampilan mahasiswa simpel tanpa kata teknis Sync Drive dan tombol upload tunggal bersih
        $this->actingAsMahasiswa($ketua)
            ->get(route('mahasiswa.dashboard', ['tab' => 'kelompok']))
            ->assertOk()
            ->assertSee('PROPOSAL PKM')
            ->assertDontSee('Sync Drive');
    }

    public function test_regular_admin_revision_cycle_until_acc_and_reopen(): void
    {
        Http::fake([
            'script.google.com/*' => Http::response([
                'status' => 'success',
                'file_id' => 'drv_file_ok',
                'file_url' => 'https://drive.google.com/file/d/drv_ok/view',
                'folder_id' => 'drv_folder_1',
                'folder_url' => 'https://drive.google.com/drive/folders/drv_folder_1',
            ], 200),
        ]);

        $regularAdmin = User::create([
            'name' => 'Panitia Reviewer',
            'email' => 'reviewer@hmif.my.id',
            'password' => Hash::make('Password123'),
        ]);

        extract($this->createKelompokWithMembers());

        // Ketua upload v1
        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Judul Draft v1',
                'proposal_file' => $this->fakePdf('v1.pdf'),
            ])
            ->assertSessionHas('success');

        // Admin reguler (bukan Super Admin) bisa akses menu & detail Proposal Kelompok
        $this->actingAs($regularAdmin)
            ->get(route('admin.proposal.index'))
            ->assertOk()
            ->assertSee('Tim Inovasi IF');

        $this->actingAs($regularAdmin)
            ->get(route('admin.proposal.show', $kelompok->id))
            ->assertOk()
            ->assertSee('Judul Draft v1');

        // Panitia minta revisi + lampirkan file revisi DOCX
        $this->actingAs($regularAdmin)
            ->post(route('admin.proposal.review', $kelompok->id), [
                'keputusan' => ProposalReview::KEPUTUSAN_REVISI,
                'catatan_revisi' => 'Perbaiki metodologi di Bab 3.',
                'nilai_proposal' => 78,
                'revisi_file' => $this->fakeDocx('catatan_bab3.docx'),
            ])
            ->assertRedirect(route('admin.proposal.show', $kelompok->id))
            ->assertSessionHas('success');

        $kelompok->refresh();
        $review1 = ProposalReview::firstOrFail();
        $this->assertSame(Kelompok::PROPOSAL_STATUS_REVISI, $kelompok->status_proposal);
        $this->assertSame(78, $kelompok->nilai_proposal);
        $this->assertSame('https://drive.google.com/file/d/drv_ok/view', $review1->revisi_drive_url);

        // Anggota boleh mengunduh file revisi panitia; outsider ditolak
        $this->actingAsMahasiswa($anggota)
            ->get(route('mahasiswa.kelompok.proposal.revisi.download', $review1->id))
            ->assertOk();
        $this->actingAsMahasiswa($outsider)
            ->get(route('mahasiswa.kelompok.proposal.revisi.download', $review1->id))
            ->assertForbidden();

        // Ketua upload revisi v2 (DOCX)
        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Judul Draft v2 Final',
                'catatan_ketua' => 'Sudah diperbaiki Bab 3',
                'proposal_file' => $this->fakeDocx('v2.docx'),
            ])
            ->assertSessionHas('success');

        $kelompok->refresh();
        $this->assertSame(Kelompok::PROPOSAL_STATUS_MENUNGGU, $kelompok->status_proposal);
        $this->assertSame(2, $kelompok->proposalSubmissions()->count());

        // Panitia ACC Final
        $this->actingAs($regularAdmin)
            ->post(route('admin.proposal.review', $kelompok->id), [
                'keputusan' => ProposalReview::KEPUTUSAN_ACC,
                'catatan_revisi' => 'Mantap, siap diajukan.',
                'nilai_proposal' => 94,
            ])
            ->assertRedirect(route('admin.proposal.show', $kelompok->id))
            ->assertSessionHas('success');

        $kelompok->refresh();
        $this->assertSame(Kelompok::PROPOSAL_STATUS_ACC, $kelompok->status_proposal);
        $this->assertSame(94, $kelompok->nilai_proposal);

        // Setelah ACC, Ketua tidak bisa upload v3 sembarangan
        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Coba Upload Setelah ACC',
                'proposal_file' => $this->fakePdf('v3.pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard', ['tab' => 'kelompok']))
            ->assertSessionHas('error');

        $this->assertSame(2, $kelompok->proposalSubmissions()->count());

        // Panitia buka revisi ulang -> Ketua bisa upload v3 lagi
        $this->actingAs($regularAdmin)
            ->post(route('admin.proposal.review', $kelompok->id), [
                'keputusan' => ProposalReview::KEPUTUSAN_BUKA_REVISI,
                'catatan_revisi' => 'Tolong update halaman pengesahan.',
            ])
            ->assertRedirect(route('admin.proposal.show', $kelompok->id))
            ->assertSessionHas('success');

        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Judul Draft v3 Pengesahan',
                'proposal_file' => $this->fakePdf('v3.pdf'),
            ])
            ->assertSessionHas('success');

        $this->assertSame(3, $kelompok->proposalSubmissions()->count());
    }

    public function test_admin_can_retry_pending_google_drive_sync(): void
    {
        $shouldFailDrive = true;
        Http::fake([
            'script.google.com/*' => function () use (&$shouldFailDrive) {
                if ($shouldFailDrive) {
                    return Http::response('Server error', 500);
                }

                return Http::response([
                    'status' => 'success',
                    'file_id' => 'drv_recovered',
                    'file_url' => 'https://drive.google.com/file/d/drv_recovered/view',
                    'folder_id' => 'drv_folder_rec',
                    'folder_url' => 'https://drive.google.com/drive/folders/drv_folder_rec',
                ], 200);
            },
        ]);

        $admin = User::create([
            'name' => 'Admin Sync',
            'email' => User::SUPER_ADMIN_EMAIL,
            'password' => Hash::make('Password123'),
        ]);

        extract($this->createKelompokWithMembers());

        // Upload ketika webhook Drive error -> file tetap aman di lokal
        $this->actingAsMahasiswa($ketua)
            ->post(route('mahasiswa.kelompok.proposal.upload'), [
                'judul_proposal' => 'Proposal Pending Drive',
                'proposal_file' => $this->fakePdf('pending.pdf'),
            ])
            ->assertSessionHas('success');

        $submission = ProposalSubmission::firstOrFail();
        $this->assertNull($submission->drive_url);
        $this->assertNotEmpty($submission->drive_sync_error);

        // Retry dari admin setelah webhook Drive pulih
        $shouldFailDrive = false;
        $this->actingAs($admin)
            ->post(route('admin.proposal.sync-drive', $kelompok->id))
            ->assertRedirect(route('admin.proposal.show', $kelompok->id))
            ->assertSessionHas('success');

        $submission->refresh();
        $this->assertSame('https://drive.google.com/file/d/drv_recovered/view', $submission->drive_url);
        $this->assertNull($submission->drive_sync_error);
    }
}
