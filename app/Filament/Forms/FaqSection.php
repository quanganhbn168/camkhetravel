<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/** Câu hỏi riêng của một bản ghi (model dùng trait HasFaqs), lưu vào bảng câu hỏi chung. */
final class FaqSection
{
    public static function make(string $heading = 'Câu hỏi thường gặp', ?string $description = null): Section
    {
        return Section::make($heading)
            ->description($description)
            ->schema([
                Repeater::make('faqs')
                    ->relationship()
                    ->label('Câu hỏi')
                    ->defaultItems(0)
                    ->orderColumn('sort_order')
                    ->schema([
                        TextInput::make('question')->label('Câu hỏi')->required()->maxLength(500)->columnSpanFull(),
                        Textarea::make('answer')->label('Trả lời')->required()->rows(3)->columnSpanFull(),
                        Toggle::make('is_active')->label('Hiển thị')->default(true),
                    ])
                    ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => $data + ['group' => 'detail'])
                    ->addActionLabel('Thêm câu hỏi')
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'Câu hỏi mới')
                    ->columnSpanFull(),
            ])
            ->collapsible();
    }
}
