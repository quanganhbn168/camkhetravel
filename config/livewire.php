<?php

/*
 * Chỉ ghi đè phần tải tệp tạm và giới hạn payload của Livewire. Các khoá cấp một còn lại giữ như mặc định.
 * Mảng được gộp ở mức khoá cấp một nên khoá nào ghi đè thì phải khai đủ các giá trị con.
 *
 * Tải tệp: mặc định Livewire giới hạn 12 MB mỗi tệp, nên upload trong admin (thư viện media/Curator,
 * tệp hồ sơ) bị chặn trước khi tới giới hạn 256 MB của Curator.
 */
return [
    'payload' => [
        'max_size' => 1024 * 1024,
        // RichEditor giữ nội dung dạng cây JSON: link trong bảng/danh sách vượt mức 10 cấp mặc định.
        'max_nesting_depth' => 64,
        'max_calls' => 50,
        'max_components' => 200,
    ],
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // max tính bằng KB: 262144 KB = 256 MB.
        'rules' => ['required', 'file', 'max:262144'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        // Tệp 256 MB trên mạng chậm cần nhiều hơn 5 phút mặc định.
        'max_upload_time' => 15,
        'cleanup' => true,
    ],
];
