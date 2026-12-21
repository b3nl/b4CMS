_Last reviewed: 2026-12-19_

# b4CMS

## Description

b4CMS (`b3nl/b4cms`, namespace `b4CMS\`, MIT) is a flat-file blog CMS for Laravel:
Markdown posts and static pages with a YAML front matter are synchronized into the database, and the package serves
the lists, tags, archives, search, feeds, Open Graph images, structured data and the posts and pages themselves. It
supplies **data, not a frontend**: every page is handed to a renderer the host chooses (Blade, Inertia, JSON).

Its first consumer is the blog [ecommerce-developer.de](https://ecommerce-developer.de). Releases are the git tags of
this repository, published on [Packagist](https://packagist.org/packages/b3nl/b4cms).

**Public contracts**

- **Provider** `b4CMS\B4CMSServiceProvider` — auto-discovered; it merges and publishes the config, publishes the
  migrations, registers the commands and binds the renderer `b4cms.renderer` names.
- **Config** `config/b4cms.php` — see [Configuration](#configuration).
- **Migrations** one per table — `b4cms_contents`, `b4cms_tags`, `b4cms_post_tag`, in that order — plus
  `add_embedding_to_b4cms_contents` (0.4: `embedded`, `front_matter`); published, never auto-loaded.
- **Routes** `b4CMS\Routing\ContentRoutes` — `all()` registers every feature with one call, one method per feature for a host that wants more control.
- **Renderer** `b4CMS\Contracts\PageRenderer`, the `BladePageRenderer` and `InertiaPageRenderer` it ships, and
  `b4CMS\Rendering\PageDataSerializer`.
- **Front matter** the host's own keys, shaped on import by the host's tagged
  `b4CMS\Contracts\FrontMatterTransformer`s and served as `front_matter` — see
  [Front matter of the host](#front-matter-of-the-host).
- **Resources** `PageResource`, `PostResource`, `TagResource`, built by `PageResourceFactory`, `PostResourceFactory`,
  `TagResourceFactory` (`b4CMS\Http\Resources`), which hand in the services.
- **Code blocks** `b4CMS\Contracts\FencedCodeRenderer`, tagged `FencedCodeRenderer::TAG`, and the base classes
  `b4CMS\Rendering\AbstractFencedCodeRenderer` (one label) and `ViewFencedCodeRenderer` (through a view).
- **Embedded pages** `PageService::getEmbeddedPages(b4CMS\Data\EmbeddedPageQuery)` — see
  [Embedded pages](#embedded-pages).
- **Commands** `b4cms:import` (alias `cms:import`, deprecated), `b4cms:new-post`, `b4cms:new-page`.
- **Middleware** `b4CMS\Http\Middleware\ImportChangedContent` — opt-in, local auto-import.
- **Scheduled command** `b4cms:publish-scheduled` (alias `cms:publish-scheduled`, deprecated) — scheduled every minute
  by the provider.
- **Event** `b4CMS\Events\ResponseCacheCleared` — dispatched on every clear of the response cache.
- **Cache profile** `b4CMS\Http\CacheProfiles\CachePublicResponses` — the host sets it in `config/responsecache.php`.
- **Views** the `b4cms.views` map of view-name overrides and the `b4cms::` view namespace (the XML and text defaults).
- **Route registration** `ContentRoutes::all()` — every route key with the host's middleware per key.

### Install

The host requires the package from Packagist (a tagged release, or `dev-main` to follow `main`):

```bash
composer require b3nl/b4cms
```

Laravel's package discovery registers the provider. A host that lists `b3nl/b4cms` in its `extra.laravel.dont-discover`
registers `b4CMS\B4CMSServiceProvider` in `bootstrap/providers.php` instead.

Publish what the host owns, then migrate:

```bash
php artisan vendor:publish --tag=b4cms-config       # config/b4cms.php
php artisan vendor:publish --tag=b4cms-migrations   # one create migration per b4cms_* table
php artisan vendor:publish --tag=responsecache-config   # config/responsecache.php of spatie/laravel-responsecache
php artisan migrate
```

Then set `'cache_profile' => b4CMS\Http\CacheProfiles\CachePublicResponses::class` in `config/responsecache.php`
([Response cache](#response-cache)). Without it spatie's default profile has no session rule, so on a stateful host a
guest page with its CSRF token is cached and served to every guest.

### Configuration

`config/b4cms.php`, merged by the provider (the defaults are generic; the host publishes its values):

| Key | Default | Purpose |
|---|---|---|
| `title`, `author`, `description` | `b4CMS`, empty | Identity: titles, meta tags, feed, Open Graph images, structured data |
| `author_url` | `null` (optional) | Author link in the structured data (`url`, `sameAs`); left out when not set |
| `locale`, `timezone` | `en`, `UTC` | Language of the pages and the time zone dates are shown in (stored in UTC) |
| `posts_path`, `pages_path` | `resource_path('content/blog')`, `resource_path('content/pages')` | Directories of the Markdown files |
| `posts_per_index`, `posts_per_page` | `4`, `10` | Posts on the home page and per list page |
| `home_featured_posts` | `true` | The home page lists the featured posts apart (`featuredPosts`), above the recent ones (`recentPosts`); `false` leaves `featuredPosts` empty and lists every post in `recentPosts`, newest first |
| `scheduled_post_margin` | `15` | A post is listed once its `pubDatetime` is less than this many minutes away |
| `list_scheduled_posts` | env `B4CMS_LIST_SCHEDULED_POSTS`, `false` | List scheduled posts right away (a preview; drafts never) |
| `auto_import` | env `B4CMS_AUTO_IMPORT`, `false` | Let `ImportChangedContent` import changed files (local environment only) |
| `internal_hosts` | `[]` | Hosts whose links get no `rel="noopener"`; the host of `app.url` always counts |
| `route_name_prefix` | `b4cms.` | Prefix of every route name (`''` keeps `home`, `posts.index`, …) |
| `views` | `[]` | The host's overrides of the view names: a view key mapped to a view (`['home' => 'blog.start']`); a key left out uses its default, see [Renderer](#renderer). An unknown key throws `UnknownViewKeyException` |
| `renderer` | `b4CMS\Rendering\BladePageRenderer` | The `PageRenderer` that answers the pages; `b4CMS\Rendering\InertiaPageRenderer` for an Inertia host, see [Renderer](#renderer). A class that is no `PageRenderer` throws `InvalidRendererException` |
| `inertia_component_prefix` | `b4cms/` | Prefix of the Inertia page components the `InertiaPageRenderer` answers with |
| `fonts_path` | `null`: the fonts the package bundles | Directory with `IBMPlexMono-Bold.ttf` and `IBMPlexMono-Regular.ttf` for the Open Graph images (IBM Plex Mono, OFL) |

### Content files

Posts are `*.md` files directly in `posts_path`, pages are `*.md` files in `pages_path` and its sub-folders
(`help/blog.md` is served under `help/blog`). `b4cms:new-post "Title"` and `b4cms:new-page "Folder/Title"` scaffold a
draft. The front matter:

```markdown
---
title: "A post"                     # required
description: "For lists, feeds and the meta description." # required
pubDatetime: 2026-03-26T10:00:00Z   # required; a future date is listed once it is scheduled_post_margin away
slug: a-post                        # default: the file name, lower-cased (GitHub slugger)
modDatetime: 2026-04-01T08:00:00Z   # posts and pages: shows "Updated:"
draft: true                         # never published
toc: true                           # table of contents of the ## and ### headings ([TOC] places it)
featured: true                      # posts only: listed under "Featured" (see home_featured_posts)
tags: ["AI", "Backlog Management"]  # posts only; a tag's URL is its lodash kebab case
author: "Name"                      # posts only; default config author
ogImage: /images/blog/custom.png    # posts only; default: a generated image
canonicalURL: https://…             # posts only; default: the post URL
embed: true                         # pages only: no route, loaded into the host's own pages (see Embedded pages)
teaser: "Anything else"             # every other key is the host's own (see Front matter of the host)
---
```

Pages ignore the post-only keys, posts the page-only ones. A slug that clashes with a post, a page or a fixed route (or whose first folder is
one) fails the import, which then changes nothing. Bare YouTube URLs on a line of their own become a
`youtube-nocookie.com` player; links outside `internal_hosts` get `rel="noopener"`; images under `public/` get
`loading="lazy"` and their size.

### Routes

Every route is named `b4cms.route_name_prefix` + name, except the feeds, which keep spatie/laravel-feed's names
`feeds.<key>`. A host laid out like the blog registers everything with one call; this is the site's `routes/web.php`:

```php
app(ContentRoutes::class)->all([], ['archives' => [EnsureFeaturesAreActive::using(Archives::class)]]);
Route::permanentRedirect('astropaper-og.jpg', '/og.png')->name('og-image.legacy-site');
```

`all(array $except = [], array $middleware = [])` registers these keys in this order, `contents` last:

| Key | Routes | Names |
|---|---|---|
| `home` | `/` | `home` |
| `posts` | `/posts/{page?}` | `posts.index` |
| `tags` | `/tags`, `/tags/{tag}/{page?}` | `tags.index`, `tags.show` |
| `archives` | `/archives` | `archives` |
| `search` | `/search` | `search` |
| `feeds` | the host's `config/feed.php` (spatie/laravel-feed) | `feeds.<key>` |
| `sitemap` | `/sitemap-index.xml`, `/sitemap-0.xml` | `sitemap.index`, `sitemap.pages` |
| `robots` | `/robots.txt` | `robots` |
| `llms` | `/llms.txt` | `llms` |
| `og-images` | `/og.png`, `/{titleSlug}.png` | `og-image.site`, `og-image.post` |
| `contents` | `/{slug}` (nested) for posts and pages | `contents.show` |

`$except` lists keys to skip (every route of the key); `$middleware` maps a key to the host's middleware for every
route of that key. An unknown key in either array throws `UnknownRouteKeyException` (it lists the valid keys) before
anything is registered. The host's middleware always precedes b4CMS's cache middleware, so its answer (a feature
flag's 404, say) is never cached and never outlives a switch. `robots.txt` names the sitemap only when
`sitemap` is registered.

A host that wants other prefixes calls the per-feature methods itself, inside its own `prefix()` / `middleware()`
groups: `home()`, `posts()`, `tags()`, `archives(array $middleware = [])`, `search(array $middleware = [])`,
`feeds()`, `sitemap()`, `robots()`, `llms()`, `ogImages()` and `contents()` (or `postPages()` / `pages()`, never both
kinds), the `{slug}` route last in its group.

Every route carries spatie's `CacheResponse` middleware, so the response cache holds only the
routes b4CMS registers and never a private page of the host; `search()` carries `DoNotCacheResponse` instead. The
`$middleware` a host passes to `archives()` and `search()` precedes it, as on every other key.

A host with posts under `/blog` and pages at the root registers the two kinds apart, each last in its group (use
either `contents()` or `postPages()` / `pages()`, not both):

```php
Route::prefix('blog')->group(function (): void {
    $contentRoutes = app(ContentRoutes::class);

    $contentRoutes->posts();       // /blog/posts/{page?}
    $contentRoutes->postPages();   // /blog/{slug}          posts.show
});

app(ContentRoutes::class)->pages();   // /{slug} (nested)    pages.show — last of the root routes
```

Every post and page URL is built by `b4CMS\Services\ContentUrlService`: `contents.show` when registered, else
`posts.show` / `pages.show`; the URL of a kind without a route throws `MissingContentRouteException`, naming the
registration. `ReservedSlugService` derives the reserved first path segments from the routes registered below the
content route's prefix (at the root: every route but the content routes), so a page can never take `/posts` or
`/blog`; `b4cms:import` fails without changing anything on a clash. Slugs stay unique across posts and pages.

### Renderer

Each controller answers through `b4CMS\Contracts\PageRenderer::render(string $page, array $data): Response|Responsable`.
The page keys are `home`, `posts.index`, `tags.index`, `tags.show`, `archives`, `search`, `posts.show` and
`pages.show`; the data are the domain objects the page shows (models, paginators, collections, scalars). Feeds and
Open Graph images bypass the renderer.

The default `BladePageRenderer` answers `response()->view($name, $data)`, where `b4CMS\Services\ViewNameService`
resolves the page key to `$name`: the host's override in `b4cms.views`, else the default. The page keys default to the
host's own view of the same name (`home`, `posts.index`, `tags.index`, `tags.show`, `archives`, `search`,
`posts.show`, `pages.show`): the templates belong to the host, in its own `resources/views/` (`home.blade.php`,
`posts/show.blade.php`, …). The keys `sitemap.index`, `sitemap.pages`, `meta.robots` and `meta.llms` default to the
package's own `b4cms::` views (the `b4cms` view namespace holds only these XML and text defaults).

`SitemapController` and `MetaController` render those views directly through the response factory, not through the
`PageRenderer`: the answer is XML or text for every host (`application/xml; charset=UTF-8`,
`text/plain; charset=UTF-8`). The variables a view receives are a contract:

| View key | Variables |
|---|---|
| `sitemap.pages` | `pages`, `posts` (the listed ones), `lastPostsPage`, `tags`, `lastPagesOfTags` (last page number by tag slug) |
| `sitemap.index`, `meta.robots`, `meta.llms` | none |

The default `sitemap.pages` lists each fixed route that is registered (`home`, `posts.index`, `tags.index`,
`archives`, `search`) and every listed post, page and tag page; the default `meta.llms` lists the title, the description
and the listed posts. A host replaces any of them through `b4cms.views`.

`PageDataSerializer` turns the data into plain arrays — models become `PostResource` / `PageResource` /
`TagResource` (no Markdown source, no internal column; a tag's `url` is null when the host registers no `tags()`),
paginators their `data` and `meta`, collections lists; anything else throws `UnsupportedPageDataException`. The list
queries load the tags of their posts with them.

An Inertia host sets `'renderer' => b4CMS\Rendering\InertiaPageRenderer::class`. It answers a page key with the
Inertia page `inertia_component_prefix` + the key with its dots as slashes (`pages.show` → `b4cms/pages/show`) and the
serialized data as props. It needs `inertiajs/inertia-laravel` (v3), which b4CMS only suggests. Any other host (JSON,
…) implements `PageRenderer` with the serializer and names its class in `renderer`, or binds it in its own provider.

### Code blocks

A host renders the fenced code blocks of a label (```` ```mermaid ````, a callout, a list of pages) itself, with a
CommonMark renderer that implements `b4CMS\Contracts\FencedCodeRenderer` (CommonMark's `NodeRendererInterface`) and
is tagged `FencedCodeRenderer::TAG` in a service provider's `register()`. b4CMS adds every tagged renderer to its
CommonMark environment for `FencedCode`, before the highlighter, in the order they were tagged; the container builds
them, so they may inject anything. CommonMark asks a renderer for every fenced code block: it returns the HTML of a
block it renders, stored as it is, unescaped, and null for any other, which goes on to the next renderer and finally
to the highlighter. Where nothing renders the label (GitHub's file view) it stays a plain code block. A tagged service
that is no `FencedCodeRenderer` throws `InvalidTaggedServiceException`.

```php
$this->app->tag([App\Markdown\MermaidRenderer::class], FencedCodeRenderer::TAG);
```

The abstract `b4CMS\Rendering\AbstractFencedCodeRenderer` makes the check: it renders only the blocks whose first word
after the fence is its `$label`, through `renderBlock()`, and returns null for everything else. A renderer sets
`$label` to a string; one whose label is only known at runtime overrides `getLabel(): string` instead.

```php
final class MermaidRenderer extends AbstractFencedCodeRenderer
{
    protected string $label = 'mermaid';

    protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
    {
        return '<pre class="mermaid">' . e($node->getLiteral()) . '</pre>';
    }
}
```

A renderer that only fills a template extends `b4CMS\Rendering\ViewFencedCodeRenderer` instead: it returns a block's
Laravel view with its data from `getView()`, so Blade's `{{ }}` escapes the code like any value.

```php
final class MermaidRenderer extends ViewFencedCodeRenderer
{
    protected string $label = 'mermaid';

    protected function getView(FencedCode $node): View
    {
        return view('markdown.mermaid', ['code' => $node->getLiteral()]); // <pre class="mermaid">{{ $code }}</pre>
    }
}
```

The renderers run on the import, into the stored `html`: after every imported post and page is saved, so they may read
them (a list of pages shows their titles and descriptions), but not their `html`, which is rendered in the same step. A
changed renderer or page it reads shows after the next import.

### Embedded pages

A page with `embed: true` is content for one of the host's own pages — a section of a landing page, a teaser — not a
page of its own: it has no route (its slug answers 404), and the sitemap, the page lists and `findPublishedBySlug()`
leave it out. Its `draft` and `pubDatetime` apply as for every page, and its slug stays unique.

```php
$sections = $pageService->getEmbeddedPages(new EmbeddedPageQuery('start'));
```

`PageService::getEmbeddedPages()` returns the published embedded pages whose file lies in or below the query's folder
(relative to `pages_path`, without outer slashes), **ordered by their file names**: `start/01-occurrences.md` before
`start/02-webhooks.md`. A fixed `slug` in the front matter keeps a page's identity when a rename reorders it.

`PageResource` serializes an embedded page's `url` as null.

### Front matter of the host

b4CMS reserves the keys it reads (`ContentFileParser::RESERVED_KEYS`: `title`, `description`, `pubDatetime`, `slug`,
`modDatetime`, `draft`, `toc`, `embed`, `featured`, `tags`, `author`, `ogImage`, `canonicalURL`). Every other key of a
post or page is the host's own: the import stores it in the `front_matter` column (dates, at any depth, as ISO 8601
strings in UTC) and b4CMS never reads it. `PageResource` and `PostResource` serve it as `front_matter`, as stored.

Only the host knows what its keys mean, so it may shape them when a file is imported: a service that implements
`b4CMS\Contracts\FrontMatterTransformer` and is tagged `FrontMatterTransformer::TAG` in a service provider's
`register()`. `getKeys()` names the keys it shapes: it runs only on front matter that has one of them, or on every
front matter when the list is empty. `transform(array $frontMatter): array` gets the whole front matter (the file's,
or what the transformer tagged before it returned) and returns what is stored, which must encode as JSON. The
container builds the tagged transformers and hands them into `FrontMatterService`'s variadic constructor; a tagged
service that is no transformer fails with a `TypeError` when the service is built.
Every import parses every file, so a changed transformer reaches the stored front matter with the next import.

What depends on the request or on other content — a URL, whether a linked page is published — does not belong in the
stored front matter: the page or widget that renders the data resolves it, e.g. with `PageRepository` and
`ContentUrlService`.

```php
final class ExpandedPageTransformer implements FrontMatterTransformer
{
    public function getKeys(): array
    {
        return ['expandedPage'];
    }

    public function transform(array $frontMatter): array
    {
        ['expandedPage' => $slug, 'expandedPageLabel' => $label] = $frontMatter + ['expandedPageLabel' => null];
        unset($frontMatter['expandedPageLabel']);

        return [
            ...$frontMatter,
            'expandedPage' => is_string($slug) && is_string($label) ? ['slug' => $slug, 'label' => $label] : null,
        ];
    }
}

$this->app->tag([ExpandedPageTransformer::class], FrontMatterTransformer::TAG);
```

### Resources

`PageDataSerializer` builds the resources through `PageResourceFactory`, `PostResourceFactory` and
`TagResourceFactory`, which hand `ContentUrlService` (and the post's tag factory) into them; a host that serializes
posts or pages itself does the same: `$pageResourceFactory->make($page)` or `->collection($pages)`.

### Commands

| Command | Does |
|---|---|
| `b4cms:import [--posts-path=] [--pages-path=]` | Synchronizes the Markdown files into the database in one transaction; invalid files, duplicate or reserved slugs fail it before anything changes. Run it on every deploy. `cms:import` is a deprecated alias, a later version drops it. |
| `b4cms:publish-scheduled` | Empties the response cache when a scheduled post or page became visible since the last clear (or none was recorded). The provider schedules it every minute, so the host runs `schedule:run`. `cms:publish-scheduled` is a deprecated alias, a later version drops it. |
| `b4cms:new-post "Title" [--tags=a,b] [--date=] [--path=]` | Writes the draft of a post (`YYYY-MM-DD-title.md`, `draft: true`) and prints its path and URL |
| `b4cms:new-page "Folder/Title" [--path=]` | The same for a static page |

### Response cache

b4CMS clears the response cache of [spatie/laravel-responsecache](https://github.com/spatie/laravel-responsecache) (a
dependency of the package) and ships the profile that fills it. `ContentRoutes` puts the
`CacheResponse` middleware on every route it registers (the host adds none) and the host points its
`config/responsecache.php` at the profile:

```php
'cache_profile' => b4CMS\Http\CacheProfiles\CachePublicResponses::class,
```

`CachePublicResponses` caches the successful and client-error GET responses of type text, JSON, XML and `image/png`
without a query string (tracking parameters in `responsecache.ignored_query_parameters` do not count). A request with a
session is not cached, so a stateful host registers the b4CMS routes without the session middleware to get them
cached. Dropping the session middleware has consequences: an Inertia `HandleInertiaRequests::share()` that reads the
session must not run on these routes (or must tolerate no session), and the layout sees every visitor as a guest.
Laravel's skeleton also ships `public/robots.txt`, which the web server answers before the `robots` route: delete it or
register the routes with `robots` in `$except`. Set `RESPONSE_CACHE_ENABLED=false` to opt out.

The provider empties the cache on every `ContentImported` (`ClearResponseCache`, also after a failed import) and
every minute through `b4cms:publish-scheduled` when scheduled content became visible. `ResponseCacheService` records
the time of each clear in the default cache store (`response-cache.last-clear`) and dispatches
`b4CMS\Events\ResponseCacheCleared` (`CarbonImmutable $clearedAt`); a host empties what it built on top (a CDN, a
proxy) by listening to it:

```php
Event::listen(ResponseCacheCleared::class, PurgeCdn::class);
```

### Middleware

`ImportChangedContent` is not registered by the provider. A host that wants the local auto-import appends it in
`bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(ImportChangedContent::class);
})
```

It imports both directories when the name, modification time and size of their `*.md` files changed since the last
import, but only when `app()->isLocal()` **and** `b4cms.auto_import` is on; elsewhere it never reads the directories.
The fingerprint lives in the cache under `b4cms.content-fingerprint` (lock `b4cms.content-fingerprint.lock`).

## Architecture

```mermaid
flowchart LR
    Files[Markdown files<br/>posts_path · pages_path] -- b4cms:import --> Import[ContentImportService<br/>ContentFileParser · MarkdownRenderer]
    Local([local request]) -. ImportChangedContent .-> Import
    Import --> DB[(b4cms_contents · b4cms_tags · b4cms_post_tag)]
    Host[Host route file] -- ContentRoutes::all --> Cache{{CacheResponse<br/>response cache}}
    Cache -- miss --> Controllers[Controllers<br/>lean delegators]
    Import -- ContentImported --> Listener[ClearResponseCache] -- empties --> Cache
    Scheduler([b4cms:publish-scheduled<br/>every minute]) -- empties --> Cache
    Controllers --> Services[PostService · PageService · TagService<br/>ContentUrlService · OgImageService]
    Services --> Repos[PostRepository · PageRepository · TagRepository]
    Repos --> DB
    Controllers -- PageRenderer, b4cms.views --> Renderer{{BladePageRenderer<br/>or the host's renderer}}
    Renderer -. JSON hosts .-> Serializer[PageDataSerializer<br/>Resources]
```

The host's route file calls `ContentRoutes::all()`; every route passes the response cache (a hit answers without the
database, an import or scheduled content empties it); the controllers delegate to services, the services to repositories, and the
page leaves through the `PageRenderer`. The layers (`Commands`/`Controllers`/`Middleware` → `Services` →
`Repositories` → `Models`, plus `Routing` and `Rendering`) are enforced by `deptrac.yaml`. Patterns
and boundaries are those of a lean-delegator Laravel app: controllers, commands and middleware wire, services
decide, repositories query.

## Development

Prerequisites: PHP 8.5 with `gd` and `intl`, Composer 2 (Laravel Herd's PHP works). The package runs on Orchestra
Testbench; nothing needs a served site or a database server (in-memory SQLite).

```bash
git clone git@github.com:b3nl/b4CMS.git && cd b4CMS
composer install
composer fix      # phpcbf + pint + rector + phpstan baseline
composer test     # PHPMD, PHPCS, Pint, Rector, deptrac, PHPStan (max), PHPUnit with coverage, Infection (MSI 100)
```

The tests are PHPUnit classes on Testbench (`tests/Unit`, `tests/Feature`); `b4CMS\Tests\Concerns\WritesPostFiles`
writes temporary content directories. Every PHP file declares `strict_types`, class members are sorted alphabetically,
and the gate's warnings fail it like errors.

## Development flow

Branch → TDD → `composer fix` and `composer test` → pull request → CI (`.github/workflows/tests.yml`, the same gate)
→ merge to `main`. A host that follows `dev-main` picks the change up with `composer update b3nl/b4cms`; a host on a
release waits for the next tag.

Releases are SemVer git tags (`0.1.0`, …) — `composer.json` carries no `version`. In 0.x a change of a public contract
(above) bumps MINOR, a fix PATCH. There is no CHANGELOG yet.

## Environment variables

| Name | Purpose | Default |
|---|---|---|
| `B4CMS_LIST_SCHEDULED_POSTS` | Sets `b4cms.list_scheduled_posts`: list posts with a future `pubDatetime` right away | `false` |
| `B4CMS_AUTO_IMPORT` | Sets `b4cms.auto_import`: the local import of changed files by `ImportChangedContent` | `false` |

Both are read in the published config; the site's own `config/b4cms.php` turns the first on in `APP_ENV=local` and the
second on there unless `B4CMS_AUTO_IMPORT` says otherwise. Everything else is configuration, not environment.

## Deployment

None of its own: the package ships inside the host that installs it. A host runs `composer install` and then
`php artisan b4cms:import` on every deploy (and `migrate` after publishing new migrations).
