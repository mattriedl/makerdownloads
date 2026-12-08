<?php

return [
    /*
    | Folder on the server that "library folder" download links point into (each link stores a
    | path relative to this folder). Downloads are zipped on the fly, one zip per format choice.
    | Set LIBRARY_ROOT in .env, e.g. /srv/library. Links can never reach outside this folder.
    */
    'library_root' => env('LIBRARY_ROOT', storage_path('app/library')),

    // Files that are already compressed are stored in the zip as-is; everything else is deflated.
    'store_only_extensions' => ['zip', 'rar', '7z', 'gz', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'mp4', 'mp3', 'pdf'],

    // Never put these in a download zip.
    'skip_files' => ['.ds_store', 'thumbs.db', 'desktop.ini'],
];
