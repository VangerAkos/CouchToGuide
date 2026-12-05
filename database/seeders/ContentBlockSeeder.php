<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $blocks = [
            ['key' => 'home_hero', 'title' => 'Meet the Balkans with a local guide',
             'text' => 'Book in-person tours with people who live in Belgrade, Sarajevo, Dubrovnik, Ohrid and more.',
             'image_url' => 'https://picsum.photos/seed/hero/1600/700', 'link' => '/search', 'is_active' => true],
            ['key' => 'home_featured_cities', 'title' => 'Featured Balkan cities',
             'text' => 'From Adriatic old towns to lakeside Ohrid, our most popular destinations this season.',
             'image_url' => null, 'link' => '/search', 'is_active' => true],
            ['key' => 'home_become_guide', 'title' => 'Become a local guide',
             'text' => 'Know your city well? Show travellers your Balkan hometown in person and earn from it.',
             'image_url' => 'https://picsum.photos/seed/become-guide/800/500', 'link' => '/become-a-guide', 'is_active' => true],
            ['key' => 'home_winter_promo', 'title' => 'Winter markets are open',
             'text' => 'Explore Christmas markets and winter events with a local guide in Zagreb, Sofia and beyond.',
             'image_url' => 'https://picsum.photos/seed/winter/800/500', 'link' => '/search?type=events', 'is_active' => false], // inactive, to test filtering
        ];

        foreach ($blocks as $block) {
            DB::table('content_blocks')->updateOrInsert(
                ['key' => $block['key']],
                array_merge($block, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
