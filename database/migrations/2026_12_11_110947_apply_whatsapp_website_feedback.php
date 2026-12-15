<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $replacements = [
            'Sell, let or place with GREI' => 'Sell & Rent',
            'Selling, letting, or placing your home into GREI Stays? Book a valuation and an advisor will visit, assess and advise on the best route.' => 'Whether you’re looking to sell or lease your property, our team is here to guide you through the process.',
            'Location, size and whether you want to sell, let or host stays.' => 'Tell us about your property, its location and whether you’re looking to sell or lease.',
            'An advisor assesses the property and the market around it.' => 'Our team reviews your submission and arranges an assessment to discuss pricing, market conditions and the next steps.',
            'Photography, styling and private buyers or guests, handled for you.' => 'Once agreed, we prepare your property for listing and coordinate marketing and enquiries in line with your objectives.',
        ];
        DB::table('site_pages')->orderBy('id')->each(function (object $page) use ($replacements): void {
            $content = json_decode($page->content, true, flags: JSON_THROW_ON_ERROR);
            $draft = $page->draft_data ? json_decode($page->draft_data, true, flags: JSON_THROW_ON_ERROR) : null;
            $before = [$content, $draft];
            $update = static function (mixed &$value) use ($page, $replacements): void {
                if (is_string($value)) {
                    $value = str_replace('within one working day', 'within 24–48 business hours', $value);
                    if ($page->slug === 'book') {
                        $value = $replacements[$value] ?? $value;
                    }
                }
            };
            array_walk_recursive($content, $update);
            if (is_array($draft['content'] ?? null)) {
                array_walk_recursive($draft['content'], $update);
            }
            if ([$content, $draft] !== $before) {
                DB::table('site_pages')->where('id', $page->id)->update(['content' => json_encode($content, JSON_THROW_ON_ERROR), 'draft_data' => $draft === null ? null : json_encode($draft, JSON_THROW_ON_ERROR), 'lock_version' => $page->lock_version + 1, 'updated_at' => now()]);
            }
        });
        $row = DB::table('site_settings')->where('id', 1)->first();
        if ($row) {
            $settings = json_decode($row->data, true, flags: JSON_THROW_ON_ERROR);
            $before = $settings;
            foreach (['socials.group' => 'https://www.instagram.com/grei_group/', 'socials.design' => 'https://www.instagram.com/grei_design/'] as $key => $url) {
                if (array_key_exists($key, $settings) && empty($settings[$key])) {
                    $settings[$key] = $url;
                }
            }
            if ($settings !== $before) {
                DB::table('site_settings')->where('id', 1)->update(['data' => json_encode($settings, JSON_THROW_ON_ERROR), 'lock_version' => $row->lock_version + 1, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Content corrections remain in place to preserve subsequent owner edits.
    }
};
