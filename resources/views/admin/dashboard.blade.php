{{--
    Admin workspace. All content comes from the database; tabs switch with ?tab=…
    on the /dashboard route. Saving goes through Admin\AdminDashboardController.
--}}
@extends('layouts.admin')

@php
    $db = app('db');
    $user = auth()->user();
    $now = now();
    $todayStr = $now->toDateString();
    $isSuper = $user->admin_role === 'super_admin';

    // Which team roles may open each tab: the same rules AdminDashboardController applies to the
    // actions on that tab. super_admin sees everything; an admin without a team role only sees Overview.
    $allTabs = [
        'overview' => ['label' => 'Overview', 'icon' => 'layout-grid', 'roles' => ['moderator', 'support']],
        'applications' => ['label' => 'Guide Applications', 'icon' => 'user-check', 'roles' => ['moderator']],
        'travelers' => ['label' => 'Travelers', 'icon' => 'users', 'roles' => ['moderator', 'support']],
        'bookings' => ['label' => 'Bookings', 'icon' => 'calendar', 'roles' => ['support']],
        'cities' => ['label' => 'Cities', 'icon' => 'building', 'roles' => ['moderator']],
        'venues' => ['label' => 'Events & Venues', 'icon' => 'compass', 'roles' => ['moderator']],
        'payments' => ['label' => 'Payments & Payouts', 'icon' => 'wallet', 'roles' => ['support']],
        'reviews' => ['label' => 'Reviews & Reports', 'icon' => 'flag', 'roles' => ['moderator']],
        'tickets' => ['label' => 'Support Tickets', 'icon' => 'life-buoy', 'roles' => ['moderator', 'support']],
        'content' => ['label' => 'Content', 'icon' => 'file-text', 'roles' => ['moderator']],
        'settings' => ['label' => 'Settings & Roles', 'icon' => 'settings', 'roles' => []],
    ];

    $tabs = array_filter(
        $allTabs,
        fn (array $item, string $key) => $isSuper || $key === 'overview' || in_array($user->admin_role, $item['roles'], true),
        ARRAY_FILTER_USE_BOTH,
    );

    $requestedTab = request()->query('tab');
    $tab = is_string($requestedTab) && array_key_exists($requestedTab, $tabs) ? $requestedTab : 'overview';

    $tabUrl = fn (string $name, array $params = []) => route('dashboard', $name === 'overview' && $params === [] ? [] : array_merge(['tab' => $name], $params));

    $currency = $db->table('settings')->where('key', 'default_currency')->value('value') ?: 'EUR';
    $commissionRate = (float) ($db->table('settings')->where('key', 'commission_rate')->value('value') ?? 0);

    $money = function ($amount, ?string $code = null) use ($currency): string {
        $code = strtoupper($code ?: $currency);
        $symbols = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'HUF' => 'Ft ', 'RSD' => 'RSD '];
        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;

        return ($symbols[$code] ?? $code.' ').number_format($amount, $decimals);
    };

    $hhmm = fn (?string $time) => $time ? substr($time, 0, 5) : '';

    // PostgreSQL's LIKE is case-sensitive; use this operator for every search box.
    $likeOp = $db->connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

    $searchParam = request()->query('q');
    $search = is_string($searchParam) ? trim($searchParam) : '';

    $notifications = $db->table('notifications')->where('user_id', $user->id)->orderByDesc('created_at')->limit(6)->get();
    $unreadCount = $db->table('notifications')->where('user_id', $user->id)->whereNull('read_at')->count();

    $title = $tabs[$tab]['label'];
@endphp

@section('content')
    @include('admin.tabs.'.$tab)
@endsection
