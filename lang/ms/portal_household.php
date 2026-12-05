<?php

return [
    'household' => [
        'title' => 'Isi Rumah Saya',
        'subtitle' => 'Senarai ahli isi rumah yang berkaitan dengan No. Kad Pengenalan anda.',

        'empty' => [
            'title' => 'Tiada rekod isi rumah',
            'description' => 'Maklumat isi rumah akan muncul selepas permohonan anda diproses.',
            'action' => 'Mohon Bantuan',
        ],

        'summary' => [
            'members' => 'Jumlah Ahli',
            'dependants' => 'Jumlah Tanggungan',
            'income' => 'Pendapatan Isi Rumah',
            'commitments' => 'Komitmen Bulanan',
        ],

        'head' => [
            'title' => 'Ketua Keluarga',
            'description' => 'Ketua isi rumah',
        ],

        'labels' => [
            'name' => 'Nama',
            'ic' => 'No. IC',
            'income' => 'Pendapatan',
            'age' => 'Umur',
            'occupation' => 'Pekerjaan',
            'health' => 'Kesihatan',
            'active_assistance' => 'Bantuan aktif',
            'years' => ':age tahun',
        ],

        'members' => [
            'title' => 'Ahli Isi Rumah',
            'description' => ':count ahli keseluruhan',
            'dependant' => 'Tanggungan',
            'student' => 'Pelajar',
            'empty_title' => 'Tiada ahli direkodkan',
            'empty_description' => 'Ahli isi rumah akan muncul di sini.',
        ],
    ],

    'finance' => [
        'title' => 'Kewangan Saya',
        'subtitle' => 'Ringkasan kewangan isi rumah anda.',

        'empty' => [
            'title' => 'Tiada maklumat kewangan',
            'description' => 'Maklumat kewangan isi rumah akan muncul selepas permohonan anda diproses.',
        ],

        'summary' => [
            'income' => 'Jumlah Pendapatan Isi Rumah',
            'commitments' => 'Jumlah Komitmen',
            'dependants' => 'Bilangan Tanggungan',
        ],

        'income' => [
            'title' => 'Pendapatan',
            'description' => 'Sumber pendapatan isi rumah',
            'applicant' => 'Pendapatan Pemohon',
            'spouse' => 'Pendapatan Pasangan',
            'other' => 'Pendapatan Ahli Lain',
            'total' => 'Jumlah Pendapatan',
        ],

        'commitments' => [
            'title' => 'Komitmen Bulanan',
            'description' => 'Perbelanjaan tetap isi rumah',
            'recorded' => 'Jumlah komitmen bulanan direkodkan',
        ],

        'balance' => [
            'label' => 'Baki Pendapatan Selepas Komitmen',
            'surplus' => 'Lebihan',
            'deficit' => 'Defisit',
        ],
    ],

    'assistance' => [
        'title' => 'Bantuan Saya',
        'subtitle' => 'Semua bantuan yang diterima oleh ahli isi rumah anda.',

        'empty' => [
            'title' => 'Tiada rekod bantuan',
            'description' => 'Bantuan yang diterima oleh isi rumah anda akan dipaparkan di sini selepas kelulusan MAIJ.',
            'recorded_title' => 'Tiada bantuan direkodkan',
            'recorded_description' => 'Bantuan yang diluluskan akan dipaparkan di sini.',
            'household_description' => 'Bantuan yang diluluskan untuk isi rumah anda akan dipaparkan di sini.',
        ],

        'totals' => [
            'monthly' => 'Bantuan Bulanan',
            'one_off' => 'Bantuan One-Off',
            'total' => 'Jumlah Keseluruhan',
        ],

        'per_month' => '/ bulan',
        'reference' => 'No. Rujukan: :reference',
    ],

    'hadkifayah' => [
        'title' => 'Kalkulator Had Kifayah',
        'subtitle' => 'Kira anggaran had kifayah berdasarkan maklumat isi rumah anda.',

        'household_info' => 'Maklumat Isi Rumah',

        'fields' => [
            'applicant_income' => 'Pendapatan Pemohon (RM)',
            'spouse_income' => 'Pendapatan Pasangan (RM)',
            'dependants' => 'Bilangan Tanggungan Isi Rumah',
            'other_income' => 'Pendapatan Lain (RM)',
            'n_isteri_suami' => 'Isteri / Suami',
            'n_ibu_bapa' => 'Ibu Bapa',
            'n_dewasa_tidak_bekerja' => 'Dewasa Tidak Bekerja',
            'n_dewasa_bekerja_tanggung' => 'Dewasa Bekerja Ditanggung',
            'n_ipt' => 'Dewasa Bersekolah',
            'n_remaja' => 'Remaja Bersekolah (13–17)',
            'n_kanak_rendah' => 'Kanak-Kanak Bersekolah (5–12)',
            'n_kanak_tadika' => 'Kanak-Kanak Tadika',
            'n_kanak_tidak_bersekolah' => 'Kanak-Kanak Tidak Bersekolah (<15)',
            'n_kanak_bawah_5' => 'Kanak-Kanak Bawah 5',
            'location' => 'Lokasi',
            'house_status' => 'Status Rumah',
            'medical_cost' => 'Kos Sebut Harga Perubatan (RM)',
            'rates_missing' => 'Kadar MAIJ belum ditetapkan. Sila hubungi pentadbir.',
        ],

        'calculate' => 'Kira Had Kifayah',
        'reset' => 'Set Semula',

        'asnaf' => [
            'fakir' => 'Fakir',
            'miskin' => 'Miskin',
            'tidak_layak' => 'Tidak Layak',
            'dalam_semakan' => 'Dalam Semakan',
        ],

        'explainer' => [
            'title' => 'Fahami Had Kifayah',
            'subtitle' => 'Ringkasan mudah cara kelayakan anda dikira.',
            'step_income_title' => '1. Jumlah pendapatan',
            'step_income_desc' => 'Campur pendapatan pemohon, pasangan dan pendapatan lain.',
            'step_needs_title' => '2. Keperluan asas',
            'step_needs_desc' => 'Kadar rasmi mengikut lokasi dan bilangan tanggungan.',
            'step_compare_title' => '3. Bandingkan',
            'step_compare_desc' => 'Pendapatan ditolak Had Kifayah untuk melihat baki.',
            'formula_income' => 'Pendapatan',
            'formula_needs' => 'Had Kifayah',
            'formula_balance' => 'Baki',
            'fakir_title' => 'Fakir',
            'fakir_desc' => 'Pendapatan kurang daripada 50% Had Kifayah.',
            'miskin_title' => 'Miskin',
            'miskin_desc' => 'Pendapatan 50% hingga kurang daripada 100% Had Kifayah.',
            'not_eligible_title' => 'Tidak Layak',
            'not_eligible_desc' => 'Pendapatan 100% atau lebih daripada Had Kifayah.',
            'review_note' => 'Jika kadar atau maklumat belum lengkap, keputusan dipaparkan sebagai Dalam Semakan.',
            'example_title' => 'Contoh pengiraan',
            'example_body' => 'Had Kifayah RM1,706.25 dan pendapatan RM1,200.00. Baki -RM506.25 (nisbah 70.3%), maka klasifikasi ialah Miskin.',
            'rates_title' => 'Lihat jadual kadar rasmi (Ogos 2025)',
            'household' => 'Isi Rumah',
            'bandar' => 'Bandar',
            'luar_bandar' => 'Luar Bandar',
            'household_head' => 'Ketua Keluarga',
            'household_spouse' => 'Suami + Isteri',
            'household_teen' => '+ Anak Sekolah Menengah',
            'household_primary' => '+ Anak Sekolah Rendah',
            'household_under5' => '+ Anak 6 Tahun ke Bawah',
            'rates_note' => 'Sumber: MAINJ. Bandaraya menggunakan kadar Bandar. Percuma dan berbayar menggunakan kadar yang sama.',
            'sara_title' => 'Bantuan Sara Hidup',
            'sara_desc' => 'RM200 hingga RM800 sebulan, tempoh biasa 2 tahun. Jumlah sebenar tertakluk semakan pegawai.',
            'medical_title' => 'Bantuan Perubatan',
            'medical_desc' => 'Maksimum RM1,000 sebulan, tertakluk pertimbangan Jawatankuasa Penilai.',
            'disclaimer' => 'Keputusan kalkulator adalah anggaran. Kelulusan sebenar tertakluk semakan pegawai dan dokumen sokongan.',
        ],

        'result' => [
            'title' => 'Keputusan',
            'status_label' => 'Status Kelayakan',
            'confidence' => 'Keyakinan: :value%',
            'income_total' => 'Jumlah Pendapatan',
            'had_kifayah' => 'Had Kifayah',
            'balance' => 'Baki',
            'classification' => 'Klasifikasi Asnaf',
            'income_ratio' => 'Nisbah Pendapatan',
            'ratio_value' => ':value%',
            'balance_note' => 'Baki negatif bermaksud pendapatan kurang daripada keperluan asas.',
            'medical_cost' => 'Kos Sebut Harga',
            'medical_value' => 'Jumlah Nilai',
            'medical_aid' => 'Bantuan Perubatan Bulanan',
            'reasoning' => 'Justifikasi',
            'empty_hint' => 'Isi maklumat di sebelah dan klik',
        ],
    ],
];
