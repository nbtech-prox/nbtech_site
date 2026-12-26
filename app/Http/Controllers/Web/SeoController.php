<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Repositories\ServiceRepository;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ]);

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(ServiceRepository $services): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => route('services.index'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('portfolio.index'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('contact.index'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('budget.index'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('legal.privacy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => route('legal.cookies'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => route('legal.terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        foreach ($services->allOrdered() as $service) {
            $urls[] = [
                'loc' => route('services.show', $service),
                'lastmod' => $service->updated_at?->toAtomString(),
                'priority' => '0.8',
                'changefreq' => 'monthly',
            ];
        }

        foreach (Project::query()->published()->latest('updated_at')->get() as $project) {
            $urls[] = [
                'loc' => route('portfolio.show', $project),
                'lastmod' => $project->updated_at?->toAtomString(),
                'priority' => '0.7',
                'changefreq' => 'monthly',
            ];
        }

        return response()
            ->view('web.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
