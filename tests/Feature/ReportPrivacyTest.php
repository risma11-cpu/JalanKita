<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Category;
use App\Models\FollowUpPhoto;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReportPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private const JUDUL = 'Lubang Rahasia Beureunuen';

    private User $pemilik;

    private User $wargaLain;

    private User $admin;

    private Category $kategori;

    private Report $laporan;

    /** Pengaman: tes mengosongkan database, jadi hanya boleh memakai SQLite sementara di memori. */
    protected function setUpTraits()
    {
        $koneksi = config('database.default');

        if ($koneksi !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException(
                'Tes dihentikan agar data Anda tidak terhapus. Jalankan "php artisan config:clear" '
                .'dan pastikan phpunit.xml memakai DB_CONNECTION=sqlite serta DB_DATABASE=:memory:.'
            );
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local'); // foto tes tidak masuk ke folder penyimpanan asli

        $this->pemilik = User::factory()->create(['name' => 'Pelapor Rahasia', 'phone' => '081298765432']);
        $this->wargaLain = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
        $this->kategori = Category::create(['name' => 'Jalan Berlubang', 'object_type' => 'jalan']);
        $this->laporan = $this->buatLaporan($this->pemilik, self::JUDUL);
    }

    /* ---------- Pengunjung ---------- */

    public function test_pengunjung_diarahkan_ke_halaman_masuk(): void
    {
        $fotoPerbaikan = $this->prosesLaporan();

        $halaman = [
            route('warga.dashboard'),
            route('warga.map'),
            route('warga.reports.index'),
            route('warga.reports.show', $this->laporan),
            route('warga.reports.edit', $this->laporan),
            route('admin.dashboard'),
            route('admin.map'),
            route('admin.reports.index'),
            route('admin.reports.index', ['ekspor' => 'excel']),
            route('admin.reports.show', $this->laporan),
            route('admin.statistics'),
            route('admin.users.index'),
            route('admin.categories.index'),
            route('profile.edit'),
            route('photos.report', $this->laporan->photos()->first()),
            route('photos.followup', $fotoPerbaikan),
        ];

        foreach ($halaman as $alamat) {
            $this->get($alamat)->assertRedirect(route('login'));
        }

        $this->delete(route('warga.reports.destroy', $this->laporan))->assertRedirect(route('login'));
        $this->assertDatabaseHas('reports', ['id' => $this->laporan->id]);
    }

    public function test_beranda_tidak_menampilkan_data_laporan(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(self::JUDUL)
            ->assertDontSee('Pelapor Rahasia');
    }

    public function test_foto_tidak_bisa_dibuka_lewat_alamat_penyimpanan(): void
    {
        $path = $this->laporan->photos()->first()->path;
        Storage::disk('local')->assertExists($path);

        $status = $this->get('/storage/'.$path)->getStatusCode();

        $this->assertContains($status, [403, 404]);
    }

    /* ---------- Pemilik laporan ---------- */

    public function test_pemilik_bisa_melihat_laporan_dan_fotonya(): void
    {
        $this->actingAs($this->pemilik);

        foreach (['warga.dashboard', 'warga.map', 'warga.reports.index'] as $nama) {
            $this->get(route($nama))->assertOk()->assertSee(self::JUDUL);
        }

        $this->get(route('warga.reports.show', $this->laporan))->assertOk()->assertSee(self::JUDUL);

        $foto = $this->get(route('photos.report', $this->laporan->photos()->first()))->assertOk();
        $this->assertStringContainsString('no-store', $foto->headers->get('Cache-Control'));

        $this->get(route('photos.followup', $this->prosesLaporan()))->assertOk();
    }

    public function test_pemilik_bisa_mengubah_lalu_menghapus_saat_menunggu_verifikasi(): void
    {
        $path = $this->laporan->photos()->first()->path;

        $this->actingAs($this->pemilik)
            ->put(route('warga.reports.update', $this->laporan), $this->isian(['title' => 'Judul sudah diperbaiki']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warga.reports.show', $this->laporan));
        $this->assertDatabaseHas('reports', ['id' => $this->laporan->id, 'title' => 'Judul sudah diperbaiki']);

        $this->delete(route('warga.reports.destroy', $this->laporan))
            ->assertRedirect(route('warga.reports.index'));
        $this->assertDatabaseMissing('reports', ['id' => $this->laporan->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_pemilik_tidak_bisa_mengubah_atau_menghapus_setelah_diverifikasi(): void
    {
        $this->ubahStatus(ReportStatus::Menunggu, ReportStatus::Diverifikasi)->assertSessionHasNoErrors();

        $this->actingAs($this->pemilik);
        $this->get(route('warga.reports.edit', $this->laporan))->assertForbidden();
        $this->put(route('warga.reports.update', $this->laporan), $this->isian(['title' => 'Diubah diam-diam']))->assertForbidden();
        $this->delete(route('warga.reports.destroy', $this->laporan))->assertForbidden();

        $this->assertDatabaseHas('reports', ['id' => $this->laporan->id, 'title' => self::JUDUL]);
    }

    /* ---------- Warga lain ---------- */

    public function test_laporan_tidak_muncul_di_halaman_warga_lain(): void
    {
        $this->actingAs($this->wargaLain);

        $halaman = [
            route('warga.dashboard'),
            route('warga.map'),
            route('warga.reports.index'),
            route('warga.reports.index', ['q' => 'Rahasia']),
        ];

        foreach ($halaman as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee(self::JUDUL);
        }
    }

    public function test_warga_lain_mendapat_404(): void
    {
        $foto = $this->laporan->photos()->first();

        $this->actingAs($this->wargaLain);
        $this->get(route('warga.reports.show', $this->laporan))->assertNotFound();
        $this->get(route('warga.reports.edit', $this->laporan))->assertNotFound();
        $this->put(route('warga.reports.update', $this->laporan), $this->isian(['title' => 'Dibajak']))->assertNotFound();
        $this->delete(route('warga.reports.destroy', $this->laporan))->assertNotFound();
        $this->get(route('photos.report', $foto))->assertNotFound();

        $this->assertDatabaseHas('reports', ['id' => $this->laporan->id, 'title' => self::JUDUL]);
        Storage::disk('local')->assertExists($foto->path);

        $fotoPerbaikan = $this->prosesLaporan();
        $this->actingAs($this->wargaLain)->get(route('photos.followup', $fotoPerbaikan))->assertNotFound();
    }

    public function test_foto_milik_laporan_lain_tidak_bisa_dihapus_lewat_form_ubah(): void
    {
        $fotoOrangLain = $this->buatLaporan($this->wargaLain, 'Laporan warga lain')->photos()->first();

        $this->actingAs($this->pemilik)
            ->put(route('warga.reports.update', $this->laporan), $this->isian(['remove_photos' => [$fotoOrangLain->id]]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('report_photos', ['id' => $fotoOrangLain->id]);
        Storage::disk('local')->assertExists($fotoOrangLain->path);
    }

    /* ---------- Hak akses admin ---------- */

    public function test_warga_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->actingAs($this->pemilik);

        $halaman = [
            route('admin.dashboard'),
            route('admin.map'),
            route('admin.reports.index'),
            route('admin.reports.show', $this->laporan),
            route('admin.statistics'),
            route('admin.statistics', ['ekspor' => 'rekap']),
            route('admin.users.index'),
            route('admin.categories.index'),
        ];

        foreach (['excel', 'csv', 'geojson', 'kml'] as $format) {
            $halaman[] = route('admin.reports.index', ['ekspor' => $format]);
        }

        foreach ($halaman as $alamat) {
            $this->get($alamat)->assertForbidden();
        }

        $this->ubahStatusSebagai($this->pemilik, ReportStatus::Menunggu, ReportStatus::Diverifikasi)->assertForbidden();
        $this->patch(route('admin.users.toggle', $this->wargaLain))->assertForbidden();
        $this->post(route('admin.categories.store'), ['name' => 'Kategori Liar', 'object_type' => 'jalan'])->assertForbidden();

        $this->assertSame(ReportStatus::Menunggu, $this->laporan->fresh()->status);
        $this->assertTrue($this->wargaLain->fresh()->is_active);
        $this->assertDatabaseMissing('categories', ['name' => 'Kategori Liar']);
    }

    public function test_admin_bisa_melihat_semua_laporan_dan_foto(): void
    {
        $fotoPerbaikan = $this->prosesLaporan();
        $this->actingAs($this->admin);

        $this->get(route('admin.reports.index'))->assertOk()->assertSee(self::JUDUL);
        $this->get(route('admin.map'))->assertOk()->assertSee(self::JUDUL);
        $this->get(route('admin.reports.show', $this->laporan))->assertOk()->assertSee(self::JUDUL);
        $this->get(route('photos.report', $this->laporan->photos()->first()))->assertOk();
        $this->get(route('photos.followup', $fotoPerbaikan))->assertOk();

        $excel = $this->get(route('admin.reports.index', ['ekspor' => 'excel']))->assertOk()->streamedContent();
        $this->assertStringContainsString(self::JUDUL, $excel);
    }

    public function test_admin_tidak_bisa_mengubah_atau_menghapus_isi_laporan_warga(): void
    {
        $this->actingAs($this->admin);

        $this->put(route('warga.reports.update', $this->laporan), $this->isian(['title' => 'Diubah admin']))->assertForbidden();
        $this->delete(route('warga.reports.destroy', $this->laporan))->assertForbidden();

        $this->assertDatabaseHas('reports', ['id' => $this->laporan->id, 'title' => self::JUDUL]);
    }

    public function test_unduhan_peta_tidak_memuat_identitas_pelapor(): void
    {
        $this->actingAs($this->admin);

        foreach (['geojson', 'kml'] as $format) {
            $isi = $this->get(route('admin.reports.index', ['ekspor' => $format]))->assertOk()->streamedContent();

            $this->assertStringContainsString($this->laporan->code, $isi);
            $this->assertStringNotContainsString('Pelapor Rahasia', $isi);
            $this->assertStringNotContainsString('081298765432', $isi);
        }
    }

    /* ---------- Aturan status ---------- */

    public function test_penolakan_wajib_memiliki_alasan(): void
    {
        $this->ubahStatus(ReportStatus::Menunggu, ReportStatus::Ditolak)->assertSessionHasErrors('notes');

        $this->assertSame(ReportStatus::Menunggu, $this->laporan->fresh()->status);
    }

    public function test_status_tidak_bisa_melompati_tahap(): void
    {
        $this->ubahStatus(ReportStatus::Menunggu, ReportStatus::Selesai)->assertSessionHasErrors('status');

        $this->assertSame(ReportStatus::Menunggu, $this->laporan->fresh()->status);
    }

    /* ---------- Akun ---------- */

    public function test_akun_nonaktif_dikeluarkan_dan_tidak_bisa_masuk(): void
    {
        $this->pemilik->forceFill(['is_active' => false])->save();

        $this->actingAs($this->pemilik)->get(route('warga.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $this->pemilik->email, 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_bisa_mereset_kata_sandi_warga_dan_warga_bisa_masuk_lagi(): void
    {
        $respons = $this->actingAs($this->admin)->patch(route('admin.users.reset', $this->pemilik));
        $respons->assertSessionHas('temp_password');
        $sementara = session('temp_password');

        $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).{8,}$/', $sementara);

        auth()->logout();
        $this->post(route('login.store'), ['email' => $this->pemilik->email, 'password' => $sementara])
            ->assertRedirect();
        $this->assertAuthenticatedAs($this->pemilik->fresh());
    }

    public function test_reset_kata_sandi_hanya_untuk_admin_dan_hanya_untuk_warga(): void
    {
        $this->actingAs($this->wargaLain)->patch(route('admin.users.reset', $this->pemilik))->assertForbidden();
        $this->actingAs($this->admin)->patch(route('admin.users.reset', $this->admin))->assertForbidden();
    }

    public function test_pendaftaran_dan_ubah_profil_tidak_bisa_menjadi_admin(): void
    {
        $data = ['name' => 'Warga Baru', 'email' => 'baru@example.test', 'phone' => '081234567890'];

        $this->post(route('register.store'), $data + [
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('warga.dashboard'));

        $baru = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_USER, $baru->role);

        $this->actingAs($baru)
            ->put(route('profile.update'), $data + ['role' => User::ROLE_ADMIN])
            ->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_USER, $baru->fresh()->role);
    }

    /* ---------- Semua halaman bisa dibuka ---------- */

    public function test_semua_halaman_admin_terbuka(): void
    {
        $this->actingAs($this->admin);

        // Selama masih ada antrean, menu Verifikasi langsung membuka laporan pertama.
        $this->get(route('admin.reports.index', ['mode' => 'verifikasi']))->assertRedirect();
        $this->prosesLaporan();
        $this->actingAs($this->admin);

        $halaman = [
            route('admin.dashboard'),
            route('admin.dashboard', ['periode' => 'hari']),
            route('admin.map'),
            route('admin.reports.index'),
            route('admin.reports.index', ['mode' => 'verifikasi']),
            route('admin.reports.show', $this->laporan),
            route('admin.statistics'),
            route('admin.statistics', ['dari' => now()->toDateString(), 'type' => 'jalan']),
            route('admin.categories.index'),
            route('admin.users.index'),
            route('profile.edit'),
        ];

        foreach ($halaman as $alamat) {
            $this->get($alamat)->assertOk();
        }

        $rekap = $this->get(route('admin.statistics', ['ekspor' => 'rekap']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Kota Sigli', $rekap);
    }

    public function test_semua_halaman_warga_terbuka(): void
    {
        $this->actingAs($this->pemilik);

        $halaman = [
            route('warga.dashboard'),
            route('warga.map'),
            route('warga.reports.index'),
            route('warga.reports.create'),
            route('warga.reports.show', $this->laporan),
            route('warga.reports.edit', $this->laporan),
            route('profile.edit'),
        ];

        foreach ($halaman as $alamat) {
            $this->get($alamat)->assertOk();
        }
    }

    /* ---------- Alat bantu ---------- */

    private function buatLaporan(User $pelapor, string $judul): Report
    {
        $data = $this->isian(['title' => $judul]);
        unset($data['statement']);

        return app(ReportService::class)->create($pelapor, $data, [$this->foto()]);
    }

    /** Isian form laporan yang sah. */
    private function isian(array $ubahan = []): array
    {
        return array_merge([
            'category_id' => $this->kategori->id,
            'title' => self::JUDUL,
            'description' => 'Lubang cukup dalam dan membahayakan pengendara.',
            'location_name' => 'Jalan Contoh',
            'village' => 'Gampong Contoh',
            'district' => 'Kota Sigli',
            'latitude' => 5.38,
            'longitude' => 95.96,
            'statement' => '1',
        ], $ubahan);
    }

    /** Gambar PNG 1x1 piksel, jadi tes tidak membutuhkan ekstensi GD. */
    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    /** Memverifikasi lalu memproses laporan disertai satu foto tindak lanjut. */
    private function prosesLaporan(): FollowUpPhoto
    {
        $service = app(ReportService::class);
        $service->changeStatus($this->laporan, $this->admin, ReportStatus::Menunggu, ReportStatus::Diverifikasi, null, [], null);
        $service->changeStatus($this->laporan, $this->admin, ReportStatus::Diverifikasi, ReportStatus::Proses, 'Mulai ditangani.', [$this->foto()], null);

        return $this->laporan->followUpPhotos()->firstOrFail();
    }

    private function ubahStatus(ReportStatus $dari, ReportStatus $ke)
    {
        return $this->ubahStatusSebagai($this->admin, $dari, $ke);
    }

    private function ubahStatusSebagai(User $pengguna, ReportStatus $dari, ReportStatus $ke)
    {
        return $this->actingAs($pengguna)->patch(route('admin.reports.status', $this->laporan), [
            'current_status' => $dari->value,
            'status' => $ke->value,
        ]);
    }
}