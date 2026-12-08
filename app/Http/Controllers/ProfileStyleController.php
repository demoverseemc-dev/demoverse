<?php

namespace App\Http\Controllers;

use App\Exceptions\PlanLimitExceeded;
use App\Services\UploadService;
use App\Support\Entitlements;
use App\Support\ProfileStyle;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Premium profile customization (Settings → Profile style): accent color, theme, portfolio layout, banner
 * preset/focus and animated avatar/banner. Saving needs Premium; resetting is always allowed.
 */
class ProfileStyleController extends Controller
{
    public function update(Request $request, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! Entitlements::for($user)->allows('profile_customization')) {
            throw new PlanLimitExceeded('profile_customization', 'Profile themes, accent colors and custom layouts are Premium features.', 'profile_theme', $user);
        }

        $data = $request->validate([
            'accent_color' => ['nullable', 'string', Rule::in(array_keys(ProfileStyle::accents()))],
            'profile_theme' => ['required', 'string', Rule::in(array_keys(ProfileStyle::themes()))],
            'portfolio_layout' => ['required', 'string', Rule::in(array_keys(ProfileStyle::layouts()))],
            'banner_preset' => ['nullable', 'string', Rule::in(array_keys(ProfileStyle::bannerPresets()))],
            'banner_focus' => ['required', 'integer', 'between:0,100'],
            'avatar_animated_upload_id' => ['nullable', 'string', 'max:64'],
            'banner_animated_upload_id' => ['nullable', 'string', 'max:64'],
        ], [
            'accent_color.in' => 'Choose one of the accent colors.',
            'profile_theme.in' => 'Choose one of the themes.',
            'portfolio_layout.in' => 'Choose one of the layouts.',
            'banner_preset.in' => 'Choose one of the banner styles.',
        ]);

        $profile = $user->profile;
        $avatar = $uploads->claim($data['avatar_animated_upload_id'] ?? null, 'avatar_animated', $user);
        $banner = $uploads->claim($data['banner_animated_upload_id'] ?? null, 'banner_animated', $user);
        $obsoleteFiles = [];

        DB::transaction(function () use ($request, $profile, $data, $avatar, $banner, &$obsoleteFiles) {
            $profile->forceFill([
                'accent_color' => $data['accent_color'] ?? null,
                'profile_theme' => $data['profile_theme'],
                'portfolio_layout' => $data['portfolio_layout'],
                'banner_preset' => $data['banner_preset'] ?? null,
                'banner_focus' => (int) $data['banner_focus'],
            ]);

            foreach (['avatar_animated' => $avatar, 'banner_animated' => $banner] as $field => $upload) {
                $column = $field.'_path';

                if ($upload !== null) {
                    if ($profile->{$column} !== $upload->path) {
                        $obsoleteFiles[] = $profile->{$column};
                    }
                    $profile->{$column} = $upload->path;
                } elseif ($request->boolean("remove_{$field}_upload_id")) {
                    $obsoleteFiles[] = $profile->{$column};
                    $profile->{$column} = null;
                }
            }

            $profile->save();
        });

        foreach (array_filter($obsoleteFiles) as $path) {
            $uploads->deleteStoredFile($path);
        }

        return Respond::success($request, 'Profile style saved', route('settings.edit').'#profile-style');
    }

    /**
     * Back to the standard look, removing animated images. Allowed on any plan.
     */
    public function reset(Request $request, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $profile = $request->user()->profile;
        $files = [$profile->avatar_animated_path, $profile->banner_animated_path];

        $profile->forceFill([
            'accent_color' => null,
            'profile_theme' => null,
            'portfolio_layout' => null,
            'banner_preset' => null,
            'banner_focus' => null,
            'avatar_animated_path' => null,
            'banner_animated_path' => null,
        ])->save();

        foreach (array_filter($files) as $path) {
            $uploads->deleteStoredFile($path);
        }

        return Respond::success($request, 'Profile style reset', route('settings.edit').'#profile-style');
    }
}
