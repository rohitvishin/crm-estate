<?php

return [
    'payment_types' => array_values(array_filter(explode(',', env('BOOKING_PAYMENT_TYPES', 'Principal,Token,Other')))),
    'funding_sources' => array_values(array_filter(explode(',', env('BOOKING_FUNDING_SOURCES', 'Self-funded,Home loan,Bank finance,Other')))),
    'pricing' => [
        'stamp_duty_basis' => env('BOOKING_STAMP_DUTY_BASIS', 'agreement_value'),
        'display_components' => array_values(array_filter(explode(',', env('BOOKING_DISPLAY_COMPONENTS', 'agreement_value,gst_amount,other_charges,other_charges_gst,stamp_duty_amount')))),
        'tds_treatment' => env('BOOKING_TDS_TREATMENT', 'separate'),
    ],
];