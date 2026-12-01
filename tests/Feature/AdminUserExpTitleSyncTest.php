<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminUserExpTitleSyncTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_quick_update_syncs_title_badge_when_adjusting_reader_exp(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create([
            'role' => 'reader',
            'exp' => 50,
            'title_badge' => 'Tân Thủ Nhập Môn',
        ]);

        // Tăng EXP lên mốc 2000 -> Chiến Tướng Hack Map
        $upgradeResponse = $this->actingAs($admin)->patchJson(
            route('admin.users.quick-update', $reader),
            ['exp' => 2000, 'balance' => 150000]
        );

        $upgradeResponse->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'id' => $reader->id,
                    'exp' => 2000,
                    'balance' => 150000,
                    'title_badge' => 'Chiến Tướng Hack Map',
                ],
            ]);
        $upgradeResponse->assertJsonStructure([
            'user' => ['id', 'exp', 'balance', 'title_badge', 'badge_color', 'badge_icon'],
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'exp' => 2000,
            'title_badge' => 'Chiến Tướng Hack Map',
        ]);
        $this->assertDatabaseHas('wallets', [
            'user_id' => $reader->id,
            'balance' => 150000,
        ]);

        // Giảm EXP xuống 50 -> tụt lại Tân Thủ Nhập Môn
        $downgradeResponse = $this->actingAs($admin)->patchJson(
            route('admin.users.quick-update', $reader),
            ['exp' => 50, 'balance' => 150000]
        );

        $downgradeResponse->assertOk()
            ->assertJsonPath('user.title_badge', 'Tân Thủ Nhập Môn');

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'exp' => 50,
            'title_badge' => 'Tân Thủ Nhập Môn',
        ]);
    }

    public function test_quick_update_keeps_management_staff_max_exp_and_title_while_updating_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'exp' => 9999999,
            'title_badge' => 'Độc Cô Cầu Bại',
        ]);

        $response = $this->actingAs($admin)->patchJson(
            route('admin.users.quick-update', $librarian),
            ['exp' => 10, 'balance' => 500000]
        );

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'id' => $librarian->id,
                    'is_management_staff' => true,
                    'exp' => 9999999,
                    'balance' => 500000,
                    'title_badge' => 'Độc Cô Cầu Bại',
                ],
            ]);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $librarian->id,
            'balance' => 500000,
        ]);
    }

    public function test_batch_quick_update_returns_synced_titles_for_multiple_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $readerA = User::factory()->create(['role' => 'reader', 'exp' => 0, 'title_badge' => 'Tân Thủ Nhập Môn']);
        $readerB = User::factory()->create(['role' => 'reader', 'exp' => 0, 'title_badge' => 'Tân Thủ Nhập Môn']);

        $response = $this->actingAs($admin)->postJson(
            route('admin.users.batch-quick-update'),
            [
                'users' => [
                    ['id' => $readerA->id, 'exp' => 600, 'balance' => 10000],
                    ['id' => $readerB->id, 'exp' => 12000, 'balance' => 20000],
                ],
            ]
        );

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('users.0.title_badge', 'Học Giả Uyên Thâm')
            ->assertJsonPath('users.1.title_badge', 'Độc Cô Cầu Bại');

        $this->assertDatabaseHas('users', ['id' => $readerA->id, 'title_badge' => 'Học Giả Uyên Thâm']);
        $this->assertDatabaseHas('users', ['id' => $readerB->id, 'title_badge' => 'Độc Cô Cầu Bại']);
    }

    public function test_update_role_syncs_martial_title_when_promoting_reader_to_librarian(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create([
            'role' => 'reader',
            'exp' => 20,
            'title_badge' => 'Tân Thủ Nhập Môn',
        ]);

        $response = $this->actingAs($admin)->patchJson(
            route('admin.users.update-role', $reader),
            ['role' => 'librarian']
        );

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'new_role' => 'librarian',
                'title_badge' => 'Độc Cô Cầu Bại',
                'exp' => 9999999,
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'role' => 'librarian',
            'title_badge' => 'Độc Cô Cầu Bại',
        ]);
    }

    public function test_non_admin_cannot_quick_update_user_exp(): void
    {
        $reader = User::factory()->create(['role' => 'reader']);
        $target = User::factory()->create(['role' => 'reader', 'exp' => 100]);

        $response = $this->actingAs($reader)->patchJson(
            route('admin.users.quick-update', $target),
            ['exp' => 9000, 'balance' => 999999]
        );

        $response->assertForbidden();
    }

    public function test_quick_update_rejects_negative_exp(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create(['role' => 'reader']);

        $response = $this->actingAs($admin)->patchJson(
            route('admin.users.quick-update', $reader),
            ['exp' => -5, 'balance' => 1000]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['exp']);
    }
}
