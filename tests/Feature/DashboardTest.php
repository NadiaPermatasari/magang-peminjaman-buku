<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WithLibraryData;
use Tests\TestCase;

/**
 * Kartu ringkasan dashboard adalah jalan pintas navigasi: tiap kartu harus
 * jadi tautan (bukan sekadar angka), dan satu metrik hanya boleh muncul
 * sekali walau user memegang izin petugas sekaligus admin.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase, WithLibraryData;

    public function test_member_dashboard_is_a_shortcut_menu(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('anggota');
        $this->makeMember($user);
        $hakMilik = Category::factory()->create(['name' => 'Hak Milik']);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $html = $response->getContent();

        // Katalog langsung tampil sebagai ubin Jenis Hak (terfilter), bukan satu ubin "Katalog".
        $response->assertSee('Hak Milik');
        $this->assertStringContainsString('href="'.route('catalog.index', ['category' => $hakMilik->id]).'"', $html);
        $this->assertStringContainsString('href="'.route('catalog.index', ['all' => 1]).'"', $html);

        foreach ([
            'Ajukan Peminjaman' => '/loans/create',
            'Pengajuan Saya' => '/loans',
            'Notifikasi' => '/notifications',
            'Profil Saya' => '/profile',
        ] as $label => $target) {
            $response->assertSee($label);
            $this->assertStringContainsString('href="'.url($target).'"', $html, "Ubin \"{$label}\" tidak tertaut ke {$target}.");
        }

        // Semua jenis hak + "Semua Berkas" + 4 layanan.
        $this->assertSame(Category::count() + 1 + 4, substr_count($html, 'data-shortcut-tile'));
        // Kartu statistik & aktivitas tidak lagi ditampilkan untuk anggota.
        $this->assertSame(0, $this->countStatCards($html));
        $response->assertDontSee('Aktivitas Terbaru');
    }

    public function test_staff_dashboard_has_no_member_shortcuts(): void
    {
        $this->seedRoles();

        $this->actingAs($this->makeUser('super-admin'))->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Layanan Saya');
    }

    public function test_catalog_front_shows_jenis_hak_tiles_until_one_is_chosen(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('anggota');
        $category = Category::factory()->create(['name' => 'Hak Pakai']);
        $book = $this->makeBookWithCopy(['title' => 'Berkas Uji Pakai', 'category_id' => $category->id]);

        $this->actingAs($user)->get('/catalog')
            ->assertOk()
            ->assertSee('Hak Pakai')
            ->assertSee('data-shortcut-tile', false)
            ->assertDontSee('Berkas Uji Pakai');

        $this->actingAs($user)->get('/catalog?category='.$category->id)
            ->assertOk()
            ->assertSee('Berkas Uji Pakai');

        $this->actingAs($user)->get('/catalog?all=1')
            ->assertOk()
            ->assertSee('Berkas Uji Pakai');
    }

    public function test_catalog_search_does_not_leak_inactive_books(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('anggota');
        $this->makeBookWithCopy(['title' => 'Berkas Nonaktif', 'no_hak' => 'HM-777', 'is_active' => false]);

        $this->actingAs($user)->get('/catalog?search=HM-777')
            ->assertOk()
            ->assertDontSee('Berkas Nonaktif');
    }

    public function test_staff_cards_are_clickable_and_not_duplicated(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('super-admin');

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $html = $response->getContent();

        foreach ([
            'Menunggu Verifikasi' => '/loans/pending',
            'Terlambat' => '/loans/overdue',
            'Siap Diambil' => '/loans/ready',
            'Dikembalikan Hari Ini' => '/loans?status=RETURNED',
            'Jatuh Tempo Hari Ini' => '/loans/active',
            'Total Anggota' => '/members',
            'Peminjaman Aktif' => '/loans/active',
            'Pengajuan Pending' => '/loans?status=PENDING',
        ] as $label => $target) {
            $this->assertStringContainsString(
                'href="'.url($target).'"',
                $html,
                "Kartu \"{$label}\" tidak tertaut ke {$target}."
            );
        }

        // Dulu petugas dan admin punya dua blok kartu terpisah, jadi
        // super-admin melihat metrik yang sama dua kali.
        $response->assertDontSee('Perpanjangan Menunggu');
        $this->assertSame(1, substr_count($html, '>Terlambat</p>'));
        $this->assertSame(8, $this->countStatCards($html));
    }

    /** Setiap kartu statistik adalah satu <a> dengan href. */
    private function countStatCards(string $html): int
    {
        return preg_match_all('/<a\s+href="[^"]+"\s+class="relative flex items-center/', $html);
    }
}
