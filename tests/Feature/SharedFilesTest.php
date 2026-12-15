<?php

namespace Tests\Feature;

use App\Models\SharedFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SharedFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_sign_in_to_view_shared_files(): void
    {
        $this->get(route('files.index'))->assertRedirect(route('login'));
    }

    public function test_login_page_uses_the_department_name(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>File Sharing · Divisi Operational Control</title>', false)
            ->assertSee('File Sharing')
            ->assertSee('OPERATIONAL CONTROL')
            ->assertSeeInOrder([
                '<h1>File Sharing</h1>',
                '<img class="login-logo" src="'.asset('images/logo_sampoerna.png').'" alt="Sampoerna Kayoe">',
                '<p class="login-department">OPERATIONAL CONTROL</p>',
            ], false);
    }

    public function test_a_member_can_upload_and_download_a_shared_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('files.index'))
            ->assertOk()
            ->assertSee('class="nav-link active" href="'.route('files.index').'"', false)
            ->assertDontSee('class="nav-link active" href="'.route('admin.users.index').'"', false)
            ->assertDontSee('class="upload-panel"', false)
            ->assertDontSee('name="files[]"', false);

        $folder = $user->sharedFolders()->create(['name' => 'Meeting Notes']);

        $this->actingAs($user)
            ->get(route('files.index', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('data-file-dropzone', false)
            ->assertSee('name="files[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('Seret berkas atau folder ke sini')
            ->assertSee('webkitdirectory', false)
            ->assertSee('Tanpa batas jumlah berkas');

        $this->actingAs($user)
            ->withSession(['status' => 'Berkas berhasil diunggah.'])
            ->get(route('files.index'))
            ->assertOk()
            ->assertSee('data-toast', false)
            ->assertSee('data-toast-close', false)
            ->assertSee('Berkas berhasil diunggah.');

        $this->actingAs($user)
            ->post(route('files.store'), [
                'files' => [
                    UploadedFile::fake()->createWithContent('meeting-notes.txt', 'Team meeting notes.'),
                ],
            ])
            ->assertRedirect(route('files.index'));

        $sharedFile = SharedFile::query()->sole();
        Storage::disk('local')->assertExists($sharedFile->path);

        $this->actingAs($user)
            ->get(route('files.preview', $sharedFile))
            ->assertOk()
            ->assertSee(route('files.preview-content', $sharedFile));

        $this->actingAs(User::factory()->create())
            ->get(route('files.download', $sharedFile))
            ->assertOk()
            ->assertDownload('meeting-notes.txt');

        $this->actingAs($user)
            ->get(route('files.preview-content', $sharedFile))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');
    }

    public function test_members_cannot_upload_executable_files(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('files.store'), [
                'files' => [
                    UploadedFile::fake()->create('script.php', 2, 'application/x-php'),
                ],
            ])
            ->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('shared_files', 0);
    }

    public function test_a_member_can_upload_multiple_files_at_once(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('files.store'), [
                'files' => [
                    UploadedFile::fake()->createWithContent('report.txt', 'Report contents'),
                    UploadedFile::fake()->createWithContent('notes.csv', 'item,count'),
                ],
            ])
            ->assertRedirect(route('files.index'))
            ->assertSessionHas('status', '2 berkas berhasil diunggah dan dibagikan.');

        $this->assertDatabaseCount('shared_files', 2);

        foreach (SharedFile::query()->get() as $sharedFile) {
            Storage::disk('local')->assertExists($sharedFile->path);
        }
    }

    public function test_an_ajax_upload_returns_the_folder_url_and_success_message(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('files.store'), [
                'files' => [
                    UploadedFile::fake()->createWithContent('report.txt', 'Report contents'),
                ],
            ])
            ->assertOk()
            ->assertJsonPath('redirect', route('files.index'))
            ->assertSessionHas('status', '1 berkas berhasil diunggah dan dibagikan.');

        $this->assertDatabaseCount('shared_files', 1);
    }

    public function test_retrying_the_same_upload_id_does_not_create_a_duplicate_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $payload = [
            'files' => [
                UploadedFile::fake()->createWithContent('report.txt', 'Report contents'),
            ],
            'upload_id' => 'background-upload-123',
        ];

        $this->actingAs($user)
            ->postJson(route('files.store'), $payload)
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('files.store'), $payload)
            ->assertOk();

        $this->assertDatabaseCount('shared_files', 1);
        $this->assertDatabaseHas('shared_files', [
            'upload_id' => 'background-upload-123',
        ]);
    }

    public function test_a_member_cannot_upload_more_than_twenty_files_at_once(): void
    {
        $files = [];

        for ($index = 0; $index < 21; $index++) {
            $files[] = UploadedFile::fake()->createWithContent("report-{$index}.txt", 'Report');
        }

        $this->actingAs(User::factory()->create())
            ->post(route('files.store'), ['files' => $files])
            ->assertSessionHasErrors('files');

        $this->assertDatabaseCount('shared_files', 0);
    }

    public function test_a_member_can_upload_a_zip_archive(): void
    {
        Storage::fake('local');
        $archivePath = tempnam(sys_get_temp_dir(), 'shared-archive-');
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($archivePath, ZipArchive::OVERWRITE));
        $archive->addFromString('reports/summary.txt', 'Monthly summary');
        $archive->close();

        try {
            $this->actingAs(User::factory()->create())
                ->post(route('files.store'), [
                    'files' => [
                        new UploadedFile(
                            $archivePath,
                            'reports.zip',
                            'application/zip',
                            null,
                            true,
                        ),
                    ],
                ])
                ->assertRedirect(route('files.index'));
        } finally {
            unlink($archivePath);
        }

        $sharedFile = SharedFile::query()->sole();
        $this->assertSame('reports.zip', $sharedFile->original_name);
        Storage::disk('local')->assertExists($sharedFile->path);
    }

    public function test_members_can_preview_xlsx_spreadsheets(): void
    {
        Storage::fake('local');
        $path = 'shared-files/stock.xlsx';
        Storage::disk('local')->put($path, '');
        $archive = new ZipArchive;
        $this->assertSame( true, $archive->open(Storage::disk('local')->path($path), ZipArchive::OVERWRITE));

        $archive->addFromString(
            'xl/workbook.xml',
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data_Log" sheetId="1" r:id="rId1"/><sheet name="Master_Jenis_Kayu" sheetId="2" r:id="rId2"/></sheets></workbook>',
        );
        $archive->addFromString(
            'xl/_rels/workbook.xml.rels',
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/></Relationships>',
        );
        $archive->addFromString(
            'xl/sharedStrings.xml',
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Product</t></si><si><t>Quantity</t></si><si><t>Widget</t></si><si><t>Jenis</t></si><si><t>Kayu Meranti</t></si></sst>',
        );
        $archive->addFromString(
            'xl/worksheets/sheet1.xml',
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row><row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2"><v>125</v></c></row></sheetData></worksheet>',
        );
        $archive->addFromString(
            'xl/worksheets/sheet2.xml',
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>3</v></c></row><row r="2"><c r="A2" t="s"><v>4</v></c></row></sheetData></worksheet>',
        );
        $archive->close();

        $user = User::factory()->create();
        $sharedFile = $user->sharedFiles()->create([
            'original_name' => 'stock.xlsx',
            'path' => $path,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'size' => Storage::disk('local')->size($path),
        ]);

        $this->actingAs($user)
            ->get(route('files.index'))
            ->assertOk()
            ->assertSee('Lihat')
            ->assertSee(route('files.preview', $sharedFile));

        $this->get(route('files.preview', $sharedFile))
            ->assertOk()
        ->assertSee('Data_Log')
            ->assertSee('Product')
        ->assertSee('125')
        ->assertSee(route('files.preview', ['sharedFile' => $sharedFile, 'sheet' => 1]));

        $this->get(route('files.preview', ['sharedFile' => $sharedFile, 'sheet' => 1]))
        ->assertOk()
        ->assertSee('Master_Jenis_Kayu')
        ->assertSee('Kayu Meranti');

        $this->get(route('files.preview-content', $sharedFile))
            ->assertStatus(415);
    }

    public function test_members_can_preview_docx_word_documents(): void
    {
        Storage::fake('local');
        $path = 'shared-files/report.docx';
        Storage::disk('local')->put($path, '');
        $archive = new ZipArchive;
        $this->assertTrue($archive->open(Storage::disk('local')->path($path), ZipArchive::OVERWRITE));
        $archive->addFromString(
            'word/document.xml',
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Monthly Report</w:t></w:r></w:p><w:p><w:r><w:t>Team meeting notes &amp; decisions.</w:t></w:r></w:p><w:tbl><w:tr><w:tc><w:p><w:r><w:t>Project</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Status</w:t></w:r></w:p></w:tc></w:tr></w:tbl><w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/></w:sectPr></w:body></w:document>',
        );
        $archive->close();

        $user = User::factory()->create();
        $folder = $user->sharedFolders()->create(['name' => 'Reports']);
        $sharedFile = $user->sharedFiles()->create([
            'original_name' => 'report.docx',
            'path' => $path,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'size' => Storage::disk('local')->size($path),
            'folder_id' => $folder->id,
        ]);

        $this->actingAs($user)
            ->get(route('files.index', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('css/app.css?v='.md5_file(public_path('css/app.css')), false)
            ->assertSee(route('files.preview', ['sharedFile' => $sharedFile, 'folder' => $folder->id]));

        $this->get(route('files.preview', ['sharedFile' => $sharedFile, 'folder' => $folder->id]))
            ->assertOk()
            ->assertSee(route('files.preview-content', [
                'sharedFile' => $sharedFile,
                'v' => $sharedFile->updated_at->timestamp,
            ]))
            ->assertSee(route('files.index', ['folder' => $folder->id]));

        $response = $this->get(route('files.preview-content', $sharedFile));
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
    }

    public function test_only_the_uploader_can_delete_a_shared_file(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherMember = User::factory()->create();
        Storage::disk('local')->put('shared-files/notes.txt', 'notes');
        $sharedFile = SharedFile::query()->create([
            'user_id' => $owner->id,
            'original_name' => 'notes.txt',
            'path' => 'shared-files/notes.txt',
            'mime_type' => 'text/plain',
            'size' => 5,
        ]);

        $this->actingAs($otherMember)
            ->delete(route('files.destroy', $sharedFile))
            ->assertForbidden();

        $this->assertDatabaseHas('shared_files', ['id' => $sharedFile->id]);
        Storage::disk('local')->assertExists($sharedFile->path);

        $this->actingAs($owner)
            ->delete(route('files.destroy', $sharedFile))
            ->assertRedirect(route('files.index'));

        $this->assertDatabaseMissing('shared_files', ['id' => $sharedFile->id]);
        Storage::disk('local')->assertMissing('shared-files/notes.txt');
    }

    public function test_an_administrator_can_delete_a_file_uploaded_by_another_member(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        Storage::disk('local')->put('shared-files/team-plan.txt', 'team plan');
        $sharedFile = $owner->sharedFiles()->create([
            'original_name' => 'team-plan.txt',
            'path' => 'shared-files/team-plan.txt',
            'mime_type' => 'text/plain',
            'size' => 9,
        ]);

        $this->actingAs($admin)
            ->get(route('files.index'))
            ->assertOk()
            ->assertSee('Hapus team-plan.txt');

        $this->delete(route('files.destroy', $sharedFile))
            ->assertRedirect(route('files.index'));

        $this->assertDatabaseMissing('shared_files', ['id' => $sharedFile->id]);
        Storage::disk('local')->assertMissing($sharedFile->path);
    }
}
