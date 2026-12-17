<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Slug;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoBridgeTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'camkhe-bridge-token-999';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MenuSeeder::class);
        config()->set('seo-bridge.token', $this->token);
        Storage::fake('public');
    }

    public function test_requires_valid_token_and_reports_health(): void
    {
        $this->getJson('/api/seo-bridge/v1/health')->assertUnauthorized();

        $this->withToken($this->token)
            ->getJson('/api/seo-bridge/v1/health')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('media_driver', 'curator')
            ->assertJsonPath('faq_strategy', 'relation');
    }

    public function test_uploads_curator_media_and_creates_draft_post_with_relation_slug_and_faqs(): void
    {
        $category = PostCategory::query()->create([
            'name' => 'Kinh nghiệm hành trình',
            'slug' => 'kinh-nghiem-hanh-trinh',
            'is_active' => true,
        ]);

        $image = UploadedFile::fake()->image('taxi-cam-khe.png', 1200, 800);
        $mediaResp = $this->withToken($this->token)
            ->post('/api/seo-bridge/v1/media', [
                'file' => $image,
                'alt' => 'Taxi VinFast trắng đón khách tại Cẩm Khê',
                'slug' => 'taxi-cam-khe-cover',
            ])
            ->assertCreated();

        $mediaId = $mediaResp->json('media_id');
        $this->assertNotNull($mediaId);
        $this->assertDatabaseHas('curator', ['id' => $mediaId]);

        $payload = [
            'bn_code' => 'CT06',
            'slug' => 'taxi-kcn-cam-khe-ic10-test',
            'category_slug' => 'kinh-nghiem-hanh-trinh',
            'title' => 'Đặt taxi đón trả tại KCN Cẩm Khê và nút giao IC10',
            'summary' => 'Hướng dẫn gọi taxi đón trả nhanh tại KCN Cẩm Khê và nút giao IC10 cao tốc Nội Bài – Lào Cai.',
            'content_html' => str_repeat('<p>Dịch vụ taxi CamKheTravel sử dụng xe điện VinFast đời mới đón tận nơi tại xã Cẩm Khê và KCN Cẩm Khê. </p>', 5),
            'faqs' => [
                ['q' => 'Xe đón tại KCN Cẩm Khê mất bao lâu?', 'a' => 'Tài xế có mặt trong khoảng 10–15 phút tùy khung giờ.'],
                ['q' => 'Có hỗ trợ đón sáng sớm ra IC10 không?', 'a' => 'Có, tổng đài 0852754595 tiếp nhận đặt xe 24/7.'],
            ],
            'featured_media_id' => $mediaId,
            'og_media_id' => $mediaId,
            'meta_title' => 'Taxi KCN Cẩm Khê & nút giao IC10 - Đón nhanh 24/7',
            'meta_description' => 'Đặt taxi đón trả tận nơi tại KCN Cẩm Khê và nút giao IC10 cao tốc Nội Bài – Lào Cai, xe VinFast đời mới chạy êm, tư vấn 24/7.',
            'is_published' => true,
            'qc_audit' => [
                'policy_lock_sha256' => str_repeat('a', 32),
                'article_sha256' => str_repeat('b', 32),
                'challenger_score' => 93,
                'challenger_hard_fails' => 0,
            ],
        ];

        $this->withToken($this->token)
            ->postJson('/api/seo-bridge/v1/posts', $payload)
            ->assertCreated()
            ->assertJsonPath('slug', 'taxi-kcn-cam-khe-ic10-test')
            ->assertJsonPath('is_published', false);

        /** @var Post $post */
        $post = Post::query()->whereHas('slugs', fn ($q) => $q->where('slug', 'taxi-kcn-cam-khe-ic10-test'))->firstOrFail();
        $this->assertSame('draft', $post->status);
        $this->assertSame($mediaId, $post->curator_media_id);
        $this->assertCount(2, $post->faqs);
        $this->assertTrue(Slug::query()->where('slug', 'taxi-kcn-cam-khe-ic10-test')->exists());

        $this->withToken($this->token)
            ->postJson('/api/seo-bridge/v1/posts', $payload)
            ->assertStatus(409);

        $this->withToken($this->token)
            ->patchJson('/api/seo-bridge/v1/posts/taxi-kcn-cam-khe-ic10-test', [
                'change_reason' => 'Cập nhật lại FAQ và meta description từ SEO Factory',
                'faqs' => [
                    ['q' => 'Tổng đài đặt xe KCN Cẩm Khê là số nào?', 'a' => 'Gọi 0852754595 để được điều phối viên hỗ trợ 24/7.'],
                ],
                'qc_audit' => [
                    'policy_lock_sha256' => str_repeat('a', 32),
                    'article_sha256' => str_repeat('c', 32),
                    'challenger_score' => 95,
                    'challenger_hard_fails' => 0,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('revisions_count', 1);

        $this->assertCount(1, $post->fresh()->faqs);
    }
}
