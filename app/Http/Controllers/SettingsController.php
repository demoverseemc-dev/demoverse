<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationStatus;
use App\Enums\CommissionAvailability;
use App\Enums\ThemePreference;
use App\Http\Requests\Settings\DestroyAccountRequest;
use App\Http\Requests\Settings\UpdateAppearanceRequest;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\Http\Requests\Settings\UpdatePrivacyRequest;
use App\Models\Upload;
use App\Models\User;
use App\Services\ProjectMediaService;
use App\Services\UploadService;
use App\Support\Entitlements;
use App\Support\ProfileStyle;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Fortify\Fortify;

class SettingsController extends Controller
{
    /**
     * Fortify statuses after which freshly generated recovery codes are shown automatically.
     *
     * @var array<int, string>
     */
    private const SHOW_CODES_AFTER = ['two-factor-authentication-confirmed', 'recovery-codes-generated'];

    /**
     * The single settings page (profile, account, privacy, notifications, appearance, security).
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load(['profile', 'settings', 'subscription']);
        $passwordConfirmed = $this->passwordRecentlyConfirmed($request);
        $twoFactorEnabled = filled($user->two_factor_secret);
        $twoFactorConfirmed = $twoFactorEnabled && $user->two_factor_confirmed_at !== null;

        // Viewing recovery codes requires a recent password confirmation (same rule Fortify applies).
        $revealCodes = $request->query('reveal') === 'recovery-codes'
            || in_array(session('status'), self::SHOW_CODES_AFTER, true);

        if ($twoFactorConfirmed && $request->query('reveal') === 'recovery-codes' && ! $passwordConfirmed) {
            return redirect()->guest(route('password.confirm'));
        }

        return view('settings.edit', [
            'user' => $user,
            'profile' => $user->profile,
            'settings' => $user->settings,
            'twoFactorEnabled' => $twoFactorEnabled,
            'twoFactorConfirmed' => $twoFactorConfirmed,
            'qrCodeSvg' => $twoFactorEnabled && ! $twoFactorConfirmed ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $twoFactorEnabled && ! $twoFactorConfirmed ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret) : null,
            'recoveryCodes' => $twoFactorConfirmed && $revealCodes && $passwordConfirmed ? $user->recoveryCodes() : [],
            'commissionOptions' => CommissionAvailability::options(),
            'entitlements' => Entitlements::for($user),
            'subscription' => $user->subscription,
            'payments' => $user->paymentTransactions()->latest()->limit(12)->get(),
            'profileStyle' => ProfileStyle::saved($user->profile),
            'verificationRequest' => $user->verificationRequests()->latest('id')->first(),
        ]);
    }

    /**
     * Save notification preferences (consumed by PlatformNotification::via).
     */
    public function updatePreferences(UpdatePreferencesRequest $request): JsonResponse|RedirectResponse
    {
        $request->user()->settings()->updateOrCreate([], $request->preferences());

        return Respond::success($request, 'Notification preferences saved');
    }

    /**
     * Save privacy + availability (consumed by User::scopeDiscoverable, UserPolicy and ActivityLogger).
     */
    public function updatePrivacy(UpdatePrivacyRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $showActivity = $request->boolean('show_activity');

        DB::transaction(function () use ($request, $user, $showActivity) {
            $user->profile()->updateOrCreate([], [
                'is_public' => $request->boolean('is_public'),
                'commission_status' => $request->enum('commission_status', CommissionAvailability::class),
                'collaboration_status' => $request->boolean('open_to_collaboration')
                    ? CollaborationStatus::Open
                    : CollaborationStatus::Closed,
            ]);

            $user->settings()->updateOrCreate([], [
                'allow_messages_from_anyone' => $request->boolean('allow_messages_from_anyone'),
                'show_activity' => $showActivity,
            ]);

            // Hiding activity also hides what was already shared; new events follow the setting.
            if (! $showActivity) {
                $user->activityEvents()->where('is_public', true)->update(['is_public' => false]);
            }
        });

        return Respond::success($request, 'Privacy settings saved');
    }

    /**
     * Save interface preferences (read by the app layout).
     */
    public function updateAppearance(UpdateAppearanceRequest $request): JsonResponse|RedirectResponse
    {
        $request->user()->settings()->updateOrCreate([], array_filter([
            'sidebar_collapsed' => $request->boolean('sidebar_collapsed'),
            'reduce_motion' => $request->boolean('reduce_motion'),
            'theme' => $request->enum('theme', ThemePreference::class),
        ], fn ($value) => $value !== null));

        return Respond::success($request, 'Appearance saved', route('settings.edit').'#appearance');
    }

    /**
     * Quick light / dark / system switch (top bar menu). Guests keep their choice in the browser only.
     */
    public function updateTheme(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::enum(ThemePreference::class)]]);

        $request->user()->settings()->updateOrCreate([], ['theme' => $data['theme']]);

        return Respond::success($request, ThemePreference::from($data['theme'])->label().' theme on', extra: ['theme' => $data['theme']]);
    }

    /**
     * Permanently delete the account, its uploaded files, and end the session.
     */
    public function destroyAccount(DestroyAccountRequest $request, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $this->deleteUploadedFiles($user, $uploads);

        Auth::guard('web')->logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Respond::success($request, 'Your account has been deleted. Thanks for being part of the community.', route('home'));
    }

    /**
     * Remove every stored file that belongs to the user (bundled demo art is skipped by the service).
     */
    private function deleteUploadedFiles(User $user, UploadService $uploads): void
    {
        $user->loadMissing('profile');

        $paths = collect([
            $user->profile->avatar_path, $user->profile->cover_path,
            $user->profile->avatar_animated_path, $user->profile->banner_animated_path,
        ])
            ->merge(app(ProjectMediaService::class)->filesOf($user->projects()->pluck('id')->all()))
            ->merge($user->portfolioItems()->pluck('image_path'))
            ->merge($user->projects()->pluck('cover_path'))
            ->merge($user->commissionOfferings()->pluck('sample_image_path'))
            ->merge(Upload::where('user_id', $user->id)->pluck('path'))
            ->filter()
            ->unique();

        $paths->each(fn (string $path) => $uploads->deleteStoredFile($path));
    }

    /**
     * Whether the password was confirmed within the configured timeout.
     */
    private function passwordRecentlyConfirmed(Request $request): bool
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return (time() - $confirmedAt) < (int) config('auth.password_timeout', 10800);
    }
}
