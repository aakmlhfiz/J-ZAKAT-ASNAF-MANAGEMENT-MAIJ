<?php

namespace App\Services\Ocr;

class OcrFieldExtractor
{
    /**
     * Extract fields that are clearly labelled on the MAIJ assistance form.
     * Checkbox selections (health, marital status, assistance type) are left
     * for manual review because OCR cannot reliably tell which box is ticked.
     *
     * @return array<int, array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}>
     */
    public static function extract(array $result): array
    {
        $text = (string) ($result['text'] ?? '');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $confidence = (float) ($result['confidence'] ?? 0.5);

        $fields = [];
        $templateFields = OcrTemplateMapper::extract($result);
        $add = function (string $section, string $key, string $label, ?string $value, bool $numeric = false) use (&$fields, $confidence) {
            if ($value === null) {
                return;
            }

            $value = trim($value, " \t\n\r\0\x0B.:;-");

            if ($value === '' || $value === '-') {
                return;
            }

            $fields[] = [
                'section' => $section,
                'field_key' => $key,
                'label' => $label,
                'value_text' => $numeric ? null : $value,
                'value_numeric' => $numeric ? self::number($value) : null,
                'confidence' => $confidence,
            ];
        };

        $match = fn (string $pattern): ?string => preg_match($pattern, $text, $m) ? trim($m[1]) : null;

        $add('pemohon', 'nama', 'Nama Pemohon', $match('/Nama\s+Pemohon\s*[:\-]\s*([^\n]+)/iu'));
        $add('pemohon', 'ic', 'No. Kad Pengenalan', $match('/No\.?\s*K\s*\/?\s*P[^\n:]*[:\-]\s*([0-9Xx\-\s]{6,})/u'));
        $add('pemohon', 'alamat', 'Alamat Surat Menyurat', $match('/Alamat\s+Surat\s+Menyurat\s*[:\-]\s*(.+?)(?=\n\s*(?:Daerah|Poskod|Bandar|DUN|Parlimen|No\.?\s*Telefon|Kesihatan|Status|Merokok)\b)/isu')
            ?? $match('/Alamat\s+Surat\s+Menyurat\s*[:\-]\s*([^\n]+)/iu'));
        $add('pemohon', 'daerah', 'Daerah', $match('/Daerah\s*[:\-]\s*([^\n]+)/iu'));
        $add('pemohon', 'poskod', 'Poskod', $match('/Poskod\s*[:\-]\s*([0-9]{5})/u'));
        $add('pemohon', 'bandar', 'Bandar', $match('/Bandar\s*[:\-]\s*([^\n]+)/iu'));
        $add('pemohon', 'dun', 'DUN', $match('/DUN\s*[:\-]\s*([^\n]+)/iu'));
        $add('pemohon', 'parlimen', 'Parlimen', $match('/Parlimen\s*[:\-]\s*([^\n]+)/iu'));
        $add('pemohon', 'telefon_bimbit', 'No. Telefon Bimbit', $match('/No\.?\s*Telefon\s+Bimbit\s*[:\-]\s*([0-9\-\s]{8,})/iu'));
        $add('pemohon', 'telefon_rumah', 'No. Telefon Rumah', $match('/No\.?\s*Telefon\s+Rumah\s*[:\-]\s*([0-9\-\s]{8,})/iu'));

        $add('perubatan', 'nama_tanggungan', 'Nama Tanggungan', $match('/Nama\s+Tanggungan\s*[:\-]\s*([^\n]+)/iu'));
        $add('perubatan', 'no_kp_tanggungan', 'No. KP / Sijil Kelahiran Tanggungan', $match('/No\.?\s+Kad\s+Pengenalan\/No\.?\s+Sijil\s+Kelahiran\s*[:\-]\s*([^\n]+)/iu'));
        $add('perubatan', 'jenis_penyakit', 'Jenis Penyakit', $match('/Jenis\s+Penyakit\s*[:\-]\s*([^\n]+)/iu'));
        $add('perubatan', 'kos_rawatan', 'Kos Rawatan', $match('/Kos\s+Rawatan\s*[:\-]?\s*(?:RM\s*)?([0-9,.]+)/iu'), true);
        $add('perubatan', 'harga_alatan', 'Harga Alatan', $match('/Harga\s+Alatan\s*[:\-]?\s*(?:RM\s*)?([0-9,.]+)/iu'), true);

        $add('hutang', 'jumlah_hutang', 'Jumlah Hutang', $match('/Jumlah\s+Hutang\s*[:\-]?\s*(?:RM\s*)?([0-9,.]+)/iu'), true);
        $add('hutang', 'nama_pemberi_hutang', 'Nama Pemberi Hutang', $match('/Nama\s+Pemberi\s+Hutang\s*[:\-]\s*([^\n]+)/iu'));
        $add('hutang', 'no_kp_pemberi_hutang', 'No. KP Pemberi Hutang', $match('/No\.?\s*K\s*\/?\s*P\s+Pemberi\s+Hutang\s*[:\-]\s*([^\n]+)/iu'));

        $add('tempat_tinggal', 'sewa', 'Sewa / Ansuran Rumah', $match('/Menyewa\s*RM\s*[:\-]?\s*([0-9,.]+)/iu')
            ?? $match('/Sewa\/Ansuran\s+Rumah\s+([0-9,.]+)/iu'), true);

        $add('pendapatan', 'jumlah_pendapatan', 'Jumlah Pendapatan', $match('/Jumlah\s+Pendapatan\s*(?:\(RM\))?\s*[:\-]?\s*RM\s*([0-9,.]+)/iu'), true);
        $add('perbelanjaan', 'jumlah_perbelanjaan', 'Jumlah Perbelanjaan', $match('/Jumlah\s+Perbelanjaan\s*(?:\(RM\))?\s*[:\-]?\s*RM\s*([0-9,.]+)/iu'), true);
        $add('perbelanjaan', 'utiliti', 'Bil Api / Air', $match('/Bil\s+Api\/Air\s*[:\-]?\s*RM\s*([0-9,.]+)/iu'), true);
        $add('perbelanjaan', 'pengangkutan', 'Pengangkutan', $match('/Pengangkutan\s*[:\-]?\s*RM\s*([0-9,.]+)/iu'), true);
        $add('perbelanjaan', 'perubatan', 'Perubatan', $match('/Perubatan\s*[:\-]?\s*RM\s*([0-9,.]+)/iu'), true);

        $merged = [];
        foreach (array_merge($fields, $templateFields) as $field) {
            $merged[$field['section'].'|'.$field['field_key']] = $field;
        }

        $anchorLabels = collect(config('ocr_templates.maij.anchors', []))->pluck('label')->all();

        return array_values(array_filter($merged, function (array $field) use ($anchorLabels) {
            if ($field['value_text'] === null) {
                return true;
            }

            $value = trim((string) $field['value_text']);

            return mb_strlen($value) >= 2
                && ! OcrTemplateMapper::isLabelLike($value, $anchorLabels);
        }));
    }

    private static function number(string $value): float
    {
        $clean = preg_replace('/[^0-9.\-]/', '', $value) ?? '0';

        return (float) $clean;
    }
}
