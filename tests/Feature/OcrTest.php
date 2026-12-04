<?php

namespace Tests\Feature;

use App\Jobs\ProcessOcrDocument;
use App\Models\Admin;
use App\Models\OcrDocument;
use App\Models\OcrFieldValue;
use App\Models\ProfilAsnaf;
use App\Services\Ocr\PaddleOcrClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OcrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'ocr.enabled' => true,
            'ocr.url' => 'http://ocr.test',
            'ocr.token' => 'secret',
        ]);
    }

    public function test_admin_can_view_ocr_index_and_document(): void
    {
        $admin = Admin::factory()->create();
        $document = OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'test.pdf',
            'stored_path' => 'ocr/test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ocr.index'))
            ->assertOk()
            ->assertSee('test.pdf')
            ->assertSee('OCR Dokumen')
            ->assertDontSee('admin.ocr.title');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ocr.show', $document))
            ->assertOk()
            ->assertSee('test.pdf')
            ->assertSee('Butiran Dokumen OCR')
            ->assertDontSee('admin.ocr.show.title');
    }

    public function test_show_page_renders_the_full_manual_form_schema(): void
    {
        $admin = Admin::factory()->create();
        $document = OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'test.pdf',
            'stored_path' => 'ocr/test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);

        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'pemohon',
            'field_key' => 'nama',
            'label' => 'Nama',
            'value_text' => 'Ali Bin Abu',
            'confidence' => 0.9,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ocr.show', $document))
            ->assertOk()
            ->assertSee('Semak Semua Medan Borang')
            ->assertSee('Kesihatan')
            ->assertSee('Jenis Bantuan Dipohon')
            ->assertSee('Tidak dinyatakan')
            ->assertSee('Nama Pengesah')
            ->assertSee('Autosave aktif')
            ->assertSee('Seterusnya belum diisi')
            ->assertSee('Keyakinan rendah')
            ->assertDontSee('admin.ocr.show.all_fields');
    }

    public function test_autosave_returns_json_response(): void
    {
        $admin = Admin::factory()->create();
        $document = OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'test.pdf',
            'stored_path' => 'ocr/test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);

        $this->actingAs($admin, 'web')
            ->putJson(route('admin.ocr.fields.update', $document), [
                'fields' => [
                    'pemohon' => ['kesihatan' => 'Sihat'],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'count' => 1,
            ]);

        $this->assertDatabaseHas('ocr_field_values', [
            'ocr_document_id' => $document->id,
            'section' => 'pemohon',
            'field_key' => 'kesihatan',
            'verified_value' => 'Sihat',
        ]);
    }

    public function test_admin_can_save_manual_fields_including_checkboxes(): void
    {
        $admin = Admin::factory()->create();
        $document = OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'test.pdf',
            'stored_path' => 'ocr/test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('admin.ocr.fields.update', $document), [
                'fields' => [
                    'pemohon' => [
                        'nama' => 'Ali Bin Abu',
                        'kesihatan' => 'Sihat',
                    ],
                    'bantuan' => [
                        'jenis_bantuan' => ['Bantuan Sara Hidup', 'Bantuan Perubatan'],
                    ],
                    'tanggungan' => [
                        'tanggungan_1_nama' => 'Anak Pertama',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ocr_field_values', [
            'ocr_document_id' => $document->id,
            'section' => 'pemohon',
            'field_key' => 'kesihatan',
            'verified_value' => 'Sihat',
            'is_verified' => 1,
        ]);
        $this->assertDatabaseHas('ocr_field_values', [
            'ocr_document_id' => $document->id,
            'section' => 'tanggungan',
            'field_key' => 'tanggungan_1_nama',
            'verified_value' => 'Anak Pertama',
        ]);

        $benefits = OcrFieldValue::where('ocr_document_id', $document->id)
            ->where('section', 'bantuan')
            ->where('field_key', 'jenis_bantuan')
            ->firstOrFail();

        $this->assertSame(
            ['Bantuan Sara Hidup', 'Bantuan Perubatan'],
            json_decode((string) $benefits->verified_value, true),
        );
    }

    public function test_admin_can_upload_a_document(): void
    {
        Storage::fake('local');
        Queue::fake();

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->post(route('admin.ocr.store'), [
                'file' => UploadedFile::fake()->create('borang.pdf', 100, 'application/pdf'),
                'engine' => 'tesseract',
            ])
            ->assertRedirect();

        $document = OcrDocument::firstOrFail();

        $this->assertSame('pending', $document->status);
        $this->assertSame($admin->id, $document->admin_id);
        $this->assertSame('borang.pdf', $document->original_filename);
        $this->assertSame('tesseract', $document->engine);
        $this->assertNotNull($document->file_hash);
        Queue::assertPushed(ProcessOcrDocument::class);
    }

    public function test_duplicate_upload_redirects_to_the_existing_document(): void
    {
        Storage::fake('local');
        Queue::fake();

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->post(route('admin.ocr.store'), [
                'file' => UploadedFile::fake()->create('borang.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $document = OcrDocument::firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('admin.ocr.store'), [
                'file' => UploadedFile::fake()->create('borang.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.ocr.show', $document));

        $this->assertSame(1, OcrDocument::count());
    }

    public function test_job_processes_document_and_saves_fields(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ocr/test.pdf', 'dummy');

        Http::fake([
            '*/ocr' => Http::response([
                'text' => "Nama Pemohon : Ali Bin Abu\nNo. K/P Baru/Polis/Tentera/No. Pasport : 900101011234\nKos Rawatan : RM 500",
                'lines' => [
                    ['text' => 'Nama Pemohon : Ali Bin Abu', 'confidence' => 0.95, 'box' => []],
                ],
                'pages' => 1,
                'confidence' => 0.95,
            ]),
        ]);

        $document = OcrDocument::create([
            'original_filename' => 'test.pdf',
            'stored_path' => 'ocr/test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'pending',
        ]);

        (new ProcessOcrDocument($document->id))->handle(app(PaddleOcrClient::class));

        $document->refresh();

        $this->assertSame('completed', $document->status);
        $this->assertSame(1, $document->page_count);
        $this->assertEquals(0.95, (float) $document->confidence);
        $this->assertDatabaseHas('ocr_field_values', [
            'ocr_document_id' => $document->id,
            'field_key' => 'nama',
            'value_text' => 'Ali Bin Abu',
        ]);
        $this->assertDatabaseHas('ocr_field_values', [
            'ocr_document_id' => $document->id,
            'field_key' => 'kos_rawatan',
        ]);
    }

    public function test_admin_can_apply_ocr_fields_to_a_profile(): void
    {
        $admin = Admin::factory()->create();
        $profile = ProfilAsnaf::create([
            'nama' => 'Ali Lama',
            'ic' => '900101011234',
            'pendapatan' => 0,
        ]);

        $document = OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'test.pdf',
            'stored_path' => 'ocr/test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);

        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'pemohon',
            'field_key' => 'nama',
            'label' => 'Nama',
            'value_text' => 'Ali Baharu',
            'confidence' => 0.9,
        ]);
        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'pendapatan',
            'field_key' => 'jumlah_pendapatan',
            'label' => 'Jumlah Pendapatan',
            'value_numeric' => 1500,
            'confidence' => 0.9,
        ]);
        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'pengesahan',
            'field_key' => 'nama_pengesah',
            'label' => 'Nama Pengesah',
            'value_text' => 'Haji Razak bin Salleh',
            'confidence' => 0.9,
        ]);
        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'pemohon',
            'field_key' => 'kesihatan',
            'label' => 'Kesihatan',
            'value_text' => 'Sihat',
            'confidence' => 0.9,
        ]);
        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'pemohon',
            'field_key' => 'merokok',
            'label' => 'Merokok',
            'value_text' => 'Tidak',
            'confidence' => 0.9,
        ]);
        OcrFieldValue::create([
            'ocr_document_id' => $document->id,
            'section' => 'bantuan',
            'field_key' => 'jenis_bantuan',
            'label' => 'Jenis Bantuan',
            'value_text' => json_encode(['Bantuan Sara Hidup']),
            'confidence' => 0.9,
        ]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ocr.apply', $document), [
                'profil_ic' => $profile->ic,
            ])
            ->assertRedirect();

        $profile->refresh();
        $document->refresh();

        $this->assertSame('Ali Baharu', $profile->nama);
        $this->assertEquals(1500, (float) $profile->pendapatan);
        $this->assertSame('Sihat', $profile->kesihatan);
        $this->assertFalse($profile->merokok);
        $this->assertSame('Haji Razak bin Salleh', $profile->borang_data['nama_pengesah'] ?? null);
        $this->assertSame('Sihat', $profile->borang_data['pemohon.kesihatan'] ?? null);
        $this->assertSame('profil_asnaf', $document->applied_to_type);
        $this->assertSame($profile->id, $document->applied_to_id);
    }

    public function test_admin_can_view_ocr_analytics(): void
    {
        $admin = Admin::factory()->create();
        $first = OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'one.pdf',
            'stored_path' => 'ocr/one.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);
        OcrDocument::create([
            'admin_id' => $admin->id,
            'original_filename' => 'two.pdf',
            'stored_path' => 'ocr/two.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
            'status' => 'completed',
        ]);

        OcrFieldValue::create([
            'ocr_document_id' => $first->id,
            'section' => 'pemohon',
            'field_key' => 'ic',
            'label' => 'No. Kad Pengenalan',
            'value_text' => '900101011234',
            'confidence' => 0.9,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ocr.analytics'))
            ->assertOk()
            ->assertSee('Analitik OCR')
            ->assertSee('Medan paling bermasalah')
            ->assertSee('Tidak dikesan');
    }

    public function test_guest_cannot_access_ocr_pages(): void
    {
        $this->get(route('admin.ocr.index'))->assertRedirect(route('login'));
    }
}
