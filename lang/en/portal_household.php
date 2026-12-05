<?php

return [
    'household' => [
        'title' => 'My Household',
        'subtitle' => 'Household members linked to your identity card number.',

        'empty' => [
            'title' => 'No household record',
            'description' => 'Household information will appear once your application is processed.',
            'action' => 'Apply for Assistance',
        ],

        'summary' => [
            'members' => 'Total Members',
            'dependants' => 'Total Dependants',
            'income' => 'Household Income',
            'commitments' => 'Monthly Commitments',
        ],

        'head' => [
            'title' => 'Head of Family',
            'description' => 'Household head',
        ],

        'labels' => [
            'name' => 'Name',
            'ic' => 'IC No.',
            'income' => 'Income',
            'age' => 'Age',
            'occupation' => 'Occupation',
            'health' => 'Health',
            'active_assistance' => 'Active assistance',
            'years' => ':age years old',
        ],

        'members' => [
            'title' => 'Household Members',
            'description' => ':count members in total',
            'dependant' => 'Dependant',
            'student' => 'Student',
            'empty_title' => 'No members recorded',
            'empty_description' => 'Household members will appear here.',
        ],
    ],

    'finance' => [
        'title' => 'My Finances',
        'subtitle' => 'A financial summary of your household.',

        'empty' => [
            'title' => 'No financial information',
            'description' => 'Household financial information will appear once your application is processed.',
        ],

        'summary' => [
            'income' => 'Total Household Income',
            'commitments' => 'Total Commitments',
            'dependants' => 'Number of Dependants',
        ],

        'income' => [
            'title' => 'Income',
            'description' => 'Household income sources',
            'applicant' => 'Applicant Income',
            'spouse' => 'Spouse Income',
            'other' => 'Other Members Income',
            'total' => 'Total Income',
        ],

        'commitments' => [
            'title' => 'Monthly Commitments',
            'description' => 'Fixed household expenses',
            'recorded' => 'Total monthly commitments recorded',
        ],

        'balance' => [
            'label' => 'Remaining Income After Commitments',
            'surplus' => 'Surplus',
            'deficit' => 'Deficit',
        ],
    ],

    'assistance' => [
        'title' => 'My Assistance',
        'subtitle' => 'All assistance received by your household members.',

        'empty' => [
            'title' => 'No assistance record',
            'description' => 'Assistance received by your household will be displayed here after MAIJ approval.',
            'recorded_title' => 'No assistance recorded',
            'recorded_description' => 'Approved assistance will be displayed here.',
            'household_description' => 'Approved assistance for your household will be displayed here.',
        ],

        'totals' => [
            'monthly' => 'Monthly Assistance',
            'one_off' => 'One-Off Assistance',
            'total' => 'Grand Total',
        ],

        'per_month' => '/ month',
        'reference' => 'Reference No.: :reference',
    ],

    'hadkifayah' => [
        'title' => 'Had Kifayah Calculator',
        'subtitle' => 'Estimate the had kifayah based on your household information.',

        'household_info' => 'Household Information',

        'fields' => [
            'applicant_income' => 'Applicant Income (RM)',
            'spouse_income' => 'Spouse Income (RM)',
            'dependants' => 'Number of Household Dependants',
            'other_income' => 'Other Income (RM)',
            'n_isteri_suami' => 'Wife / Husband',
            'n_ibu_bapa' => 'Parents',
            'n_dewasa_tidak_bekerja' => 'Unemployed Adults',
            'n_dewasa_bekerja_tanggung' => 'Dependent Working Adults',
            'n_ipt' => 'Adults in Education',
            'n_remaja' => 'Teenagers in School (13–17)',
            'n_kanak_rendah' => 'Children in School (5–12)',
            'n_kanak_tadika' => 'Kindergarten Children',
            'n_kanak_tidak_bersekolah' => 'Children Not in School (<15)',
            'n_kanak_bawah_5' => 'Children Under 5',
            'location' => 'Location',
            'house_status' => 'House Status',
            'medical_cost' => 'Medical Quotation Cost (RM)',
            'rates_missing' => 'MAIJ rates are not configured. Please contact the administrator.',
        ],

        'calculate' => 'Calculate Had Kifayah',
        'reset' => 'Reset',

        'asnaf' => [
            'fakir' => 'Fakir',
            'miskin' => 'Miskin',
            'tidak_layak' => 'Not Eligible',
            'dalam_semakan' => 'Under Review',
        ],

        'explainer' => [
            'title' => 'Understanding Had Kifayah',
            'subtitle' => 'A simple summary of how your eligibility is calculated.',
            'step_income_title' => '1. Total income',
            'step_income_desc' => 'Add the applicant, spouse and other household income.',
            'step_needs_title' => '2. Basic needs',
            'step_needs_desc' => 'Official rates based on location and number of dependants.',
            'step_compare_title' => '3. Compare',
            'step_compare_desc' => 'Income minus Had Kifayah shows the balance.',
            'formula_income' => 'Income',
            'formula_needs' => 'Had Kifayah',
            'formula_balance' => 'Balance',
            'fakir_title' => 'Fakir',
            'fakir_desc' => 'Income below 50% of Had Kifayah.',
            'miskin_title' => 'Miskin',
            'miskin_desc' => 'Income from 50% to below 100% of Had Kifayah.',
            'not_eligible_title' => 'Not Eligible',
            'not_eligible_desc' => 'Income at 100% or more of Had Kifayah.',
            'review_note' => 'If rates or information are incomplete, the result is shown as Under Review.',
            'example_title' => 'Example calculation',
            'example_body' => 'Had Kifayah RM1,706.25 and income RM1,200.00. Balance -RM506.25 (70.3% ratio), so the classification is Miskin.',
            'rates_title' => 'View official rate table (August 2025)',
            'household' => 'Household',
            'bandar' => 'Urban',
            'luar_bandar' => 'Rural',
            'household_head' => 'Head of Family',
            'household_spouse' => 'Husband + Wife',
            'household_teen' => '+ Secondary School Child',
            'household_primary' => '+ Primary School Child',
            'household_under5' => '+ Child 6 Years and Below',
            'rates_note' => 'Source: MAINJ. Bandaraya uses the Bandar rate. Free and paid housing use the same rate.',
            'sara_title' => 'Living Assistance',
            'sara_desc' => 'RM200 to RM800 per month, usually for 2 years. The actual amount is subject to officer review.',
            'medical_title' => 'Medical Assistance',
            'medical_desc' => 'Up to RM1,000 per month, subject to the Assessment Committee.',
            'disclaimer' => 'Calculator results are estimates. Actual approval is subject to officer review and supporting documents.',
        ],

        'result' => [
            'title' => 'Result',
            'status_label' => 'Eligibility Status',
            'confidence' => 'Confidence: :value%',
            'income_total' => 'Total Income',
            'had_kifayah' => 'Had Kifayah',
            'balance' => 'Balance',
            'classification' => 'Asnaf Classification',
            'income_ratio' => 'Income Ratio',
            'ratio_value' => ':value%',
            'balance_note' => 'A negative balance means income is below the basic needs amount.',
            'medical_cost' => 'Quotation Cost',
            'medical_value' => 'Net Value',
            'medical_aid' => 'Monthly Medical Assistance',
            'reasoning' => 'Justification',
            'empty_hint' => 'Fill in the information on the left and click',
        ],
    ],
];
