<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Đưa toàn bộ file trong thư mục "media" (kể cả thư mục con) của ổ public ra thư mục gốc,
 * cập nhật thư viện media và mọi nội dung đang trỏ tới đường dẫn cũ.
 */
final class FlattenMediaCommand extends Command
{
    protected $signature = 'media:flatten
        {--dry-run : Chỉ liệt kê, không thay đổi gì}
        {--force : Không hỏi xác nhận}';

    protected $description = 'Bỏ thư mục media: chuyển ảnh ra thư mục gốc và cập nhật đường dẫn trong database';

    private const FOLDER = 'media';

    /** Bảng tạm chứa dữ liệu serialize: thay chuỗi sẽ làm hỏng, và không có nội dung cần sửa. */
    private const SKIPPED_TABLES = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'migrations'];

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $files = $disk->allFiles(self::FOLDER);

        if ($files === []) {
            $this->info('Không còn file nào trong thư mục media.');

            return self::SUCCESS;
        }

        if (! $this->publicLinkIsValid($disk)) {
            $this->error('public/storage không phải liên kết tới storage/app/public: ảnh chuyển đi sẽ không hiển thị.');
            $this->line('Đổi tên thư mục public/storage, chạy "php artisan storage:link" rồi chạy lại lệnh này.');

            return self::FAILURE;
        }

        $moves = $this->planMoves($disk, $files);
        $this->table(['Đường dẫn cũ', 'Đường dẫn mới'], collect($moves)->map(fn (string $new, string $old): array => [$old, $new])->values()->all());

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Đã sao lưu database và thư mục storage? Tiếp tục chuyển '.count($moves).' file')) {
            return self::FAILURE;
        }

        // Chép trước, sửa database, rồi mới xoá file cũ: lỗi giữa chừng không làm mất ảnh.
        foreach ($moves as $old => $new) {
            if (! $disk->exists($new) && ! $disk->copy($old, $new)) {
                $this->error("Không chép được {$old}. Chưa thay đổi database.");

                return self::FAILURE;
            }
        }

        $updated = DB::transaction(fn (): int => $this->updateLibrary($moves) + $this->updateReferences($moves));

        $disk->delete(array_keys($moves));

        if ($disk->allFiles(self::FOLDER) === []) {
            $disk->deleteDirectory(self::FOLDER);
        }

        $this->callSilently('cache:clear');
        $this->info('Đã chuyển '.count($moves)." file, cập nhật {$updated} dòng dữ liệu.");

        return self::SUCCESS;
    }

    /** Trên ổ public thật, web chỉ thấy file qua liên kết public/storage. */
    private function publicLinkIsValid(FilesystemAdapter $disk): bool
    {
        $root = realpath($disk->path(''));

        if ($root !== realpath(storage_path('app/public'))) {
            return true;
        }

        return realpath(public_path('storage')) === $root;
    }

    /**
     * File trùng tên khác nội dung được thêm hậu tố; file không thuộc thư viện mà trùng hệt thì dùng chung.
     *
     * @param  list<string>  $files
     * @return array<string, string> đường dẫn cũ => đường dẫn mới
     */
    private function planMoves(FilesystemAdapter $disk, array $files): array
    {
        $inLibrary = DB::table('curator')->where('disk', 'public')->pluck('path')->flip();
        $moves = [];
        $claimed = [];

        // File có trong thư viện được xử lý trước để giữ tên gốc.
        usort($files, fn (string $a, string $b): int => [! $inLibrary->has($a), $a] <=> [! $inLibrary->has($b), $b]);

        foreach ($files as $old) {
            $name = pathinfo($old, PATHINFO_FILENAME);
            $extension = pathinfo($old, PATHINFO_EXTENSION);
            $suffix = $extension === '' ? '' : ".{$extension}";

            for ($new = $name.$suffix, $number = 2; ; $new = "{$name}-{$number}{$suffix}", $number++) {
                $source = $claimed[$new] ?? ($disk->exists($new) ? $new : null);

                if ($source === null || (! $inLibrary->has($old) && $disk->checksum($source) === $disk->checksum($old))) {
                    break;
                }
            }

            $moves[$old] = $new;
            $claimed[$new] ??= $old;
        }

        return $moves;
    }

    /** @param  array<string, string>  $moves */
    private function updateLibrary(array $moves): int
    {
        $updated = 0;

        foreach ($moves as $old => $new) {
            $updated += DB::table('curator')->where('disk', 'public')->where('path', $old)
                ->update(['path' => $new, 'directory' => null]);
        }

        return $updated;
    }

    /**
     * Thay đường dẫn cũ trong mọi cột chữ/JSON (nội dung bài viết, cài đặt...), kể cả dạng "media\/..." của JSON.
     *
     * @param  array<string, string>  $moves
     */
    private function updateReferences(array $moves): int
    {
        $updated = 0;

        foreach (Schema::getTables(Schema::getCurrentSchemaName()) as $table) {
            if (in_array($table['name'], self::SKIPPED_TABLES, true)) {
                continue;
            }

            foreach (Schema::getColumns($table['name']) as $column) {
                if (! preg_match('/char|text|json/i', $column['type_name'])) {
                    continue;
                }

                foreach ($moves as $old => $new) {
                    foreach ([[$old, $new], [str_replace('/', '\/', $old), str_replace('/', '\/', $new)]] as [$search, $replace]) {
                        $wrapped = DB::getQueryGrammar()->wrap($column['name']);

                        $updated += DB::table($table['name'])
                            ->whereRaw("instr({$wrapped}, ?) > 0", [$search])
                            ->update([$column['name'] => DB::raw(sprintf(
                                'replace(%s, %s, %s)',
                                $wrapped,
                                DB::getPdo()->quote($search),
                                DB::getPdo()->quote($replace),
                            ))]);
                    }
                }
            }
        }

        return $updated;
    }
}
