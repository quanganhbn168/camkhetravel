<?php

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Slug;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use WebAppBacNinh\SeoBridge\Adapters\ConfigurablePostAdapter;

return [
    'enabled' => (bool) env('SEO_BRIDGE_ENABLED', true),
    'prefix' => env('SEO_BRIDGE_PREFIX', 'api/seo-bridge/v1'),
    'token' => env('SEO_BRIDGE_TOKEN'),
    'throttle' => env('SEO_BRIDGE_THROTTLE', '60,1'),
    'allow_auto_publish' => (bool) env('SEO_BRIDGE_ALLOW_AUTO_PUBLISH', false),
    'default_author_id' => (int) env('SEO_BRIDGE_DEFAULT_AUTHOR_ID', 1),

    'models' => [
        'post' => Post::class,
        'category' => PostCategory::class,
        'slug' => Slug::class,
        'author' => User::class,
    ],

    'media' => [
        'driver' => 'curator',
        'disk' => env('CURATOR_DEFAULT_DISK', 'public'),
        'directory' => 'seo-bridge',
        'value' => 'id',
        'path_prefix' => '',
        'max_kb' => 4096,
        'curator_model' => Media::class,
    ],

    'columns' => [
        'title' => 'title',
        'summary' => 'excerpt',
        'content' => 'body',
        'category_id' => 'post_category_id',
        'author_id' => null,
        'slug' => null,
        'featured_media' => 'curator_media_id',
        'og_media' => 'seo_image_media_id',
        'meta_title' => 'seo_title',
        'meta_description' => 'seo_description',
        'meta_keywords' => null,
        'faqs' => null,
        'published_at' => 'published_at',
        'audit_data' => 'seo_data',
    ],

    'status' => [
        'column' => 'status',
        'draft' => 'draft',
        'published' => 'published',
    ],

    'slug' => [
        'mode' => 'relation',
        'relation' => 'slugs',
        'slug_table_column' => 'slug',
        'morph_type_column' => 'sluggable_type',
        'morph_id_column' => 'sluggable_id',
        'locale_column' => null,
        'category_slug_mode' => 'relation',
        'category_slug_relation' => 'slugs',
    ],

    'faqs' => [
        'strategy' => 'relation',
        'relation' => 'faqs',
        'question_column' => 'question',
        'answer_column' => 'answer',
        'sort_column' => 'sort_order',
        'extra_attributes' => [
            'group' => 'post',
            'is_active' => true,
        ],
    ],

    'url_resolver' => null,
    'analytics_resolver' => null,
    'after_save_hook' => null,

    'adapters' => [
        'post' => ConfigurablePostAdapter::class,
        'media' => null,
    ],
];
