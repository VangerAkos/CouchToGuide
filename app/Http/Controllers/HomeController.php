<?php

namespace App\Http\Controllers;

use App\Data\DemoData;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $guides = collect(DemoData::guides());

        return view('pages.home', [
            'cities' => DemoData::cities(),
            'eventsVenues' => DemoData::eventsVenues(),
            'featuredGuides' => $guides->where('verified', true)->take(6)->values()->all(),
            'guideTotal' => $guides->count(),
            'reviews' => collect(DemoData::reviews())
                ->map(fn (array $review) => $review + ['guide' => $guides->firstWhere('id', $review['guide_id'])])
                ->all(),
        ]);
    }
}
