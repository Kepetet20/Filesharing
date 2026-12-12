<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_members_cannot_manage_accounts(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('admin.users.store'), [
                'name' => 'New Member',
                'email' => 'new.member@example.com',
                'password' => 'a-strong-password',
                'password_confirmation' => 'a-strong-password',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_an_administrator_can_create_a_regular_member_account(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $password = 'a-strong-password';

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Tambah anggota')
            ->assertSee('class="nav-link active" href="'.route('admin.users.index').'"', false)
            ->assertDontSee('class="nav-link active" href="'.route('files.index').'"', false);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Member',
                'email' => 'new.member@example.com',
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $member = User::query()->where('email', 'new.member@example.com')->sole();

        $this->assertFalse($member->is_admin);
        $this->assertTrue(Hash::check($password, $member->password));
    }

    public function test_an_administrator_can_promote_an_existing_account_from_the_console(): void
    {
        $member = User::factory()->create();

        $this->artisan('division:promote-admin', ['email' => $member->email])
            ->assertSuccessful();

        $this->assertTrue($member->fresh()->is_admin);
    }

    public function test_an_administrator_can_edit_a_member_and_reset_their_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        $newPassword = 'another-strong-password';

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $member))
            ->assertOk()
            ->assertSee($member->email);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $member), [
                'name' => 'Updated Member',
                'email' => 'updated.member@example.com',
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
                'is_admin' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $member->refresh();

        $this->assertSame('Updated Member', $member->name);
        $this->assertSame('updated.member@example.com', $member->email);
        $this->assertTrue($member->is_admin);
        $this->assertTrue(Hash::check($newPassword, $member->password));
    }

    public function test_an_administrator_can_delete_a_member_and_their_uploaded_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        Storage::disk('local')->put('shared-files/member.txt', 'member file');
        $file = $member->sharedFiles()->create([
            'original_name' => 'member.txt',
            'path' => 'shared-files/member.txt',
            'mime_type' => 'text/plain',
            'size' => 11,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('shared_files', ['id' => $file->id]);
        Storage::disk('local')->assertMissing('shared-files/member.txt');
    }

    public function test_an_administrator_cannot_delete_themselves_or_the_last_administrator(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
            ])
            ->assertSessionHasErrors('is_admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member))
            ->assertRedirect(route('admin.users.index'));
    }
}
