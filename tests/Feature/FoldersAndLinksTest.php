<?php

namespace Tests\Feature;

use App\Models\SharedFile;
use App\Models\SharedFolder;
use App\Models\SharedLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FoldersAndLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_can_create_nested_folders_and_upload_into_them(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('folders.store'), ['name' => 'Reports'])
            ->assertRedirect(route('files.index'));

        $parent = SharedFolder::query()->where('name', 'Reports')->sole();

        $this->actingAs($user)
            ->post(route('folders.store'), [
                'name' => 'Monthly',
                'parent_id' => $parent->id,
            ])
            ->assertRedirect(route('files.index', ['folder' => $parent->id]));

        $child = SharedFolder::query()->where('name', 'Monthly')->sole();

        $this->actingAs($user)
            ->post(route('files.store'), [
                'folder_id' => $child->id,
                'files' => [
                    UploadedFile::fake()->createWithContent('summary.txt', 'Monthly summary'),
                ],
            ])
            ->assertRedirect(route('files.index', ['folder' => $child->id]));

        $this->actingAs($user)
            ->get(route('files.index', ['folder' => $child->id]))
            ->assertOk()
            ->assertSee('summary.txt')
            ->assertSee('Reports')
            ->assertSee('Monthly')
            ->assertSee('Kembali')
            ->assertSee('href="'.route('files.index', ['folder' => $parent->id]).'"', false);

        $this->actingAs($user)
            ->get(route('files.index'))
            ->assertSee('Reports')
            ->assertDontSee('summary.txt');

        $this->assertDatabaseHas('shared_files', [
            'original_name' => 'summary.txt',
            'folder_id' => $child->id,
        ]);
    }

    public function test_deleting_a_file_keeps_the_member_in_its_folder(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $folder = $user->sharedFolders()->create(['name' => 'Reports']);
        Storage::disk('local')->put('shared-files/summary.txt', 'Monthly summary');
        $sharedFile = $user->sharedFiles()->create([
            'original_name' => 'summary.txt',
            'folder_id' => $folder->id,
            'path' => 'shared-files/summary.txt',
            'mime_type' => 'text/plain',
            'size' => 15,
        ]);

        $this->actingAs($user)
            ->delete(route('files.destroy', $sharedFile))
            ->assertRedirect(route('files.index', ['folder' => $folder->id]));

        $this->get(route('files.index', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('Belum ada berkas')
            ->assertSee('href="'.route('files.index').'"', false);
    }

    public function test_folder_owner_can_delete_a_folder_and_all_its_contents(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $fileOwner = User::factory()->create();
        $parent = $owner->sharedFolders()->create(['name' => 'Reports']);
        $child = $fileOwner->sharedFolders()->create([
            'parent_id' => $parent->id,
            'name' => 'Monthly',
        ]);
        Storage::disk('local')->put('shared-files/summary.txt', 'Monthly summary');
        $sharedFile = $fileOwner->sharedFiles()->create([
            'original_name' => 'summary.txt',
            'folder_id' => $child->id,
            'path' => 'shared-files/summary.txt',
            'mime_type' => 'text/plain',
            'size' => 15,
        ]);
        $shareLink = $sharedFile->shareLinks()->create([
            'user_id' => $fileOwner->id,
            'token' => Str::random(64),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($owner)
            ->get(route('files.index'))
            ->assertOk()
            ->assertSee('Aksi folder Reports')
            ->assertSee('Ketik <strong>Reports</strong> untuk mengonfirmasi', false)
            ->assertSee('name="confirmation"', false);

        $this->actingAs($owner)
            ->delete(route('folders.destroy', $parent), ['confirmation' => 'Wrong name'])
            ->assertSessionHasErrors('confirmation');

        $this->assertDatabaseHas('shared_folders', ['id' => $parent->id]);

        $this->actingAs($owner)
            ->delete(route('folders.destroy', $parent), ['confirmation' => 'Reports'])
            ->assertRedirect(route('files.index'))
            ->assertSessionHas('status', 'Folder beserta seluruh isi di dalamnya berhasil dihapus.');

        $this->assertDatabaseMissing('shared_folders', ['id' => $parent->id]);
        $this->assertDatabaseMissing('shared_folders', ['id' => $child->id]);
        $this->assertDatabaseMissing('shared_files', ['id' => $sharedFile->id]);
        $this->assertDatabaseMissing('shared_links', ['id' => $shareLink->id]);
        Storage::disk('local')->assertMissing('shared-files/summary.txt');
    }

    public function test_members_cannot_delete_a_folder_they_do_not_own(): void
    {
        $owner = User::factory()->create();
        $otherMember = User::factory()->create();
        $folder = $owner->sharedFolders()->create(['name' => 'Reports']);

        $this->actingAs($otherMember)
            ->delete(route('folders.destroy', $folder))
            ->assertForbidden();

        $this->assertDatabaseHas('shared_folders', ['id' => $folder->id]);
    }

    public function test_folder_owner_can_rename_a_folder(): void
    {
        $owner = User::factory()->create();
        $folder = $owner->sharedFolders()->create(['name' => 'Reports']);

        $this->actingAs($owner)
            ->get(route('files.index'))
            ->assertOk()
            ->assertSee('Ubah nama folder');

        $this->actingAs($owner)
            ->put(route('folders.update', $folder), ['name' => 'Quarterly Reports'])
            ->assertRedirect(route('files.index'))
            ->assertSessionHas('status', 'Nama folder berhasil diubah.');

        $this->assertSame('Quarterly Reports', $folder->fresh()->name);
    }

    public function test_folder_names_must_be_unique_when_renaming(): void
    {
        $owner = User::factory()->create();
        $folder = $owner->sharedFolders()->create(['name' => 'Reports']);
        $owner->sharedFolders()->create(['name' => 'Archive']);

        $this->actingAs($owner)
            ->put(route('folders.update', $folder), ['name' => 'Archive'])
            ->assertSessionHasErrors('name');

        $this->assertSame('Reports', $folder->fresh()->name);
    }

    public function test_members_cannot_rename_a_folder_they_do_not_own(): void
    {
        $owner = User::factory()->create();
        $otherMember = User::factory()->create();
        $folder = $owner->sharedFolders()->create(['name' => 'Reports']);

        $this->actingAs($otherMember)
            ->put(route('folders.update', $folder), ['name' => 'Changed'])
            ->assertForbidden();

        $this->assertSame('Reports', $folder->fresh()->name);
    }

    public function test_uploading_a_folder_preserves_its_nested_structure(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $destination = $user->sharedFolders()->create(['name' => 'Incoming']);

        $this->actingAs($user)
            ->postJson(route('files.store'), [
                'folder_id' => $destination->id,
                'files' => [
                    UploadedFile::fake()->createWithContent('report.txt', 'Report'),
                    UploadedFile::fake()->createWithContent('old.csv', 'id,name'),
                ],
                'relative_paths' => [
                    'Quarterly/report.txt',
                    'Quarterly/Archive/old.csv',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('redirect', route('files.index', ['folder' => $destination->id]));

        $quarterly = SharedFolder::query()
            ->where('parent_id', $destination->id)
            ->where('name', 'Quarterly')
            ->sole();
        $archive = SharedFolder::query()
            ->where('parent_id', $quarterly->id)
            ->where('name', 'Archive')
            ->sole();

        $this->assertDatabaseHas('shared_files', [
            'original_name' => 'report.txt',
            'folder_id' => $quarterly->id,
        ]);
        $this->assertDatabaseHas('shared_files', [
            'original_name' => 'old.csv',
            'folder_id' => $archive->id,
        ]);
        $this->assertDatabaseCount('shared_files', 2);
    }

    public function test_folder_upload_rejects_traversal_paths(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('files.store'), [
                'files' => [
                    UploadedFile::fake()->createWithContent('report.txt', 'Report'),
                ],
                'relative_paths' => ['../outside.txt'],
            ])
            ->assertSessionHasErrors('relative_paths');

        $this->assertDatabaseCount('shared_folders', 0);
        $this->assertDatabaseCount('shared_files', 0);
    }

    public function test_folder_upload_batches_can_reuse_the_same_folder_tree(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $uploads = [];

        for ($index = 1; $index <= 21; $index++) {
            $uploads[] = UploadedFile::fake()->createWithContent("report-{$index}.txt", 'Report');
        }

        foreach (array_chunk($uploads, 20) as $batchIndex => $batch) {
            $startIndex = $batchIndex * 20;
            $relativePaths = [];

            foreach ($batch as $index => $uploadedFile) {
                $relativePaths[] = 'Department/Reports/'.($startIndex + $index + 1).'-'.$uploadedFile->getClientOriginalName();
            }

            $this->actingAs($user)
                ->postJson(route('files.store'), [
                    'files' => $batch,
                    'relative_paths' => $relativePaths,
                ])
                ->assertOk()
                ->assertJsonPath('redirect', route('files.index'));
        }

        $department = SharedFolder::query()->where('name', 'Department')->sole();
        $reports = SharedFolder::query()
            ->where('parent_id', $department->id)
            ->where('name', 'Reports')
            ->sole();

        $this->assertDatabaseCount('shared_folders', 2);
        $this->assertDatabaseCount('shared_files', 21);
        $this->assertSame(21, $reports->files()->count());
    }

    public function test_folder_names_must_be_unique_within_the_same_parent(): void
    {
        $user = User::factory()->create();
        $parent = SharedFolder::query()->create([
            'user_id' => $user->id,
            'name' => 'Parent',
        ]);
        SharedFolder::query()->create([
            'user_id' => $user->id,
            'parent_id' => $parent->id,
            'name' => 'Reports',
        ]);

        $this->actingAs($user)
            ->post(route('folders.store'), [
                'name' => 'Reports',
                'parent_id' => $parent->id,
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('shared_folders', 2);
    }

    public function test_file_owners_can_create_and_revoke_expiring_share_links(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherMember = User::factory()->create();
        Storage::disk('local')->put('shared-files/plan.txt', 'team plan');
        $sharedFile = $owner->sharedFiles()->create([
            'original_name' => 'plan.txt',
            'path' => 'shared-files/plan.txt',
            'mime_type' => 'text/plain',
            'size' => 9,
        ]);

        $this->actingAs($otherMember)
            ->get(route('files.share', $sharedFile))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('files.index'))
            ->assertSee('Bagikan');

        $this->actingAs($owner)
            ->post(route('files.share.store', $sharedFile), ['expires_in_days' => 7])
            ->assertRedirect(route('files.share', $sharedFile))
            ->assertSessionHas('createdShareUrl');

        $shareLink = SharedLink::query()->sole();
        $this->assertSame($owner->id, $shareLink->user_id);
        $this->assertTrue($shareLink->expires_at->isFuture());
        $this->assertTrue($shareLink->expires_at->lessThanOrEqualTo(now()->addDays(7)));

        $this->actingAs($owner)
            ->get(route('files.share', $sharedFile))
            ->assertOk()
            ->assertSee('Buat tautan berbagi')
            ->assertSee(route('shares.show', $shareLink->token));

        $this->actingAs($owner)
            ->delete(route('files.share-links.destroy', [$sharedFile, $shareLink]))
            ->assertRedirect(route('files.share', $sharedFile));

        $this->assertDatabaseMissing('shared_links', ['id' => $shareLink->id]);
    }

    public function test_an_anonymous_recipient_can_view_and_download_a_valid_share_link(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('shared-files/brief.txt', 'brief');
        $owner = User::factory()->create();
        $sharedFile = $owner->sharedFiles()->create([
            'original_name' => 'brief.txt',
            'path' => 'shared-files/brief.txt',
            'mime_type' => 'text/plain',
            'size' => 5,
        ]);
        $shareLink = $sharedFile->shareLinks()->create([
            'user_id' => $owner->id,
            'token' => Str::random(64),
            'expires_at' => now()->addDay(),
        ]);

        $this->get(route('shares.show', $shareLink->token))
            ->assertOk()
            ->assertSee('brief.txt');

        $this->get(route('shares.download', $shareLink->token))
            ->assertOk()
            ->assertDownload('brief.txt');
    }

    public function test_expired_share_links_cannot_be_opened(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('shared-files/old.txt', 'old');
        $owner = User::factory()->create();
        $sharedFile = $owner->sharedFiles()->create([
            'original_name' => 'old.txt',
            'path' => 'shared-files/old.txt',
            'mime_type' => 'text/plain',
            'size' => 3,
        ]);
        $shareLink = $sharedFile->shareLinks()->create([
            'user_id' => $owner->id,
            'token' => Str::random(64),
            'expires_at' => now()->subMinute(),
        ]);

        $this->get(route('shares.show', $shareLink->token))->assertStatus(410);
    }
}
