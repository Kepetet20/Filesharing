<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStorageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_storage_management_is_only_available_to_administrators(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.storage.index'))
            ->assertForbidden();
    }

    public function test_administrator_can_review_storage_usage_and_largest_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'is_admin' => true,
        ]);
        $member = User::factory()->create([
            'name' => 'Division Member',
            'email' => 'member@example.com',
        ]);

        Storage::disk('local')->put('shared-files/small-note.txt', 'note');
        $admin->sharedFiles()->create([
            'original_name' => 'small-note.txt',
            'path' => 'shared-files/small-note.txt',
            'mime_type' => 'text/plain',
            'size' => 100,
        ]);

        Storage::disk('local')->put('shared-files/large-report.pdf', 'report');
        $member->sharedFiles()->create([
            'original_name' => 'large-report.pdf',
            'path' => 'shared-files/large-report.pdf',
            'mime_type' => 'application/pdf',
            'size' => 400,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.storage.index'))
            ->assertOk()
            ->assertSee('class="nav-link active" href="'.route('admin.storage.index').'"', false)
            ->assertSee('Ruang kosong di disk')
            ->assertSee('500.0 B')
            ->assertSee('Pemakaian per anggota')
            ->assertSee('member@example.com')
            ->assertSee('400.0 B')
            ->assertSee('File terbesar')
            ->assertSeeInOrder(['large-report.pdf', 'small-note.txt']);
    }
}
