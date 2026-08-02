<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        /*
         * Client documents. Deliberately its own disk, rooted OUTSIDE the
         * webroot and with no `url` and no `serve`: there is no way to reach a
         * file except through the authenticated download route, which checks
         * the Policy. Isolating it also means moving to S3 later is a config
         * change — every version row already records the disk it was written to.
         */
        'documents' => [
            'driver' => 'local',
            'root' => storage_path('app/private/documents'),
            'throw' => false,
        ],

        /*
         * The workspace-export ZIPs a admin baixa em Configurações → Meus
         * dados. Same reasoning as `documents`: own disk, outside the webroot,
         * no `url`, reachable only through the authenticated download route —
         * this one is arguably the single most sensitive file the app ever
         * produces (the whole firm in one archive), so it gets the exact same
         * treatment (ADR 005), plus a short expiry enforced by exports:prune.
         */
        'exports' => [
            'driver' => 'local',
            'root' => storage_path('app/private/exports'),
            'throw' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
