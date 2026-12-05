<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    private const PAGES = ['about', 'safety', 'help', 'contact', 'terms', 'privacy'];

    public function show(string $page): View
    {
        abort_unless(in_array($page, self::PAGES, true), 404);

        $block = DB::table('content_blocks')
            ->where('key', 'page_'.$page)
            ->where('is_active', true)
            ->first();

        abort_if($block === null, 404);

        return view('pages.static', [
            'block' => $block,
            'page' => $page,
            'supportEmail' => DB::table('settings')->where('key', 'support_email')->value('value'),
        ]);
    }
}
