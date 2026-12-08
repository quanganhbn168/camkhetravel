<?php

namespace Tests\Feature;

use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * RichEditor giữ nội dung dạng cây JSON trong state, nên đường dẫn thuộc tính dài theo độ lồng của bài viết.
 * Giới hạn mặc định 10 cấp của Livewire làm hỏng thao tác sửa link trong bảng hoặc danh sách.
 */
class LivewireNestingDepthTest extends TestCase
{
    public function test_a_link_nested_deep_in_the_editor_content_can_be_updated(): void
    {
        $component = new class extends Component
        {
            public array $data = [];

            public function render(): string
            {
                return '<div></div>';
            }
        };

        // Link trong danh sách ba tầng nằm trong ô bảng.
        $path = 'data.body.content.14'.str_repeat('.content.0', 9).'.marks.0.attrs.href';

        Livewire::test($component::class)
            ->set($path, 'https://example.com')
            ->assertSet($path, 'https://example.com');
    }
}
