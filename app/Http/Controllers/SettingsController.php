<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function __construct(
        private AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            'systemSettings' => [
                'departure_delay_threshold_minutes' => (int) AppSetting::getValue(
                    'departure_delay_threshold_minutes',
                    config('cargotrace.departure_delay_threshold_minutes', 60)
                ),
                'maritime_news_limit' => (int) AppSetting::getValue(
                    'maritime_news_limit',
                    config('cargotrace.maritime_news.max_items_per_feed', 15)
                ),
                'ais_corridor_note' => (string) AppSetting::getValue(
                    'ais_corridor_note',
                    'Selat Malaka, Laut Jawa, Selat Makassar'
                ),
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'preferred_language' => ['required', Rule::in(['id', 'en'])],
        ]);

        $oldValues = [
            'name' => $user->name,
            'phone' => $user->phone,
            'preferred_language' => $user->preferred_language,
        ];

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?: null,
            'preferred_language' => $validated['preferred_language'],
        ]);

        $request->session()->put('locale', $user->preferred_language);
        App::setLocale($user->preferred_language);

        $this->auditLogService->record(
            $request,
            'settings.profile_updated',
            'user',
            $user->id,
            $oldValues,
            $validated
        );

        return redirect()
            ->route('settings.index')
            ->with('success', __('maritime.settings.profile_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $user->tokens()->delete();
        $request->session()->regenerateToken();

        $this->auditLogService->record(
            $request,
            'settings.password_updated',
            'user',
            $user->id
        );

        return redirect()
            ->route('settings.index')
            ->with('success', __('maritime.settings.password_updated'));
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'departure_delay_threshold_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'maritime_news_limit' => ['required', 'integer', 'min:3', 'max:50'],
            'ais_corridor_note' => ['nullable', 'string', 'max:240'],
        ]);

        $oldValues = [
            'departure_delay_threshold_minutes' => AppSetting::getValue(
                'departure_delay_threshold_minutes',
                config('cargotrace.departure_delay_threshold_minutes', 60)
            ),
            'maritime_news_limit' => AppSetting::getValue(
                'maritime_news_limit',
                config('cargotrace.maritime_news.max_items_per_feed', 15)
            ),
            'ais_corridor_note' => AppSetting::getValue('ais_corridor_note', ''),
        ];

        AppSetting::setValue(
            'departure_delay_threshold_minutes',
            (string) $validated['departure_delay_threshold_minutes'],
            $user->id
        );
        AppSetting::setValue(
            'maritime_news_limit',
            (string) $validated['maritime_news_limit'],
            $user->id
        );
        AppSetting::setValue(
            'ais_corridor_note',
            trim((string) ($validated['ais_corridor_note'] ?? '')),
            $user->id
        );

        $this->auditLogService->record(
            $request,
            'settings.system_updated',
            'app_setting',
            null,
            $oldValues,
            $validated
        );

        return redirect()
            ->route('settings.index')
            ->with('success', __('maritime.settings.system_updated'));
    }
}
