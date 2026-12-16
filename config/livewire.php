<?php

// Hanya mengubah upload sementara Livewire (dipakai FileUpload Filament).
// Pengaturan Livewire lainnya tetap memakai default bawaan paket.
return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // Default Livewire 12 MB; PDF & audio lesson boleh sampai 20 MB (lihat LessonForm).
        'rules' => ['required', 'file', 'max:20480'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        // Koneksi HP bisa lambat: beri waktu 10 menit untuk mengunggah file besar.
        'max_upload_time' => 10,
        'cleanup' => true,
    ],

];
