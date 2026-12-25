<?php

return [
    'enquired_at' => [
        'Project Site',
        'Sales Office',
        'Phone',
        'Online',
    ],
    'interested_in' => [
        'Apartment',
        'Villa',
        'Plot',
        'Commercial',
        'Other',
    ],
    'reasons_for_purchase' => [
        'Self-use',
        'Investment',
        'Family',
        'Other',
    ],
    'budget_ranges' => [
        'under_50_lakh' => ['label' => 'Up to ₹50 lakh', 'min' => '0.00', 'max' => '4999999.99'],
        '50_lakh_to_1_crore' => ['label' => '₹50 lakh – ₹1 crore', 'min' => '5000000.00', 'max' => '9999999.99'],
        '1_to_2_crore' => ['label' => '₹1 crore – ₹2 crore', 'min' => '10000000.00', 'max' => '19999999.99'],
        '2_to_5_crore' => ['label' => '₹2 crore – ₹5 crore', 'min' => '20000000.00', 'max' => '49999999.99'],
        'over_5_crore' => ['label' => 'Above ₹5 crore', 'min' => '50000000.00', 'max' => null],
        'open' => ['label' => 'Open', 'min' => null, 'max' => null],
    ],
    'default_sources' => [
        'Website',
        'Referral',
        'Social Media',
        'Advertisement',
        'Channel Partner',
        'Direct',
        'Other',
    ],
];
