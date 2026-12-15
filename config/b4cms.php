<?php

declare(strict_types=1);

use b4CMS\Rendering\BladePageRenderer;

return [

    /*
    |--------------------------------------------------------------------------
    | Site
    |--------------------------------------------------------------------------
    |
    | The identity of the blog: its title, author and description, used for the
    | page titles, meta tags, the feed and the Open Graph images.
    |
    */

    'title' => 'b4CMS',

    'author' => '',

    'author_url' => null,

    'description' => '',

    /*
    |--------------------------------------------------------------------------
    | Locale
    |--------------------------------------------------------------------------
    |
    | The language of the pages (`<html lang>`) and the time zone the post dates
    | are shown in. Dates are stored in UTC.
    |
    */

    'locale' => 'en',

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Content
    |--------------------------------------------------------------------------
    |
    | The directories with the Markdown posts and pages, and how many posts the
    | lists show. A post is listed once its publication date is less than the
    | scheduled post margin (minutes) away.
    |
    */

    'pages_path' => resource_path('content/pages'),

    'posts_path' => resource_path('content/blog'),

    'posts_per_index' => 4,

    'posts_per_page' => 10,

    'scheduled_post_margin' => 15,

    /*
    |--------------------------------------------------------------------------
    | Behaviour
    |--------------------------------------------------------------------------
    |
    | Whether scheduled posts are listed and the content is imported on the
    | request, the hosts that count as internal links, the prefixes of the
    | package's route names and the directory with the fonts of the Open Graph
    | images (null: the fonts the package bundles).
    |
    */

    'list_scheduled_posts' => (bool) env('B4CMS_LIST_SCHEDULED_POSTS', false),

    'auto_import' => (bool) env('B4CMS_AUTO_IMPORT', false),

    'internal_hosts' => [],

    'route_name_prefix' => 'b4cms.',

    'fonts_path' => null,

    /*
    |--------------------------------------------------------------------------
    | Views
    |--------------------------------------------------------------------------
    |
    | Only the host's overrides: a view key mapped to a view name. A key left
    | out uses its default, the host's view of the same name (`home`,
    | `posts.index`, `tags.index`, `tags.show`, `archives`, `search`,
    | `posts.show`, `pages.show`) or the package's `b4cms::` view (`sitemap.index`,
    | `sitemap.pages`, `meta.robots`, `meta.llms`).
    |
    */

    'views' => [],

    /*
    |--------------------------------------------------------------------------
    | Renderer
    |--------------------------------------------------------------------------
    |
    | The `b4CMS\Contracts\PageRenderer` that answers the pages: the Blade
    | views above, or `b4CMS\Rendering\InertiaPageRenderer` for an Inertia host
    | (it needs inertiajs/inertia-laravel). The Inertia renderer answers a page
    | key with the component of this prefix and the key's dots as slashes
    | (`pages.show` → `b4cms/pages/show`).
    |
    */

    'renderer' => BladePageRenderer::class,

    'inertia_component_prefix' => 'b4cms/',

    /*
    |--------------------------------------------------------------------------
    | Code blocks
    |--------------------------------------------------------------------------
    |
    | The label of a fenced code block (```mermaid) mapped to the Blade
    | component that shows its blocks, a component implementing
    | `b4CMS\Contracts\CodeBlockComponent`. It renders on the import; a block
    | of another label shows its highlighted code.
    |
    */

    'code_blocks' => [],

];
