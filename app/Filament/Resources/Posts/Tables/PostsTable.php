<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Filament\Tables\Columns\PublishedToggle;
use Awcodes\Curator\Components\Tables\CuratorColumn;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                CuratorColumn::make('curatorMedia')->label('Ảnh')->imageSize(48),
                TextColumn::make('title')->copyable()->copyMessage('Đã sao chép')->label('Tiêu đề')->searchable()->sortable()->wrap(),
                TextColumn::make('category.name')->copyable()->copyMessage('Đã sao chép')->label('Chuyên mục')->badge()->toggleable(),
                PublishedToggle::make(),
                ToggleColumn::make('is_featured')->label('Nổi bật'),
                TextColumn::make('created_at')->label('Ngày tạo')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('published_at')->label('Xuất bản')->dateTime('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('post_category_id')->label('Chuyên mục')->relationship('category', 'name'),
                SelectFilter::make('status')->label('Trạng thái')->options(['draft' => 'Bản nháp', 'published' => 'Đã xuất bản', 'pending' => 'Chờ duyệt', 'private' => 'Riêng tư']),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
