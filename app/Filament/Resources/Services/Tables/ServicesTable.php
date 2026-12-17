<?php

namespace App\Filament\Resources\Services\Tables;

use App\Filament\Tables\Columns\PublishedToggle;
use App\Models\Service;
use Awcodes\Curator\Components\Tables\CuratorColumn;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('Thứ tự')->numeric()->sortable()->width(70),
                CuratorColumn::make('curatorMedia')->label('Ảnh')->imageSize(48),
                TextColumn::make('title')->copyable()->copyMessage('Đã sao chép')->label('Dịch vụ')->searchable()->sortable()->wrap(),
                TextColumn::make('category.name')->copyable()->copyMessage('Đã sao chép')->label('Danh mục')->badge()->toggleable(),
                PublishedToggle::make(),
                ToggleColumn::make('is_featured')->label('Nổi bật'),
                ToggleColumn::make('is_home')->label('Trang chủ'),
                TextColumn::make('updated_at')->label('Cập nhật')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('service_category_id')->label('Danh mục dịch vụ')->relationship('category', 'name'),
                SelectFilter::make('status')->label('Trạng thái')->options(['draft' => 'Bản nháp', 'published' => 'Đã xuất bản', 'pending' => 'Chờ duyệt', 'private' => 'Riêng tư']),
                TernaryFilter::make('is_home')->label('Trang chủ'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                Action::make('preview')->label('Xem dịch vụ')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url(fn (Service $record): string => route('slug.show', ['slug' => $record->slug]))->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
