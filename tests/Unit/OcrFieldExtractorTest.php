<?php

namespace Tests\Unit;

use App\Services\Ocr\OcrFieldExtractor;
use Tests\TestCase;

class OcrFieldExtractorTest extends TestCase
{
    public function test_it_extracts_labelled_fields_from_maij_form_text(): void
    {
        $text = <<<'TXT'
No. K/P Baru/Polis/Tentera/No. Pasport : 900101-01-1234
Nama Pemohon : Ali Bin Abu
Alamat Surat Menyurat : No 1, Jalan Test
Daerah : Johor Bahru
Poskod : 80000
Bandar : Johor Bahru
DUN : Larkin
Parlimen : Johor Bahru
No. Telefon Bimbit : 012-3456789
No. Telefon Rumah : 07-1234567
Kos Rawatan : RM 1,200.00
Jumlah Pendapatan (RM) 3,000.00
Jumlah Perbelanjaan (RM) 2,500.00
TXT;

        $fields = collect(OcrFieldExtractor::extract([
            'text' => $text,
            'confidence' => 0.91,
        ]))->keyBy('field_key');

        $this->assertSame('Ali Bin Abu', $fields['nama']['value_text']);
        $this->assertSame('900101-01-1234', $fields['ic']['value_text']);
        $this->assertSame('Johor Bahru', $fields['daerah']['value_text']);
        $this->assertSame('80000', $fields['poskod']['value_text']);
        $this->assertSame('012-3456789', $fields['telefon_bimbit']['value_text']);
        $this->assertEquals(1200.0, $fields['kos_rawatan']['value_numeric']);
        $this->assertEquals(3000.0, $fields['jumlah_pendapatan']['value_numeric']);
        $this->assertEquals(2500.0, $fields['jumlah_perbelanjaan']['value_numeric']);
        $this->assertEquals(0.91, $fields['nama']['confidence']);
    }

    public function test_it_does_not_guess_checkbox_fields(): void
    {
        $fields = collect(OcrFieldExtractor::extract([
            'text' => "Kesihatan : Sihat Sakit Cacat\nStatus : Bujang Berkahwin Janda / Duda",
            'confidence' => 0.9,
        ]))->keyBy('field_key');

        $this->assertFalse($fields->has('kesihatan'));
        $this->assertFalse($fields->has('status_perkahwinan'));
    }
}
