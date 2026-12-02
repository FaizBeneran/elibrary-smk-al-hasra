<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibrarySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LibrarySettingController extends Controller
{
    public function edit(): View
    {
        $settings = LibrarySetting::current();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'max_active_loans_per_student' => ['required', 'integer', 'min:1', 'max:255'],
            'default_loan_duration_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        DB::transaction(function () use ($validated) {
            $settings = LibrarySetting::query()
                ->whereKey(1)
                ->lockForUpdate()
                ->firstOrFail();

            $settings->update($validated);
        });

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan perpustakaan berhasil diperbarui.');
    }
}
