<?php

return [
    'temporary_files' => [
        'local_path' => env('LARAVEL_EXCEL_TMP_PATH', storage_path('framework/cache/laravel-excel')),
        'local_permissions' => [
            'dir' => 0755,
            'file' => 0644,
        ],
        'remote_disk' => null,
        'remote_prefix' => null,
        'force_resync_remote' => null,
    ],
];
