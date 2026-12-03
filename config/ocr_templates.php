<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MAIJ assistance form template
    |--------------------------------------------------------------------------
    |
    | Page numbers are 1-based. Anchors are matched against OCR text lines;
    | values are read to the right of the anchor, below it, or as an amount.
    | Table mappings are used with PP-Structure output.
    |
    */
    'maij' => [
        'stop_words' => [
            'kesihatan', 'status', 'merokok', 'sihat', 'sakit', 'cacat',
            'bujang', 'berkahwin', 'janda', 'duda', 'ya', 'tidak',
            'hubungan', 'mula mengidap', 'jenis penyakit', 'nama tanggungan',
            'jumlah pendapatan', 'jumlah perbelanjaan', 'bil', 'rm',
        ],
        'anchors' => [
            ['page' => 1, 'section' => 'pemohon', 'key' => 'nama', 'label' => 'Nama Pemohon', 'display' => 'Nama Pemohon', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'ic', 'label' => 'No. K/P Baru/Polis/Tentera/No. Pasport', 'display' => 'No. Kad Pengenalan', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'alamat', 'label' => 'Alamat Surat Menyurat', 'display' => 'Alamat Surat Menyurat', 'mode' => 'below', 'max_lines' => 2],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'daerah', 'label' => 'Daerah', 'display' => 'Daerah', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'poskod', 'label' => 'Poskod', 'display' => 'Poskod', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'bandar', 'label' => 'Bandar', 'display' => 'Bandar', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'dun', 'label' => 'DUN', 'display' => 'DUN', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'parlimen', 'label' => 'Parlimen', 'display' => 'Parlimen', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'telefon_bimbit', 'label' => 'No. Telefon Bimbit', 'display' => 'No. Telefon Bimbit', 'mode' => 'right'],
            ['page' => 1, 'section' => 'pemohon', 'key' => 'telefon_rumah', 'label' => 'No. Telefon Rumah', 'display' => 'No. Telefon Rumah', 'mode' => 'right'],

            ['page' => 2, 'section' => 'bantuan', 'key' => 'jumlah_sara_hidup', 'label' => 'JUM. Yang Diperlukan', 'display' => 'Jumlah Sara Hidup', 'mode' => 'amount'],
            ['page' => 2, 'section' => 'bantuan', 'key' => 'no_akaun_bimb', 'label' => 'No. Akaun BIMB', 'display' => 'No. Akaun BIMB', 'mode' => 'right'],
            ['page' => 2, 'section' => 'perubatan', 'key' => 'nama_tanggungan', 'label' => 'Nama Tanggungan', 'display' => 'Nama Tanggungan', 'mode' => 'right'],
            ['page' => 2, 'section' => 'perubatan', 'key' => 'no_kp_tanggungan', 'label' => 'No. Kad Pengenalan/No. Sijil Kelahiran', 'display' => 'No. KP / Sijil Kelahiran Tanggungan', 'mode' => 'right'],
            ['page' => 2, 'section' => 'perubatan', 'key' => 'jenis_penyakit', 'label' => 'Jenis Penyakit', 'display' => 'Jenis Penyakit', 'mode' => 'right'],
            ['page' => 2, 'section' => 'perubatan', 'key' => 'kos_rawatan', 'label' => 'Kos Rawatan', 'display' => 'Kos Rawatan', 'mode' => 'amount'],
            ['page' => 2, 'section' => 'perubatan', 'key' => 'harga_alatan', 'label' => 'Harga Alatan', 'display' => 'Harga Alatan', 'mode' => 'amount'],
            ['page' => 2, 'section' => 'berdikari', 'key' => 'harga_peralatan_modal', 'label' => 'Harga Peralatan/Modal', 'display' => 'Harga Peralatan / Modal', 'mode' => 'amount'],
            ['page' => 2, 'section' => 'berdikari', 'key' => 'jenis_perniagaan', 'label' => 'Jenis Perniagaan', 'display' => 'Jenis Perniagaan', 'mode' => 'right'],
            ['page' => 2, 'section' => 'perumahan', 'key' => 'nama_dalam_geran', 'label' => 'Nama dalam Geran', 'display' => 'Nama dalam Geran', 'mode' => 'right'],
            ['page' => 2, 'section' => 'perumahan', 'key' => 'no_geran', 'label' => 'No. Geran', 'display' => 'No. Geran', 'mode' => 'right'],
            ['page' => 2, 'section' => 'hutang', 'key' => 'jumlah_hutang', 'label' => 'Jumlah Hutang', 'display' => 'Jumlah Hutang', 'mode' => 'amount'],
            ['page' => 2, 'section' => 'hutang', 'key' => 'nama_pemberi_hutang', 'label' => 'Nama Pemberi Hutang', 'display' => 'Nama Pemberi Hutang', 'mode' => 'right'],
            ['page' => 2, 'section' => 'hutang', 'key' => 'no_kp_pemberi_hutang', 'label' => 'No. K/P Pemberi Hutang', 'display' => 'No. KP Pemberi Hutang', 'mode' => 'right'],

            ['page' => 3, 'section' => 'tempat_tinggal', 'key' => 'sewa', 'label' => 'Menyewa', 'display' => 'Sewa / Ansuran Rumah', 'mode' => 'amount'],

            ['page' => 4, 'section' => 'pengesahan', 'key' => 'jawatan', 'label' => 'Jawatan', 'display' => 'Jawatan Pengesah', 'mode' => 'right'],
        ],

        'tables' => [
            'section10' => [
                'page' => 3,
                'match' => ['Sumber Pendapatan', 'Perbelanjaan Bulanan'],
                'income' => [
                    'Diri' => ['section' => 'pendapatan', 'key' => 'pendapatan_diri', 'display' => 'Pendapatan Diri'],
                    'Pasangan/Ibu bapa/Penjaga' => ['section' => 'pendapatan', 'key' => 'pendapatan_pasangan', 'display' => 'Pendapatan Pasangan / Ibu Bapa / Penjaga'],
                    'Pencen/PERKESO' => ['section' => 'pendapatan', 'key' => 'pendapatan_pencen', 'display' => 'Pencen / PERKESO'],
                    'Sumbangan Anak-anak' => ['section' => 'pendapatan', 'key' => 'pendapatan_anak', 'display' => 'Sumbangan Anak-anak'],
                    'Bantuan dari agensi lain' => ['section' => 'pendapatan', 'key' => 'pendapatan_bantuan', 'display' => 'Bantuan Agensi Lain'],
                    'Lain-lain pendapatan' => ['section' => 'pendapatan', 'key' => 'pendapatan_lain', 'display' => 'Lain-lain Pendapatan'],
                ],
                'expense' => [
                    'Makan/Minum' => ['section' => 'perbelanjaan', 'key' => 'perbelanjaan_makan', 'display' => 'Makan / Minum'],
                    'Bil Api/Air' => ['section' => 'perbelanjaan', 'key' => 'utiliti', 'display' => 'Bil Api / Air'],
                    'Persekolahan' => ['section' => 'perbelanjaan', 'key' => 'perbelanjaan_persekolahan', 'display' => 'Persekolahan'],
                    'Pengangkutan' => ['section' => 'perbelanjaan', 'key' => 'pengangkutan', 'display' => 'Pengangkutan'],
                    'Perubatan' => ['section' => 'perbelanjaan', 'key' => 'perubatan', 'display' => 'Perubatan'],
                    'Sewa/Ansuran Rumah' => ['section' => 'perbelanjaan', 'key' => 'sewa', 'display' => 'Sewa / Ansuran Rumah'],
                    'Lain-lain' => ['section' => 'perbelanjaan', 'key' => 'perbelanjaan_lain', 'display' => 'Lain-lain Perbelanjaan'],
                ],
            ],
            'section6' => [
                'page' => 3,
                'match' => ['Nama Penuh', 'No. Kad Pengenalan'],
                'json' => ['section' => 'tanggungan', 'key' => 'tanggungan_bekerja', 'display' => 'Tanggungan / Waris Bekerja'],
            ],
            'section8' => [
                'page' => 3,
                'match' => ['Majikan', 'Pekerjaan'],
                'json' => ['section' => 'pekerjaan', 'key' => 'pekerjaan_pasangan', 'display' => 'Pekerjaan Pemohon / Pasangan'],
            ],
        ],
    ],
];
