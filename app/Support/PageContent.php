<?php

namespace App\Support;

use App\Models\SitePage;

class PageContent
{
    private array $pages = [];

    public static function get(string $page, string $key): string
    {
        return app(self::class)->value($page, $key);
    }

    public function value(string $page, string $key): string
    {
        if (! array_key_exists($page, $this->pages)) {
            $this->pages[$page] = SitePage::published()->where('slug', $page)->value('content') ?? [];
            if (is_string($this->pages[$page])) {
                $this->pages[$page] = json_decode($this->pages[$page], true) ?? [];
            }
        }

        return (string) ($this->pages[$page][$key] ?? config('page_content.'.$page.'.'.$key.'.default', ''));
    }

    public function preview(SitePage $page): void
    {
        $this->pages[$page->slug] = $page->content ?? [];
        $this->applyImages($page->slug);
    }

    public function applyImages(?string $only = null): void
    {
        foreach (config('page_content') as $slug => $fields) {
            if ($only && $slug !== $only) {
                continue;
            }foreach ($fields as $key => $definition) {
                if (isset($definition['config'])) {
                    config(['grei.images.'.$definition['config'] => $this->value($slug, $key)]);
                }
            }
        }
    }

    public static function safeTitle(?string $title): string
    {
        return nl2br(e(str_replace(['<br>', '<br/>', '<br />'], "\n", $title ?? '')));
    }
}
