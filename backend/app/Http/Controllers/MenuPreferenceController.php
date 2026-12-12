<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Support\MenuPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuPreferenceController extends Controller
{
    public function edit(Request $request): View
    {
        abort_if($request->session()->has('demo_preview'), 403);

        return view('account.menu', ['allowed' => MenuPreferences::allowed($request->user())]);
    }

    public function update(Request $request, Audit $audit): RedirectResponse
    {
        abort_if($request->session()->has('demo_preview'), 403);

        $allowed = MenuPreferences::allowed($request->user());
        $data = $request->validate([
            'sections' => ['sometimes', 'array', 'max:20'],
            'sections.*' => ['string', 'distinct', Rule::in($allowed)],
        ]);
        $request->user()->update(['menu_preferences' => array_values($data['sections'] ?? [])]);
        $audit->record('menu.updated', $request->user(), $request->user()->company_id, ['count' => count($data['sections'] ?? [])]);

        return redirect()->route('account.menu.edit')->with('status', __('Menú actualizado.'));
    }
}
