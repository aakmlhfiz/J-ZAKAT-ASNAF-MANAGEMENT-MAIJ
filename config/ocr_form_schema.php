<?php

$tanggunganFields = [];

foreach (range(1, 8) as $row) {
    foreach ([
        ['key' => 'nama', 'label' => 'Nama Penuh', 'type' => 'text'],
        ['key' => 'ic', 'label' => 'No. Kad Pengenalan', 'type' => 'text'],
        ['key' => 'pekerjaan', 'label' => 'Pekerjaan / Sekolah', 'type' => 'text'],
        ['key' => 'pendapatan', 'label' => 'Pendapatan (RM)', 'type' => 'number'],
        ['key' => 'hubungan', 'label' => 'Hubungan', 'type' => 'text'],
        ['key' => 'tinggal', 'label' => 'Tinggal Bersama', 'type' => 'select', 'options' => ['Tinggal bersama', 'Tidak tinggal bersama']],
    ] as $column) {
        $tanggunganFields[] = [
            'key' => 'tanggungan_'.$row.'_'.$column['key'],
            'label' => $column['label'],
            'column_label' => $column['label'],
            'type' => $column['type'],
            'options' => $column['options'] ?? null,
            'row_group' => 'tanggungan',
            'row' => $row,
            'column' => $column['key'],
        ];
    }
}

return [
    'sections' => [
        'pemohon' => [
            'icon' => 'fa-user',
            'fields' => [
                ['key' => 'ic', 'label' => 'No. Kad Pengenalan', 'type' => 'text'],
                ['key' => 'nama', 'label' => 'Nama Pemohon', 'type' => 'text'],
                ['key' => 'alamat', 'label' => 'Alamat Surat Menyurat', 'type' => 'textarea', 'full' => true],
                ['key' => 'daerah', 'label' => 'Daerah', 'type' => 'text'],
                ['key' => 'poskod', 'label' => 'Poskod', 'type' => 'text'],
                ['key' => 'bandar', 'label' => 'Bandar', 'type' => 'text'],
                ['key' => 'dun', 'label' => 'DUN', 'type' => 'text'],
                ['key' => 'parlimen', 'label' => 'Parlimen', 'type' => 'text'],
                ['key' => 'telefon_bimbit', 'label' => 'No. Telefon Bimbit', 'type' => 'text'],
                ['key' => 'telefon_rumah', 'label' => 'No. Telefon Rumah', 'type' => 'text'],
                ['key' => 'kesihatan', 'label' => 'Kesihatan', 'type' => 'radio', 'options' => ['Sihat', 'Sakit', 'Cacat']],
                ['key' => 'status_perkahwinan', 'label' => 'Status Perkahwinan', 'type' => 'radio', 'options' => ['Bujang', 'Berkahwin', 'Janda / Duda']],
                ['key' => 'merokok', 'label' => 'Merokok', 'type' => 'radio', 'options' => ['Ya', 'Tidak']],
            ],
        ],

        'bantuan' => [
            'icon' => 'fa-hand-holding-heart',
            'fields' => [
                ['key' => 'jenis_bantuan', 'label' => 'Jenis Bantuan Dipohon', 'type' => 'checkboxes', 'options' => ['Bantuan Sara Hidup', 'Bantuan Perubatan', 'Bantuan Berdikari', 'Bina Baru', 'Baik Pulih', 'Menjelaskan Hutang'], 'full' => true],
                ['key' => 'jumlah_sara_hidup', 'label' => 'Jumlah Sara Hidup (RM)', 'type' => 'number'],
                ['key' => 'jumlah_perubatan', 'label' => 'Jumlah Perubatan (RM)', 'type' => 'number'],
                ['key' => 'jumlah_berdikari', 'label' => 'Jumlah Berdikari (RM)', 'type' => 'number'],
                ['key' => 'jumlah_perumahan', 'label' => 'Jumlah Perumahan (RM)', 'type' => 'number'],
                ['key' => 'jumlah_hutang_dimohon', 'label' => 'Jumlah Hutang Dimohon (RM)', 'type' => 'number'],
                ['key' => 'no_akaun_bimb', 'label' => 'No. Akaun BIMB', 'type' => 'text'],
                ['key' => 'bantuan_agensi_lain', 'label' => 'Butiran Bantuan Agensi Lain', 'type' => 'text', 'full' => true],
                ['key' => 'tidak_pernah_bantuan', 'label' => 'Tidak Pernah Menerima Bantuan Agensi Lain', 'type' => 'radio', 'options' => ['Ya', 'Tidak']],
            ],
        ],

        'perubatan' => [
            'icon' => 'fa-stethoscope',
            'fields' => [
                ['key' => 'pemohon_atau_tanggungan', 'label' => 'Pemohon / Tanggungan', 'type' => 'radio', 'options' => ['Pemohon', 'Tanggungan']],
                ['key' => 'jenis_rawatan', 'label' => 'Jenis Rawatan', 'type' => 'radio', 'options' => ['Dialisis', 'Pelbagai']],
                ['key' => 'nama_tanggungan', 'label' => 'Nama Tanggungan', 'type' => 'text'],
                ['key' => 'hubungan_tanggungan', 'label' => 'Hubungan Tanggungan', 'type' => 'text'],
                ['key' => 'no_kp_tanggungan', 'label' => 'No. KP / Sijil Kelahiran Tanggungan', 'type' => 'text'],
                ['key' => 'jenis_penyakit', 'label' => 'Jenis Penyakit', 'type' => 'text'],
                ['key' => 'mula_mengidap', 'label' => 'Mula Mengidap', 'type' => 'text'],
                ['key' => 'tempat_rawatan', 'label' => 'Tempat Rawatan', 'type' => 'text'],
                ['key' => 'kos_rawatan', 'label' => 'Kos Rawatan (RM)', 'type' => 'number'],
                ['key' => 'peralatan_diperlukan', 'label' => 'Peralatan Diperlukan', 'type' => 'text'],
                ['key' => 'harga_alatan', 'label' => 'Harga Alatan (RM)', 'type' => 'number'],
            ],
        ],

        'berdikari' => [
            'icon' => 'fa-store',
            'fields' => [
                ['key' => 'jenis_peralatan', 'label' => 'Jenis Peralatan / Modal', 'type' => 'text', 'full' => true],
                ['key' => 'harga_peralatan_modal', 'label' => 'Harga Peralatan / Modal (RM)', 'type' => 'number'],
                ['key' => 'jenis_perniagaan', 'label' => 'Jenis Perniagaan', 'type' => 'text'],
                ['key' => 'sebab_memerlukan', 'label' => 'Sebab Memerlukan', 'type' => 'textarea', 'full' => true],
                ['key' => 'pengalaman_berniaga', 'label' => 'Pengalaman Berniaga', 'type' => 'radio', 'options' => ['Ada', 'Tiada']],
                ['key' => 'tahun_pengalaman', 'label' => 'Tahun Pengalaman', 'type' => 'number'],
            ],
        ],

        'perumahan' => [
            'icon' => 'fa-house',
            'fields' => [
                ['key' => 'jenis_perumahan', 'label' => 'Jenis Bantuan Perumahan', 'type' => 'radio', 'options' => ['Bina Baru', 'Baik Pulih']],
                ['key' => 'status_tanah', 'label' => 'Status Tanah', 'type' => 'radio', 'options' => ['Sendiri', 'Tumpang']],
                ['key' => 'nama_dalam_geran', 'label' => 'Nama dalam Geran', 'type' => 'text'],
                ['key' => 'no_geran', 'label' => 'No. Geran', 'type' => 'text'],
                ['key' => 'laporan_polis', 'label' => 'Laporan Polis', 'type' => 'radio', 'options' => ['Ada', 'Tiada']],
            ],
        ],

        'hutang' => [
            'icon' => 'fa-file-invoice-dollar',
            'fields' => [
                ['key' => 'sebab_berhutang', 'label' => 'Sebab Berhutang', 'type' => 'text', 'full' => true],
                ['key' => 'jumlah_hutang', 'label' => 'Jumlah Hutang (RM)', 'type' => 'number'],
                ['key' => 'sebab_gagal_bayar', 'label' => 'Sebab Gagal Bayar Hutang', 'type' => 'text', 'full' => true],
                ['key' => 'nama_pemberi_hutang', 'label' => 'Nama Pemberi Hutang', 'type' => 'text'],
                ['key' => 'no_kp_pemberi_hutang', 'label' => 'No. KP Pemberi Hutang', 'type' => 'text'],
            ],
        ],

        'tanggungan' => [
            'icon' => 'fa-people-group',
            'layout' => 'table',
            'table_columns' => [
                ['key' => 'nama', 'label' => 'Nama Penuh'],
                ['key' => 'ic', 'label' => 'No. Kad Pengenalan'],
                ['key' => 'pekerjaan', 'label' => 'Pekerjaan / Sekolah'],
                ['key' => 'pendapatan', 'label' => 'Pendapatan (RM)'],
                ['key' => 'hubungan', 'label' => 'Hubungan'],
                ['key' => 'tinggal', 'label' => 'Tinggal Bersama'],
            ],
            'rows' => 8,
            'fields' => $tanggunganFields,
        ],

        'tempat_tinggal' => [
            'icon' => 'fa-location-dot',
            'fields' => [
                ['key' => 'status_rumah', 'label' => 'Status Tempat Tinggal', 'type' => 'radio', 'options' => ['Sendiri', 'Menumpang', 'Menyewa', 'Lain-lain']],
                ['key' => 'sewa', 'label' => 'Sewa / Ansuran Rumah (RM)', 'type' => 'number'],
                ['key' => 'nyatakan', 'label' => 'Nyatakan', 'type' => 'text'],
                ['key' => 'rumah_unit', 'label' => 'Rumah - Unit', 'type' => 'number'],
                ['key' => 'rumah_nilai', 'label' => 'Rumah - Nilai (RM)', 'type' => 'number'],
                ['key' => 'tanah_ekar', 'label' => 'Tanah - Ekar', 'type' => 'number'],
                ['key' => 'tanah_nilai', 'label' => 'Tanah - Nilai (RM)', 'type' => 'number'],
                ['key' => 'kereta_unit', 'label' => 'Kereta - Unit', 'type' => 'number'],
                ['key' => 'kereta_nilai', 'label' => 'Kereta - Nilai (RM)', 'type' => 'number'],
                ['key' => 'motorsikal_unit', 'label' => 'Motorsikal - Unit', 'type' => 'number'],
                ['key' => 'motorsikal_nilai', 'label' => 'Motorsikal - Nilai (RM)', 'type' => 'number'],
            ],
        ],

        'pekerjaan' => [
            'icon' => 'fa-briefcase',
            'fields' => [
                ['key' => 'pemohon_nama', 'label' => 'Nama Pemohon', 'type' => 'text'],
                ['key' => 'pemohon_no_kp', 'label' => 'No. KP Pemohon', 'type' => 'text'],
                ['key' => 'pemohon_majikan', 'label' => 'Majikan Pemohon', 'type' => 'text'],
                ['key' => 'pemohon_pekerjaan', 'label' => 'Pekerjaan Pemohon', 'type' => 'text'],
                ['key' => 'pemohon_pendapatan', 'label' => 'Pendapatan Pemohon (RM)', 'type' => 'number'],
                ['key' => 'pasangan_nama', 'label' => 'Nama Pasangan', 'type' => 'text'],
                ['key' => 'pasangan_no_kp', 'label' => 'No. KP Pasangan', 'type' => 'text'],
                ['key' => 'pasangan_majikan', 'label' => 'Majikan Pasangan', 'type' => 'text'],
                ['key' => 'pasangan_pekerjaan', 'label' => 'Pekerjaan Pasangan', 'type' => 'text'],
                ['key' => 'pasangan_pendapatan', 'label' => 'Pendapatan Pasangan (RM)', 'type' => 'number'],
            ],
        ],

        'pendapatan' => [
            'icon' => 'fa-arrow-trend-up',
            'fields' => [
                ['key' => 'pendapatan_diri', 'label' => 'Diri', 'type' => 'number'],
                ['key' => 'pendapatan_pasangan', 'label' => 'Pasangan / Ibu Bapa / Penjaga', 'type' => 'number'],
                ['key' => 'pendapatan_pencen', 'label' => 'Pencen / PERKESO', 'type' => 'number'],
                ['key' => 'pendapatan_anak', 'label' => 'Sumbangan Anak-anak', 'type' => 'number'],
                ['key' => 'pendapatan_bantuan', 'label' => 'Bantuan Agensi Lain', 'type' => 'number'],
                ['key' => 'pendapatan_lain', 'label' => 'Lain-lain Pendapatan', 'type' => 'number'],
                ['key' => 'jumlah_pendapatan', 'label' => 'Jumlah Pendapatan (RM)', 'type' => 'number'],
            ],
        ],

        'perbelanjaan' => [
            'icon' => 'fa-arrow-trend-down',
            'fields' => [
                ['key' => 'perbelanjaan_makan', 'label' => 'Makan / Minum', 'type' => 'number'],
                ['key' => 'utiliti', 'label' => 'Bil Api / Air', 'type' => 'number'],
                ['key' => 'perbelanjaan_persekolahan', 'label' => 'Persekolahan', 'type' => 'number'],
                ['key' => 'pengangkutan', 'label' => 'Pengangkutan', 'type' => 'number'],
                ['key' => 'perubatan', 'label' => 'Perubatan', 'type' => 'number'],
                ['key' => 'sewa', 'label' => 'Sewa / Ansuran Rumah', 'type' => 'number'],
                ['key' => 'perbelanjaan_lain', 'label' => 'Lain-lain Perbelanjaan', 'type' => 'number'],
                ['key' => 'jumlah_perbelanjaan', 'label' => 'Jumlah Perbelanjaan (RM)', 'type' => 'number'],
            ],
        ],

        'pengakuan' => [
            'icon' => 'fa-signature',
            'fields' => [
                ['key' => 'nama_pengaku', 'label' => 'Nama Pengaku', 'type' => 'text'],
                ['key' => 'tarikh_pengakuan', 'label' => 'Tarikh Pengakuan', 'type' => 'date'],
                ['key' => 'tandatangan_pemohon', 'label' => 'Tandatangan Pemohon', 'type' => 'radio', 'options' => ['Ada', 'Tiada']],
            ],
        ],

        'pengesahan' => [
            'icon' => 'fa-user-check',
            'fields' => [
                ['key' => 'nama_pengesah', 'label' => 'Nama Pengesah', 'type' => 'text'],
                ['key' => 'jawatan', 'label' => 'Jawatan', 'type' => 'text'],
                ['key' => 'ulasan', 'label' => 'Ulasan', 'type' => 'textarea', 'full' => true],
                ['key' => 'tarikh', 'label' => 'Tarikh Pengesahan', 'type' => 'date'],
                ['key' => 'tandatangan_cop', 'label' => 'Tandatangan / Cop', 'type' => 'radio', 'options' => ['Ada', 'Tiada']],
            ],
        ],
    ],
];
