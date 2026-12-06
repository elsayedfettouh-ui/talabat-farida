<?php

/*
 * Only what differs from Livewire's own config; the rest comes from the package.
 */
return [

    /*
     * Uploads wait here before the form saves them. On the private "local" disk, not the
     * default public one, because merchants upload ID and IBAN papers (docs/09-security.md, M-5).
     * Image previews still work through Livewire's signed preview link.
     */
    'temporary_file_upload' => [
        'disk' => 'local',
        'rules' => null,
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
