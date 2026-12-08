<?php

namespace Tests\Feature;

use App\Models\Post;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlattenMediaCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ổ giả mới, không còn ảnh mẫu mà TestCase đã gieo.
        Storage::fake('public');
    }

    public function test_it_moves_files_to_the_root_and_updates_library_and_content(): void
    {
        $disk = Storage::disk('public');
        $disk->put('media/site/pump.png', 'pump');
        $disk->put('media/cms/pump.png', 'other pump');
        $disk->put('media/old/pump.png', 'pump');

        $first = $this->media('media/site/pump.png');
        $second = $this->media('media/cms/pump.png');

        $post = Post::create([
            'title' => 'Bài viết', 'slug' => 'bai-viet', 'status' => 'draft',
            'body' => '<p><img src="https://example.test/storage/media/site/pump.png"><img src="/storage/media/old/pump.png"></p>',
        ]);
        DB::table('settings')->insert([
            'group' => 'test', 'name' => 'image', 'locked' => false,
            'payload' => json_encode('/storage/media/cms/pump.png'),
        ]);

        $this->artisan('media:flatten', ['--force' => true])->assertSuccessful();

        $this->assertSame([], $disk->allFiles('media'));
        $this->assertSame('other pump', $disk->get($second->refresh()->path));
        $this->assertSame('pump', $disk->get($first->refresh()->path));
        $this->assertNotSame($first->path, $second->path);
        $this->assertNull($first->directory);
        $this->assertNull($second->directory);

        $body = $post->refresh()->body;
        $this->assertStringNotContainsString('media/', $body);
        $this->assertStringContainsString("https://example.test/storage/{$first->path}", $body);

        $payload = DB::table('settings')->where('group', 'test')->value('payload');
        $this->assertSame("/storage/{$second->path}", json_decode($payload, true));
    }

    public function test_it_never_overwrites_a_different_file_at_the_root(): void
    {
        $disk = Storage::disk('public');
        $disk->put('pump.png', 'already here');
        $disk->put('media/pump.png', 'pump');
        $media = $this->media('media/pump.png');

        $this->artisan('media:flatten', ['--force' => true])->assertSuccessful();

        $this->assertSame('already here', $disk->get('pump.png'));
        $this->assertSame('pump-2.png', $media->refresh()->path);
        $this->assertSame('pump', $disk->get('pump-2.png'));
    }

    public function test_dry_run_changes_nothing(): void
    {
        Storage::disk('public')->put('media/pump.png', 'pump');
        $media = $this->media('media/pump.png');

        $this->artisan('media:flatten', ['--dry-run' => true])->assertSuccessful();

        Storage::disk('public')->assertExists('media/pump.png');
        Storage::disk('public')->assertMissing('pump.png');
        $this->assertSame('media/pump.png', $media->refresh()->path);
    }

    private function media(string $path): Media
    {
        return Media::create([
            'disk' => 'public', 'directory' => dirname($path), 'visibility' => 'public', 'path' => $path,
            'name' => pathinfo($path, PATHINFO_FILENAME), 'type' => 'image/png', 'ext' => 'png',
        ]);
    }
}
