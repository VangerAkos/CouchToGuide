<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Language;
use App\Services\GuideMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Match me with a guide": a short quiz that ends with the best fitting guide. */
class MatchController extends Controller
{
    public function __invoke(Request $request, GuideMatcher $matcher): View
    {
        $raw = array_filter($request->query(), 'is_string');
        if (isset($raw['city'])) {
            $raw['city'] = mb_substr(trim($raw['city']), 0, 100);
        }

        // valid() keeps only the answers that passed, so a bad value counts as "not answered".
        $input = Validator::make($raw, [
            'city' => ['nullable', 'string', 'max:100'],
            'interest' => ['nullable', 'integer', Rule::exists('specializations', 'id')],
            'language' => ['nullable', 'string', Rule::exists('languages', 'code')],
            'budget' => ['nullable', Rule::in(GuideMatcher::BUDGETS)],
            'guests' => ['nullable', Rule::in(GuideMatcher::GROUPS)],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'priority' => ['nullable', Rule::in(GuideMatcher::PRIORITIES)],
        ])->valid();

        $answers = [
            'city' => (string) ($input['city'] ?? ''),
            'interest' => (string) ($input['interest'] ?? ''),
            'language' => (string) ($input['language'] ?? ''),
            'budget' => (string) ($input['budget'] ?? ''),
            'guests' => (string) ($input['guests'] ?? ''),
            'date' => (string) ($input['date'] ?? ''),
            'priority' => (string) ($input['priority'] ?? 'rating'),
        ];

        $showResults = $request->query('go') !== null && $request->query('edit') === null;
        $matches = $showResults ? $matcher->match($answers) : collect();

        // An exact slug (old links) is shown as the city's name in the box.
        $cityName = $answers['city'] !== '' ? City::where('slug', $answers['city'])->value('name') : null;

        return view('pages.match', [
            'answers' => ['city' => $cityName ?? $answers['city']] + $answers,
            'answered' => count(array_filter(array_diff_key($answers, ['priority' => 1]), fn ($v) => $v !== '')),
            'showResults' => $showResults,
            'best' => $matches->first(),
            'others' => $matches->slice(1)->values(),
            'cities' => City::orderBy('name')->get(['id', 'name', 'country', 'slug']),
            'specializations' => DB::table('specializations')->orderBy('name')->get(['id', 'name', 'description']),
            'languages' => Language::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
}
