<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Rendering;

use b4CMS\Database\Factories\PageFactory;
use b4CMS\Rendering\InertiaPageRenderer;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

final class InertiaPageRendererTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    /**
     * Answers the page as an Inertia visit would request it: the page object as JSON.
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @param string $page
     * @param mixed[] $data
     *
     * @return TestResponse<Response>
     */
    private function renderVisit(string $page, array $data): TestResponse
    {
        $request = Request::create('/', 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);

        return TestResponse::fromBaseResponse(
            app(InertiaPageRenderer::class)->render($page, $data)->toResponse($request),
        );
    }

    public function testTheDataBecomeTheSerializedProps(): void
    {
        $this->registerFixedRoutes();
        $page = PageFactory::new()->createOne();

        $this->renderVisit('pages.show', ['page' => $page, 'term' => 'uptime'])
            ->assertJsonPath('props.page.slug', $page->slug)
            ->assertJsonPath('props.page.html', $page->html)
            ->assertJsonPath('props.term', 'uptime')
            ->assertJsonMissingPath('props.page.body');
    }

    public function testThePageKeyBecomesTheComponentBelowTheConfiguredPrefix(): void
    {
        $this->renderVisit('posts.index', [])->assertJsonPath('component', 'b4cms/posts/index');

        config(['b4cms.inertia_component_prefix' => 'content/']);

        $this->renderVisit('pages.show', [])->assertJsonPath('component', 'content/pages/show');
    }
}
