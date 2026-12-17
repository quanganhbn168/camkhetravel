<?php

namespace Tests\Feature;

use App\Filament\Resources\Page\Pages\ListPages;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContentTablesTest extends TestCase
{
    use RefreshDatabase;

    private function signInAsAdmin(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->actingAs($user);
    }

    /** @return array<string, array{class-string, class-string}> */
    public static function publishableTables(): array
    {
        return [
            'bài viết' => [ListPosts::class, Post::class],
            'sản phẩm' => [ListProducts::class, Product::class],
            'dịch vụ' => [ListServices::class, Service::class],
            'trang' => [ListPages::class, Page::class],
        ];
    }

    #[DataProvider('publishableTables')]
    public function test_public_toggle_switches_between_published_and_draft(string $list, string $model): void
    {
        $this->signInAsAdmin();
        $record = $model::query()->create(['title' => 'Nội dung kiểm thử', 'status' => 'draft']);

        $table = Livewire::test($list)->assertTableColumnStateSet('is_published', false, $record);

        $table->call('updateTableColumnState', 'is_published', (string) $record->getKey(), true);
        $this->assertSame('published', $record->fresh()->status);

        $table->call('updateTableColumnState', 'is_published', (string) $record->getKey(), false);
        $this->assertSame('draft', $record->fresh()->status);
    }

    public function test_public_toggle_is_locked_without_update_permission(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('ViewAny:Post', 'web'));
        $this->actingAs($user);
        $post = Post::query()->create(['title' => 'Bài chưa duyệt', 'status' => 'draft']);

        Livewire::test(ListPosts::class)
            ->assertOk()
            ->call('updateTableColumnState', 'is_published', (string) $post->getKey(), true);

        $this->assertSame('draft', $post->fresh()->status);
    }

    public function test_system_page_toggle_is_on_and_locked(): void
    {
        $this->signInAsAdmin();
        $page = Page::query()->create(['type' => Page::TYPE_SYSTEM, 'system_key' => 'about', 'title' => 'Giới thiệu', 'status' => 'published']);

        Livewire::test(ListPages::class)
            ->assertTableColumnStateSet('is_published', true, $page)
            ->call('updateTableColumnState', 'is_published', (string) $page->getKey(), false);

        $this->assertSame('published', $page->fresh()->status);
    }

    public function test_post_and_product_forms_save_their_own_questions(): void
    {
        $this->signInAsAdmin();
        $undoRepeaterFake = Repeater::fake();

        foreach ([[EditPost::class, Post::class], [EditProduct::class, Product::class]] as [$edit, $model]) {
            $record = $model::query()->create(['title' => 'Nội dung có hỏi đáp', 'status' => 'draft']);

            Livewire::test($edit, ['record' => $record->getKey()])
                ->fillForm(['faqs' => [['question' => 'Có đón tận nơi không?', 'answer' => 'Có.', 'is_active' => true]]])
                ->call('save')
                ->assertHasNoFormErrors();

            $faq = $record->faqs()->sole();
            $this->assertSame('Có đón tận nơi không?', $faq->question);
            $this->assertSame('detail', $faq->group);
        }

        $undoRepeaterFake();
    }

    public function test_post_page_shows_only_active_questions_and_declares_them_in_schema(): void
    {
        $this->seed(MenuSeeder::class);
        $post = Post::query()->create(['title' => 'Bài có hỏi đáp', 'body' => '<p>Nội dung.</p>', 'status' => 'published']);
        $url = route('slug.show', ['slug' => $post->slug]);

        $this->get($url)->assertOk()->assertDontSee('id="cau-hoi-thuong-gap"', false)->assertDontSee('FAQPage');

        $post->faqs()->create(['question' => 'Câu đang hiện?', 'answer' => 'Trả lời hiện.', 'group' => 'detail', 'is_active' => true]);
        $post->faqs()->create(['question' => 'Câu đang ẩn?', 'answer' => 'Trả lời ẩn.', 'group' => 'detail', 'is_active' => false]);

        $this->get($url)->assertOk()
            ->assertSee('id="cau-hoi-thuong-gap"', false)
            ->assertSee('<span>Câu đang hiện?</span>', false)
            ->assertSee('FAQPage')
            ->assertDontSee('Câu đang ẩn?');
    }
}
