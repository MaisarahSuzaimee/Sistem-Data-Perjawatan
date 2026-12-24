<?php

/*
|--------------------------------------------------------------------------
| Livewire overrides
|--------------------------------------------------------------------------
|
| Only the settings that differ from the package defaults live here. Livewire
| merges the top-level keys, so this array replaces the whole
| "temporary_file_upload" section and has to stay complete.
|
*/

return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),

        // Checked on every upload, before any form sees the file. "mimes" looks at
        // the content and "extensions" at the file name, so both have to match.
        // csv and txt are needed by the user import.
        'rules' => [
            'required',
            'file',
            'max:12288',
            'mimes:pdf,png,jpg,jpeg,gif,webp,csv,txt',
            'extensions:pdf,png,jpg,jpeg,gif,webp,csv,txt',
        ],

        'directory' => null,

        // No page needs an upload before login.
        'middleware' => ['auth', 'throttle:60,1'],

        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
