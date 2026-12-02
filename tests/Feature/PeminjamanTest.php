<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_cannot_access_admin_pages(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);

        $response = $this->actingAs($siswa)->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_online_application_is_pending_and_does_not_reduce_stock(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);

        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), [
            'buku_id' => $buku->id,
            'tanggal_kembali' => now()->addDays(7)->toDateString(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('peminjamen', [
            'user_id' => $siswa->id,
            'buku_id' => $buku->id,
            'status' => 'pending',
        ]);
        $this->assertSame(3, $buku->fresh()->stok);
    }

    public function test_online_application_stores_the_due_date_selected_by_the_student(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);
        $tanggalKembali = now()->addDays(12)->toDateString();

        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), [
            'buku_id' => $buku->id,
            'tanggal_kembali' => $tanggalKembali,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('peminjamen', [
            'user_id' => $siswa->id,
            'buku_id' => $buku->id,
            'tanggal_kembali' => $tanggalKembali,
        ]);
    }

    public function test_online_application_requires_a_due_date(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);

        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), [
            'buku_id' => $buku->id,
        ]);

        $response->assertSessionHasErrors('tanggal_kembali');
        $this->assertDatabaseCount('peminjamen', 0);
    }

    public function test_online_application_rejects_a_due_date_before_today(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);

        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), [
            'buku_id' => $buku->id,
            'tanggal_kembali' => now()->subDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors('tanggal_kembali');
        $this->assertDatabaseCount('peminjamen', 0);
    }

    public function test_student_cannot_submit_a_duplicate_active_application_for_the_same_book(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);
        $payload = [
            'buku_id' => $buku->id,
            'tanggal_kembali' => now()->addDays(3)->toDateString(),
        ];

        $this->actingAs($siswa)->post(route('peminjaman.store'), $payload);
        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), $payload);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('peminjamen', 1);
    }

    public function test_student_cannot_exceed_the_default_three_active_loans(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        foreach (['pending', 'dipinjam', 'pending'] as $status) {
            $this->createPeminjaman($siswa, $this->createBuku(stok: 2), $status);
        }
        $bukuBaru = $this->createBuku(stok: 2);

        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), [
            'buku_id' => $bukuBaru->id,
            'tanggal_kembali' => now()->addDays(5)->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(3, Peminjaman::where('user_id', $siswa->id)
            ->whereIn('status', ['pending', 'dipinjam'])
            ->count());
    }

    public function test_admin_can_update_the_active_loan_limit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/settings')
            ->assertOk()
            ->assertSee('name="max_active_loans_per_student"', false);

        $response = $this->actingAs($admin)->put('/admin/settings', [
            'max_active_loans_per_student' => 5,
        ]);

        $response->assertRedirect('/admin/settings');
        $this->assertDatabaseHas('library_settings', [
            'max_active_loans_per_student' => 5,
        ]);
    }

    public function test_admin_can_raise_the_limit_and_a_student_can_use_the_new_limit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($admin)->put('/admin/settings', [
            'max_active_loans_per_student' => 4,
        ])->assertRedirect('/admin/settings');

        foreach (['pending', 'dipinjam', 'pending'] as $status) {
            $this->createPeminjaman($siswa, $this->createBuku(stok: 2), $status);
        }
        $bukuBaru = $this->createBuku(stok: 2);

        $response = $this->actingAs($siswa)->post(route('peminjaman.store'), [
            'buku_id' => $bukuBaru->id,
            'tanggal_kembali' => now()->addDays(5)->toDateString(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('peminjamen', [
            'user_id' => $siswa->id,
            'buku_id' => $bukuBaru->id,
            'status' => 'pending',
        ]);
    }

    public function test_student_cannot_access_admin_loan_settings(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($siswa)->get('/admin/settings')->assertForbidden();
    }

    public function test_admin_offline_loan_obeys_the_students_active_loan_limit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        foreach (['pending', 'dipinjam', 'pending'] as $status) {
            $this->createPeminjaman($siswa, $this->createBuku(stok: 2), $status);
        }
        $bukuBaru = $this->createBuku(stok: 2);

        $response = $this->actingAs($admin)
            ->from(route('admin.peminjaman.create'))
            ->post(route('admin.peminjaman.store'), [
                'user_id' => $siswa->id,
                'buku_id' => $bukuBaru->id,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali' => now()->addDays(7)->toDateString(),
            ]);

        $response->assertRedirect(route('admin.peminjaman.create'));
        $response->assertSessionHas('error');
        $this->assertSame(3, Peminjaman::where('user_id', $siswa->id)
            ->whereIn('status', ['pending', 'dipinjam'])
            ->count());
        $this->assertSame(2, $bukuBaru->fresh()->stok);
    }

    public function test_student_history_shows_return_action_for_borrowed_records(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 1);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'dipinjam');

        $response = $this->actingAs($siswa)->get(route('peminjaman.riwayat'));

        $response->assertOk();
        $response->assertSee('Kembalikan Buku');
        $response->assertSee(route('peminjaman.kembalikan', $peminjaman->id), false);
    }

    public function test_student_can_return_their_own_book_and_stock_increases_once(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'dipinjam');

        $response = $this->actingAs($siswa)
            ->patch(route('peminjaman.kembalikan', $peminjaman->id));

        $response->assertRedirect();
        $this->assertSame('dikembalikan', $peminjaman->fresh()->status);
        $this->assertNotNull($peminjaman->fresh()->tanggal_pengembalian_aktual);
        $this->assertSame(3, $buku->fresh()->stok);
    }

    public function test_student_cannot_return_another_students_book(): void
    {
        $pemilik = User::factory()->create(['role' => 'siswa']);
        $siswaLain = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);
        $peminjaman = $this->createPeminjaman($pemilik, $buku, 'dipinjam');

        $response = $this->actingAs($siswaLain)
            ->patch(route('peminjaman.kembalikan', $peminjaman->id));

        $response->assertNotFound();
        $this->assertSame('dipinjam', $peminjaman->fresh()->status);
        $this->assertSame(2, $buku->fresh()->stok);
    }

    public function test_admin_waits_for_students_to_return_borrowed_books(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 1);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'dipinjam');

        $response = $this->actingAs($admin)->get(route('admin.peminjaman.index'));

        $response->assertOk();
        $response->assertSee('Menunggu dikembalikan siswa');
        $response->assertDontSee(route('admin.peminjaman.return', $peminjaman->id), false);
    }

    public function test_admin_and_student_dashboards_mark_overdue_loans(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 1);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'dipinjam');
        $peminjaman->update(['tanggal_kembali' => now()->subDay()->toDateString()]);

        $this->actingAs($siswa)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Terlambat');

        $this->actingAs($admin)->get(route('admin.peminjaman.index'))
            ->assertOk()
            ->assertSee('Terlambat');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Terlambat');
    }

    public function test_admin_book_list_hides_delete_action_while_a_book_is_borrowed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 0);
        $this->createPeminjaman($siswa, $buku, 'dipinjam');

        $response = $this->actingAs($admin)->get(route('admin.buku.index'));

        $response->assertOk();
        $response->assertSee('Sedang dipinjam');
        $response->assertDontSee(route('admin.buku.destroy', $buku->id).'"', false);
    }

    public function test_admin_book_list_hides_delete_action_while_an_application_is_pending(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);
        $this->createPeminjaman($siswa, $buku, 'pending');

        $response = $this->actingAs($admin)->get(route('admin.buku.index'));

        $response->assertOk();
        $response->assertSee('Menunggu persetujuan');
        $response->assertDontSee(route('admin.buku.destroy', $buku->id).'"', false);
    }

    public function test_approval_marks_loan_as_borrowed_and_reduces_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'pending');

        $response = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.approve', $peminjaman));

        $response->assertRedirect(route('admin.peminjaman.index'));
        $response->assertSessionHas('success');
        $this->assertSame('dipinjam', $peminjaman->fresh()->status);
        $this->assertSame(2, $buku->fresh()->stok);
    }

    public function test_rejection_marks_loan_rejected_without_reducing_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'pending');

        $response = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.reject', $peminjaman));

        $response->assertRedirect(route('admin.peminjaman.index'));
        $response->assertSessionHas('success');
        $this->assertSame('ditolak', $peminjaman->fresh()->status);
        $this->assertSame(3, $buku->fresh()->stok);
    }

    public function test_rejection_cannot_change_a_loan_that_is_not_pending(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);

        foreach (['dipinjam', 'dikembalikan', 'ditolak'] as $status) {
            $peminjaman = $this->createPeminjaman($siswa, $buku, $status);

            $response = $this->actingAs($admin)
                ->from(route('admin.peminjaman.index'))
                ->patch(route('admin.peminjaman.reject', $peminjaman));

            $response->assertRedirect(route('admin.peminjaman.index'));
            $response->assertSessionHas('error', 'Pengajuan ini sudah diproses.');
            $this->assertSame($status, $peminjaman->fresh()->status);
            $this->assertSame(3, $buku->fresh()->stok);
        }
    }

    public function test_repeated_rejection_does_not_report_success_or_change_stock_twice(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'pending');

        $firstResponse = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.reject', $peminjaman));

        $firstResponse->assertSessionHas('success', 'Pengajuan berhasil ditolak!');

        $secondResponse = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.reject', $peminjaman));

        $secondResponse->assertSessionHas('error', 'Pengajuan ini sudah diproses.');
        $secondResponse->assertSessionMissing('success');
        $this->assertSame('ditolak', $peminjaman->fresh()->status);
        $this->assertSame(3, $buku->fresh()->stok);
    }

    public function test_offline_loan_is_immediately_borrowed_and_reduces_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 3);

        $response = $this->actingAs($admin)->post(route('admin.peminjaman.store'), [
            'user_id' => $siswa->id,
            'buku_id' => $buku->id,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali' => now()->addDays(7)->toDateString(),
        ]);

        $response->assertRedirect(route('admin.peminjaman.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('peminjamen', [
            'user_id' => $siswa->id,
            'buku_id' => $buku->id,
            'status' => 'dipinjam',
        ]);
        $this->assertSame(2, $buku->fresh()->stok);
    }

    public function test_return_increases_stock_and_cannot_be_recorded_twice(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 2);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'dipinjam');

        $firstResponse = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.return', $peminjaman));

        $firstResponse->assertRedirect(route('admin.peminjaman.index'));
        $firstResponse->assertSessionHas('success');
        $this->assertSame('dikembalikan', $peminjaman->fresh()->status);
        $this->assertNotNull($peminjaman->fresh()->tanggal_pengembalian_aktual);
        $this->assertSame(3, $buku->fresh()->stok);

        $secondResponse = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.return', $peminjaman));

        $secondResponse->assertRedirect(route('admin.peminjaman.index'));
        $secondResponse->assertSessionHas('error', 'Buku ini tidak sedang dipinjam.');
        $this->assertSame('dikembalikan', $peminjaman->fresh()->status);
        $this->assertSame(3, $buku->fresh()->stok);
    }

    public function test_approval_is_rejected_when_stock_is_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $buku = $this->createBuku(stok: 0);
        $peminjaman = $this->createPeminjaman($siswa, $buku, 'pending');

        $response = $this->actingAs($admin)
            ->from(route('admin.peminjaman.index'))
            ->patch(route('admin.peminjaman.approve', $peminjaman));

        $response->assertRedirect(route('admin.peminjaman.index'));
        $response->assertSessionHas('error', 'Stok buku habis. Pengajuan tidak dapat disetujui.');
        $this->assertSame('pending', $peminjaman->fresh()->status);
        $this->assertSame(0, $buku->fresh()->stok);
    }

    private function createBuku(int $stok): Buku
    {
        return Buku::create([
            'judul' => 'Buku Test',
            'penulis' => 'Penulis Test',
            'penerbit' => 'Penerbit Test',
            'tahun_terbit' => 2025,
            'stok' => $stok,
        ]);
    }

    private function createPeminjaman(User $siswa, Buku $buku, string $status): Peminjaman
    {
        return Peminjaman::create([
            'user_id' => $siswa->id,
            'buku_id' => $buku->id,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali' => now()->addDays(7)->toDateString(),
            'status' => $status,
        ]);
    }
}
