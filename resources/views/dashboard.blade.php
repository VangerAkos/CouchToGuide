{{--
    /dashboard is served by Route::view('dashboard', 'dashboard') in routes/web.php.
    Admins (users.role = 2) get the admin workspace, guides (role = 1) the guide
    workspace, and travelers a placeholder until their own dashboard exists.
--}}
@php
    $role = (int) (auth()->user()?->role);

    $view = match ($role) {
        \App\Models\User::ROLE_ADMIN => 'admin.dashboard',
        \App\Models\User::ROLE_GUIDE => 'guide.dashboard',
        default => 'account.placeholder',
    };
@endphp

@include($view)
