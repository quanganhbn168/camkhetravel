<?php

/*
 * Dựng CSDL tạm cho kịch bản trình duyệt. Chỉ chạy khi DB_DATABASE kết thúc bằng "_e2e"
 * và storage nằm ngoài dự án, nên không đụng dữ liệu thật.
 */

use App\Models\User;
use Awcodes\Curator\Models\Media;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

$database = (string) getenv('DB_DATABASE');
$storage = (string) getenv('LARAVEL_STORAGE_PATH');

if (! str_ends_with($database, '_e2e') || $storage === '' || str_starts_with(realpath($storage) ?: $storage, dirname(__DIR__, 2))) {
    fwrite(STDERR, "Từ chối chạy: cần DB_DATABASE kết thúc bằng _e2e và LARAVEL_STORAGE_PATH ngoài dự án.\n");
    exit(1);
}

(new PDO('mysql:host='.(getenv('DB_HOST') ?: '127.0.0.1'), getenv('DB_USERNAME') ?: 'root', getenv('DB_PASSWORD') ?: ''))
    ->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4");

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

$user = User::query()->create(['name' => 'E2E', 'email' => 'e2e@example.test', 'password' => 'e2e-password']);
$user->assignRole(Role::findOrCreate('super_admin'));

foreach (['fleet-vf8', 'fleet-vf9'] as $name) {
    $source = public_path("images/homepage-redesign/v1/{$name}.webp");
    Storage::disk('public')->put("{$name}.webp", file_get_contents($source));
    Media::query()->create([
        'disk' => 'public', 'directory' => null, 'visibility' => 'public', 'name' => $name, 'title' => $name, 'alt' => "e2e-{$name}",
        'path' => "{$name}.webp", 'width' => 1536, 'height' => 1024, 'size' => filesize($source),
        'type' => 'image/webp', 'ext' => 'webp',
    ]);
}
