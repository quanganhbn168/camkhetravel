<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContentEditorMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('super_admin'));
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');
    }

    public function test_several_images_are_inserted_in_the_selected_order(): void
    {
        $first = $this->media('anh-mot');
        $second = $this->media('anh-hai');
        $selection = ['type' => 'text', 'anchor' => 1, 'head' => 1];

        Livewire::test(CreatePost::class)
            ->callAction(
                TestAction::make('attachCuratorMedia')->schemaComponent('body'),
                arguments: ['editorSelection' => $selection, 'media' => [$second->getKey(), $first->getKey()]],
            )
            ->assertDispatched('run-rich-editor-commands', function (string $event, array $params) use ($first, $second, $selection): bool {
                $command = $params['commands'][0];
                $sources = array_map(fn (array $paragraph): string => $paragraph['content'][0]['attrs']['src'], $command['arguments'][0]);

                return $command['name'] === 'insertContent'
                    && $params['editorSelection'] === $selection
                    && $sources === [$second->url, $first->url];
            });
    }

    public function test_a_single_image_is_inserted_at_the_cursor(): void
    {
        $media = $this->media('anh-don');

        Livewire::test(CreatePost::class)
            ->callAction(
                TestAction::make('attachCuratorMedia')->schemaComponent('body'),
                arguments: ['editorSelection' => null, 'media' => [$media->getKey()]],
            )
            ->assertDispatched('run-rich-editor-commands', function (string $event, array $params) use ($media): bool {
                $node = $params['commands'][0]['arguments'][0];

                return $node['type'] === 'image' && $node['attrs']['src'] === $media->url;
            });
    }

    private function media(string $name): Media
    {
        return Media::query()->create([
            'disk' => 'public', 'directory' => '', 'visibility' => 'public', 'name' => $name,
            'path' => "{$name}.png", 'width' => 100, 'height' => 100, 'size' => 1, 'type' => 'image/png', 'ext' => 'png',
        ]);
    }
}
