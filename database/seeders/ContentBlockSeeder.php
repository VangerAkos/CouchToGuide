<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $blocks = [
            ['key' => 'home_hero', 'title' => 'Discover cities with local guides',
             'text' => 'Book private tours with people who actually live there.',
             'image_url' => 'https://picsum.photos/seed/hero/1600/700', 'link' => '/tours', 'is_active' => true],
            ['key' => 'home_featured_cities', 'title' => 'Featured cities',
             'text' => 'Our most popular destinations this season.',
             'image_url' => null, 'link' => '/cities', 'is_active' => true],
            ['key' => 'home_become_guide', 'title' => 'Become a guide',
             'text' => 'Share your city and earn money doing it.',
             'image_url' => 'https://picsum.photos/seed/become-guide/800/500', 'link' => '/become-a-guide', 'is_active' => true],
            ['key' => 'home_winter_promo', 'title' => 'Winter markets are open',
             'text' => 'Christmas market tours in every featured city.',
             'image_url' => 'https://picsum.photos/seed/winter/800/500', 'link' => '/events', 'is_active' => false], // inactive, to test filtering
        ];

        foreach ($blocks as $block) {
            DB::table('content_blocks')->updateOrInsert(
                ['key' => $block['key']],
                array_merge($block, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
