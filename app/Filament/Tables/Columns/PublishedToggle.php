<?php

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Công tắc "Công khai" cho nội dung dùng cột `status`: bật là `published`, tắt là `draft`.
 * Chỉ người có quyền sửa bản ghi mới gạt được.
 */
final class PublishedToggle
{
    public static function make(): ToggleColumn
    {
        return ToggleColumn::make('is_published')
            ->label('Công khai')
            ->state(fn (Model $record): bool => $record->getAttribute('status') === 'published')
            ->updateStateUsing(function (Model $record, mixed $state): bool {
                $record->update(['status' => $state ? 'published' : 'draft']);

                return (bool) $state;
            })
            ->tooltip(fn (Model $record): ?string => $record->getAttribute('status') === 'published' && $record->getAttribute('published_at')?->isFuture()
                ? 'Hẹn giờ đăng: '.$record->getAttribute('published_at')->format('d/m/Y H:i')
                : null)
            ->authorize('update');
    }
}
