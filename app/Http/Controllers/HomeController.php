<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\ContentBlock;
use App\Models\GuideData;
use App\Models\Review;
use App\Models\VenueEvent;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.home', [
            'cities' => City::where('is_featured', true)
                ->withCount('guides')
                ->withMin('guides', 'price_per_hour')
                ->orderBy('name')
                ->get(),

            // Every city, for the search bar (the cards above show featured ones only).
            'allCities' => City::orderBy('name')->get(['id', 'name', 'country', 'slug']),

            'cityCount' => City::count(),

            'venuesEvents' => VenueEvent::where('is_featured', true)
                ->with('city')
                ->withCount('tours')
                ->withMin('tours', 'price_per_hour')
                ->orderByRaw('start_date IS NULL, start_date')
                ->take(8)
                ->get(),

            'featuredGuides' => GuideData::where('verified', true)
                ->where('is_active', true)
                ->with(['user', 'city', 'languages'])
                ->orderByDesc('rating_avg')
                ->take(6)
                ->get(),

            'guideTotal' => GuideData::where('is_active', true)->count(),

            'reviews' => Review::where('status', 'visible')
                ->with(['traveler', 'guide.user'])
                ->latest()
                ->take(4)
                ->get(),

            'contentBlocks' => ContentBlock::where('is_active', true)
                ->get()
                ->keyBy('key'),
        ]);
    }
}
