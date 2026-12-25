<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\EventLog;
use App\Models\Setting;
use App\Services\UploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.index', ['settings' => Setting::values()]);
    }

    public function update(Request $request, UploadService $uploads): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:100'],
            'company_address' => ['nullable', 'string', 'max:300'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_logo' => UploadService::IMAGE,
            'tax_rate' => ['required', 'numeric', 'between:0,100'],
            'locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))],
            'printer_width' => ['required', 'in:32,48'],
        ]);
        $data['company_logo'] = $uploads->store($request->file('company_logo'), 'branding', Setting::read('company_logo'));
        $data['pos_tax_enabled'] = $request->boolean('pos_tax_enabled') ? '1' : '0';

        foreach ($data as $key => $value) {
            Setting::write($key, $value);
        }

        EventLog::record('info', 'update', 'Pengaturan aplikasi diubah');

        return back()->with('success', __('Pengaturan disimpan.'));
    }
}
