{{--
    Guide workspace. All content comes from the database.
    There is no dedicated controller/route yet, so the queries live here and each tab
    is switched with ?tab=… on the existing /dashboard route.
    When a GuideDashboardController is added, these PHP blocks can move into it 1:1.
--}}
@extends('layouts.guide')

@php
    $db = app('db');
    $user = auth()->user();
    $now = now();
    $todayStr = $now->toDateString();

    $guide = $db->table('guide_data')
        ->leftJoin('cities', 'cities.id', '=', 'guide_data.city_id')
        ->leftJoin('specializations', 'specializations.id', '=', 'guide_data.specialization_id')
        ->where('guide_data.user_id', $user->id)
        ->select(
            'guide_data.*',
            'cities.name as city_name',
            'cities.country as city_country',
            'specializations.name as specialization_name',
        )
        ->first();

    $tabs = [
        'overview' => ['label' => 'Overview', 'icon' => 'layout-grid'],
        'bookings' => ['label' => 'Bookings', 'icon' => 'calendar'],
        'calendar' => ['label' => 'Calendar & Availability', 'icon' => 'clock'],
        'tours' => ['label' => 'My Tours', 'icon' => 'map-pin'],
        'earnings' => ['label' => 'Earnings & Payouts', 'icon' => 'wallet'],
        'reviews' => ['label' => 'Reviews', 'icon' => 'star'],
        'messages' => ['label' => 'Messages', 'icon' => 'message-square'],
        'profile' => ['label' => 'Profile & Verification', 'icon' => 'user-check'],
        'settings' => ['label' => 'Settings', 'icon' => 'settings'],
    ];

    $requestedTab = request()->query('tab');
    $tab = is_string($requestedTab) && array_key_exists($requestedTab, $tabs) ? $requestedTab : 'overview';

    $tabUrl = fn (string $name, array $params = []) => route('dashboard', $name === 'overview' && $params === [] ? [] : array_merge(['tab' => $name], $params));

    $currency = $db->table('settings')->where('key', 'default_currency')->value('value') ?: 'EUR';

    $money = function ($amount, ?string $code = null) use ($currency): string {
        $code = strtoupper($code ?: $currency);
        $symbols = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'HUF' => 'Ft ', 'RSD' => 'RSD '];
        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;

        return ($symbols[$code] ?? $code.' ').number_format($amount, $decimals);
    };

    $hhmm = fn (?string $time) => $time ? substr($time, 0, 5) : '';

    // Bookings of this guide with everything a row needs (traveler + tour/event title).
    $bookingsQuery = fn () => $db->table('bookings')
        ->join('users as travelers', 'travelers.id', '=', 'bookings.traveler_id')
        ->leftJoin('tours', 'tours.id', '=', 'bookings.tour_id')
        ->leftJoin('venues_events', 'venues_events.id', '=', 'bookings.venue_event_id')
        ->where('bookings.guide_id', $guide?->id)
        ->select(
            'bookings.*',
            'travelers.name as traveler_name',
            'travelers.email as traveler_email',
            'travelers.avatar_url as traveler_avatar',
            'tours.title as tour_title',
            'venues_events.name as venue_event_name',
        );

    $notifications = $db->table('notifications')
        ->where('user_id', $user->id)
        ->orderByDesc('created_at')
        ->limit(6)
        ->get();

    $unreadCount = $db->table('notifications')
        ->where('user_id', $user->id)
        ->whereNull('read_at')
        ->count();

    $title = $tabs[$tab]['label'];
@endphp

@section('content')
    @if ($guide)
        @include('guide.tabs.'.$tab)
    @else
        @include('guide.partials.no-profile')
    @endif
@endsection
