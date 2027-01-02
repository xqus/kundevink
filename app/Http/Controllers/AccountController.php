<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Stats\Chart;
use App\Stats\Dimension;
use App\Support\Period;
use App\Support\ViewChoices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** What belongs to the one signed in. The company they are with is in CompanyController. */
class AccountController extends Controller
{
    public function edit(): View
    {
        return view('account');
    }

    public function name(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['name' => 'required|string|max:100']));

        return back()->with('status', 'Lagret.');
    }

    public function theme(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['theme' => 'required|in:light,dark']));

        return back();
    }

    public function weekdays(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['match_weekdays' => 'required|boolean']));

        return back();
    }

    /** Keeps what was just picked on a page with numbers, for next time. */
    public function view(Request $request): Response
    {
        $choices = $request->validate([
            'period' => ['string', Rule::in(array_keys(Period::PRESETS))],
            'from' => 'required_with:to|date_format:Y-m-d',
            'to' => 'required_with:from|date_format:Y-m-d',
            'step' => ['nullable', 'string', Rule::in(array_keys(Period::STEPS))],
            'compare' => ['string', Rule::in(array_keys(Period::COMPARISONS))],
            'metric' => ['string', Rule::in(array_keys(Chart::METRICS))],
            'style' => 'string|in:line,bars',
            'tabs' => 'array|max:50',
            'tabs.*' => ['string', Rule::in(array_merge(...Dimension::PANELS))],
        ]);
        DB::transaction(function () use ($request, $choices) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $user->update(['view_choices' => ViewChoices::merge($user->view_choices ?? [], $choices)]);
        });

        return response()->noContent();
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'string', Password::default()],
        ]);
        $request->user()->update(['password' => $data['password']]);
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();

        return back()->with('status', 'Passordet er byttet.');
    }
}
