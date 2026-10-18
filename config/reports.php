<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Academic Year Start Month
    |--------------------------------------------------------------------------
    | Month (1-12) in which the academic year begins. 6 = June, so the
    | academic year 2025-2026 runs June 1, 2025 to May 31, 2026.
    | Confirm the cutoff with the client and change it here only.
    */
    'academic_year_start_month' => (int) env('ACADEMIC_YEAR_START_MONTH', 6),

    // Rows per page on the on-screen reports (PDFs are never paginated).
    'per_page' => 25,
];
