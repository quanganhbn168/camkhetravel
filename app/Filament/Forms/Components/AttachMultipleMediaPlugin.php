<?php

namespace App\Filament\Forms\Components;

use Awcodes\Curator\Components\Forms\RichEditor\AttachCuratorMediaPlugin;
use Awcodes\Curator\Facades\Curator;
use Awcodes\Curator\Models\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Config;

/**
 * Nút chèn ảnh từ thư viện Media của Curator, cho chọn (hoặc tải lên) nhiều ảnh và chèn một lượt theo thứ tự chọn.
 * Bản gốc của Curator chỉ chèn được một ảnh mỗi lần; ở đây ảnh được chèn bằng lệnh editor của Filament
 * nên không cần file JavaScript của Curator.
 */
final class AttachMultipleMediaPlugin extends AttachCuratorMediaPlugin
{
    public function getTipTapJsExtensions(): array
    {
        return [];
    }

    public function getEditorActions(): array
    {
        return [
            Action::make('attachCuratorMedia')
                ->modalWidth(Width::Screen)
                ->modalHeading(__('curator::views.attach_curator_media.modal.heading'))
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn (RichEditor $component): View => view('filament.forms.rich-editor-media-panel', [
                    'settings' => $this->panelSettings($component),
                ]))
                ->action(function (array $arguments, RichEditor $component): void {
                    $images = $this->imageNodes($arguments['media'] ?? []);

                    if ($images === []) {
                        return;
                    }

                    // Một ảnh chèn ngay tại con trỏ; nhiều ảnh thì mỗi ảnh một đoạn, xếp từ trên xuống.
                    $content = count($images) === 1
                        ? $images[0]
                        : array_map(fn (array $image): array => ['type' => 'paragraph', 'content' => [$image]], $images);

                    $component->runCommands(
                        [EditorCommand::make('insertContent', arguments: [$content])],
                        editorSelection: $arguments['editorSelection'] ?? null,
                    );
                }),
        ];
    }

    /**
     * @param  array<int|string>  $ids
     * @return list<array{type: string, attrs: array<string, mixed>}> Đúng thứ tự người dùng đã chọn.
     */
    private function imageNodes(array $ids): array
    {
        $media = Media::query()->findMany($ids)->keyBy(fn (Media $media): string => (string) $media->getKey());

        return collect($ids)
            ->map(fn (int|string $id): ?Media => $media->get((string) $id))
            ->filter()
            ->map(fn (Media $media): array => [
                'type' => 'image',
                'attrs' => [
                    'src' => $media->url,
                    'alt' => $media->alt ?: ($media->title ?: ''),
                    'title' => $media->title ?: '',
                ],
            ])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> Cấu hình cửa sổ thư viện, giống bản của Curator nhưng cho chọn nhiều. */
    private function panelSettings(RichEditor $component): array
    {
        return [
            'acceptedFileTypes' => $component->getFileAttachmentsAcceptedFileTypes() ?? Curator::getAcceptedFileTypes(),
            'defaultSort' => 'desc',
            'directory' => $component->getFileAttachmentsDirectory() ?? Curator::getDirectory(),
            'diskName' => $this->getExplicitAttachmentSetting($component, 'fileAttachmentsDiskName', 'getDefaultFileAttachmentsDiskName') ?? Curator::getDiskName(),
            'imageCropAspectRatio' => Curator::getImageCropAspectRatio(),
            'imageResizeTargetWidth' => Curator::getImageResizeTargetWidth(),
            'imageResizeTargetHeight' => Curator::getImageResizeTargetHeight(),
            'imageResizeMode' => Curator::getImageResizeMode(),
            'isLimitedToDirectory' => false,
            'isTenantAware' => Curator::isTenantAware(),
            'tenantOwnershipRelationshipName' => Curator::getTenantName(),
            'isMultiple' => true,
            'maxItems' => null,
            'maxSize' => $component->getFileAttachmentsMaxSize() ?? Curator::getMaxSize(),
            'minSize' => Curator::getMinSize(),
            'pathGenerator' => Config::get('curator.path_generator'),
            'rules' => [],
            'selected' => [],
            'shouldPreserveFilenames' => Curator::shouldPreserveFilenames(),
            'statePath' => $component->getStatePath(),
            'context' => 'richEditor',
            'storeMediaIds' => false,
            'visibility' => $this->getExplicitAttachmentSetting($component, 'fileAttachmentsVisibility', 'getDefaultFileAttachmentsVisibility') ?? Curator::getVisibility(),
        ];
    }
}
