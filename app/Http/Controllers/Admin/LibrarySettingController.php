<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibrarySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LibrarySettingController extends Controller
{
    public function edit(): Response
    {
        $settings = LibrarySetting::current();

        return Inertia::render('admin/Settings/Index', [
            'settings' => [
                'borrowing_period_days' => $settings->borrowing_period_days,
                'max_active_borrowings' => $settings->max_active_borrowings,
                'fine_rate_per_working_day' => (float) $settings->fine_rate_per_working_day,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'borrowing_period_days' => ['required', 'integer', 'between:1,30'],
            'max_active_borrowings' => ['required', 'integer', 'between:1,20'],
            'fine_rate_per_working_day' => ['required', 'numeric', 'between:0,10000'],
        ]);

        LibrarySetting::current()->update($validated);

        return to_route('admin.settings.edit')->with('success', 'Library settings updated.');
    }
}
