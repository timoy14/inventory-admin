<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(Settings $settings): Response
    {
        return Inertia::render('admin/settings/Index', [
            'values' => $settings->all(),
        ]);
    }

    public function update(SettingsRequest $request, Settings $settings): RedirectResponse
    {
        $settings->set($request->validated());

        return back()->with('success', 'Settings saved.');
    }
}
