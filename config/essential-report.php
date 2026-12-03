<?php

/*
|--------------------------------------------------------------------------
| Essential+ Report API
|--------------------------------------------------------------------------
|
| Third-party report provider (see documentation/api/essential-report.md).
| Credentials come from the environment (XV_API_URL, XV_API_KEY) and are
| only ever read through this file, never via env() in application code.
| Consumed by App\Services\EssentialReportService.
|
*/

return [

    'url' => env('XV_API_URL'),

    'key' => env('XV_API_KEY'),

    // POST path appended to the base URL.
    'endpoint' => 'api/v1/essential-report',

    // Report generation can be slow; falls back to the shared API timeout.
    'timeout' => (int) env('ESSENTIAL_REPORT_TIMEOUT', env('XV_API_TIMEOUT', 60)),

    'connect_timeout' => (int) env('ESSENTIAL_REPORT_CONNECT_TIMEOUT', 10),

    // The provider keys a patient by this reference (max 255). Profilee id is appended, zero padded.
    'reference_prefix' => env('ESSENTIAL_REPORT_REFERENCE_PREFIX', 'PRF-'),

    // Generated PDFs are copied here because the provider's signed link expires after 24 hours.
    'disk' => env('ESSENTIAL_REPORT_DISK', 'local'),

    'directory' => 'essential-reports',

    // Refuse a second submission while one is still pending (each success is billed).
    'pending_lock_seconds' => 120,

];
