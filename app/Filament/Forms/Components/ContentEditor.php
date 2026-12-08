<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\RichEditor;

/**
 * Trình soạn thảo nội dung dùng chung cho mọi form admin: RichEditor của Filament (TipTap) bật đủ công cụ,
 * chèn một hoặc nhiều ảnh từ thư viện Media (Curator) thay cho tải file trực tiếp.
 */
final class ContentEditor
{
    /** @var list<list<string>> */
    public const TOOLBAR = [
        ['undo', 'redo', 'clearFormatting'],
        ['paragraph', 'h2', 'h3', 'h4', 'lead', 'small'],
        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'code', 'highlight', 'textColor', 'link'],
        ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
        ['bulletList', 'orderedList', 'blockquote', 'codeBlock', 'horizontalRule', 'details'],
        ['attachCuratorMedia', 'table', 'grid'],
    ];

    public static function make(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->plugins([AttachMultipleMediaPlugin::make()])
            ->toolbarButtons(self::TOOLBAR)
            ->floatingToolbars([
                'paragraph' => ['bold', 'italic', 'underline', 'strike', 'highlight', 'textColor', 'link'],
                'heading' => ['h2', 'h3', 'h4', 'bold', 'italic', 'textColor'],
                'table' => [
                    'tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn',
                    'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow',
                    'tableMergeCells', 'tableSplitCell',
                    'tableToggleHeaderRow', 'tableToggleHeaderCell',
                    'tableDelete',
                ],
                'grid' => ['gridAddColumnBefore', 'gridAddColumnAfter', 'gridDeleteColumn', 'gridDelete'],
            ])
            ->customTextColors()
            ->resizableImages()
            // Khung cao theo nội dung; quá mức này thì cuộn bên trong.
            ->maxHeight('60vh');
    }
}
