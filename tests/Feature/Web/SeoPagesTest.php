<?php

namespace Tests\Feature\Web;

use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_points_to_sitemap_and_blocks_admin(): void
    {
        $response = $this->get(route('robots'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('Disallow: /admin', false);
        $response->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_sitemap_lists_public_pages_services_and_published_projects(): void
    {
        $service = Service::factory()->create(['slug' => 'websites-premium', 'title' => 'Websites Premium']);
        $published = Project::factory()->create(['slug' => 'projeto-publicado', 'published' => true]);
        $draft = Project::factory()->create(['slug' => 'projeto-rascunho', 'published' => false]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee(route('services.show', $service), false);
        $response->assertSee(route('portfolio.show', $published), false);
        $response->assertDontSee(route('portfolio.show', $draft), false);
    }

    public function test_home_page_has_open_graph_image_and_site_name(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('property="og:image"', false);
        $response->assertSee('property="og:site_name"', false);
        $response->assertSee('name="twitter:image"', false);
    }

    public function test_project_page_does_not_duplicate_brand_in_title_and_uses_og_image(): void
    {
        $project = Project::factory()->create([
            'title' => 'Projeto SEO',
            'slug' => 'projeto-seo',
            'published' => true,
            'meta_title' => 'Projeto SEO | NBTech',
            'meta_description' => 'Descrição SEO do projeto.',
        ]);

        $response = $this->get(route('portfolio.show', $project));

        $response->assertOk();
        $response->assertSee('<title>Projeto SEO | NBTech</title>', false);
        $response->assertDontSee('Projeto SEO | NBTech | NBTech', false);
        $response->assertSee('property="og:image"', false);
    }

    public function test_paginated_portfolio_canonical_keeps_page_number(): void
    {
        Project::factory()->count(10)->create(['published' => true]);

        $response = $this->get(route('portfolio.index', ['page' => 2]));

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.route('portfolio.index').'?page=2">', false);
    }
}
