<?php

// Consultation booking. Times are local to the office.
return [
    'timezone' => env('BOOKING_TIMEZONE', 'Africa/Dar_es_Salaam'),
    'weekdays' => [1, 2, 3, 4, 5], // Monday to Friday
    'times' => ['09:00', '10:00', '11:00', '14:00', '15:00', '16:00'],
    'days_ahead' => 21,
    'notice_hours' => 24,
];
