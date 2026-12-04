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

    public function test_admin_can_upload_a_document(): void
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

        $this->assertSame('pending', $document->status);
        $this->assertSame($admin->id, $document->admin_id);
        $this->assertSame('borang.pdf', $document->original_filename);
        Queue::assertPushed(ProcessOcrDocument::class);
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

        $this->actingAs($admin, 'web')
            ->post(route('admin.ocr.apply', $document), [
                'profil_ic' => $profile->ic,
            ])
            ->assertRedirect();

        $profile->refresh();
        $document->refresh();

        $this->assertSame('Ali Baharu', $profile->nama);
        $this->assertEquals(1500, (float) $profile->pendapatan);
        $this->assertSame('Haji Razak bin Salleh', $profile->borang_data['nama_pengesah'] ?? null);
        $this->assertSame('profil_asnaf', $document->applied_to_type);
        $this->assertSame($profile->id, $document->applied_to_id);
    }

    public function test_guest_cannot_access_ocr_pages(): void
    {
        $this->get(route('admin.ocr.index'))->assertRedirect(route('login'));
    }
}
