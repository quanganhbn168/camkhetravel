<?php

namespace App\Filament\Resources\Intros\Tables;

use Awcodes\Curator\Components\Tables\CuratorColumn;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class IntrosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('STT')->numeric()->sortable()->width(60),
                CuratorColumn::make('curatorMedia')->label('Ảnh')->imageSize(48),
                TextColumn::make('kind')->label('Loại')->formatStateUsing(fn (string $state): string => $state === 'block' ? 'Khối giới thiệu / USP' : 'Bài giới thiệu')->badge(),
                TextColumn::make('icon')->label('Icon class')->limit(30)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('title')->copyable()->copyMessage('Đã sao chép')->label('Tiêu đề')->searchable()->sortable()->limit(50),
                TextColumn::make('published_at')->label('Ngày xuất bản')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('subtitle')->copyable()->copyMessage('Đã sao chép')->label('Tiêu đề phụ')->limit(40)->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')->label('Hiển thị'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
