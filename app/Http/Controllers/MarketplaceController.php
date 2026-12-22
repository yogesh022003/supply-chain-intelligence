<?php

namespace App\Http\Controllers;

use App\Models\Marketplace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketplaceController extends Controller
{
    public function index(Marketplace $marketplace): View
    {
        return view('marketplace.index', [
            'screen' => 'marketplace.index', 'scenarioQuery' => [], 'selectedRun' => null, 'scenario' => null,
            'catalog' => $marketplace->suppliers(),
            'submissionKey' => (string) Str::uuid(),
            'today' => CarbonImmutable::today()->toDateString(),
        ]);
    }

    public function store(Request $request, Marketplace $marketplace): RedirectResponse
    {
        $catalog = $marketplace->suppliers();
        $input = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'supplier' => ['required', 'string', Rule::in($catalog->keys()->all())],
            'quantity' => ['required', 'integer', 'between:1,100000'],
            'delivery_deadline' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'mode' => ['required', Rule::in(['once', 'recurring'])],
            'interval_days' => ['exclude_unless:mode,recurring', 'required', 'integer', 'between:1,365'],
            'end_date' => [
                'exclude_unless:mode,recurring', 'bail', 'required', 'date_format:Y-m-d',
                'after_or_equal:delivery_deadline',
            ],
        ]);

        if ($input['mode'] === 'recurring' && CarbonImmutable::parse($input['delivery_deadline'])
            ->diffInDays(CarbonImmutable::parse($input['end_date'])) > 365) {
            return back()->withErrors(['end_date' => 'Choose an end date within 365 days of the first deadline.'])->withInput();
        }

        $result = $marketplace->place($input, $catalog[$input['supplier']]);

        return redirect()->route('marketplace.index')->with('purchaseSaved', $result);
    }
}
