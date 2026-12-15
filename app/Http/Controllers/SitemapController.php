<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Property;
use App\Models\Stay;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = array_map(fn (string $route): string => route($route), ['home', 'about', 'contact', 'book', 'real-estate.index', 'interiors.index', 'stays.index', 'sell-rent', 'stays.list-property']);
        foreach ([Property::class => 'real-estate.show', Project::class => 'interiors.show', Stay::class => 'stays.show'] as $class => $route) {
            foreach ($class::published()->select(['id', 'slug'])->cursor() as $record) {
                $urls[] = route($route, $record);
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
