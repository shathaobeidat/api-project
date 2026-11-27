<?php

return [
    'commission_amount' => env('FIESTA_COMMISSION_AMOUNT') !== null
        ? (float) env('FIESTA_COMMISSION_AMOUNT')
        : null,

    'currency' => env('FIESTA_CURRENCY', 'JOD'),
];