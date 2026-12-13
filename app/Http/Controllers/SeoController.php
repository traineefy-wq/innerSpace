<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/** /sitemap.xml and /robots.txt. Only public, indexable pages are listed. */
class SeoController extends Controller
{
    /** @return array<int, string> absolute URLs */
    public static function urls(): array
    {
        $paths = ['/', '/topics', '/exercises', '/helplines', '/safety', '/help', '/privacy', '/terms', '/refund', '/disclaimer'];
        foreach (array_keys(ContentController::topics()) as $slug) {
            $paths[] = "/topics/{$slug}";
        }
        foreach (array_keys(config('innerspace.exercises')) as $slug) {
            $paths[] = "/exercises/{$slug}";
        }

        return array_map(fn ($p) => url($p), $paths);
    }

    public function sitemap(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (self::urls() as $loc) {
            $xml .= '  <url><loc>'.e($loc).'</loc></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /api/',
            'Disallow: /admin',
            'Disallow: /auth',
            'Disallow: /dashboard',
            'Disallow: /mood',
            'Disallow: /pricing',
            'Disallow: /session/',
            'Disallow: /summary/',
            'Disallow: /history',
            'Disallow: /insights',
            'Disallow: /journal',
            'Disallow: /settings',
            'Disallow: /reminders/',
            'Disallow: /webhooks/',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
