<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationStatus;
use App\Enums\CommissionAvailability;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\CreativeRole;
use App\Models\Profile;
use App\Models\Skill;
use App\Models\User;
use App\Services\UploadService;
use App\Support\Respond;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * "My profile" is the public profile page of the signed-in user.
     */
    public function show(Request $request): RedirectResponse
    {
        return redirect()->route('artists.show', $request->user());
    }

    public function edit(Request $request): View
    {
        $user = $request->user()->load(['profile.creativeRoles', 'skills']);

        return view('profile.edit', [
            'user' => $user,
            'profile' => $user->profile,
            'roles' => CreativeRole::allOrdered(),
            'availability' => CommissionAvailability::options(),
            'curatedSkills' => $this->curatedSkills($user),
            'platforms' => Profile::SOCIAL_PLATFORMS,
        ]);
    }

    public function update(UpdateProfileRequest $request, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile;
        $data = $request->validated();

        // Claim uploads first: claim() aborts (422) for uploads that are not the user's own.
        $avatar = $uploads->claim($data['avatar_upload_id'] ?? null, 'avatar', $user);
        $cover = $uploads->claim($data['cover_upload_id'] ?? null, 'cover', $user);

        $obsoleteFiles = [];

        DB::transaction(function () use ($request, $user, $profile, $data, $avatar, $cover, &$obsoleteFiles) {
            $user->forceFill([
                'name' => $data['name'],
                'username' => $data['username'],
            ])->save();

            $profile->fill([
                'headline' => $data['headline'] ?? null,
                'bio' => $data['bio'] ?? null,
                'about' => $data['about'] ?? null,
                'location' => $data['location'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'social_links' => $request->socialLinks() ?: null,
                'commission_status' => $data['commission_status'],
                'collaboration_status' => $request->boolean('open_to_collaborate') ? CollaborationStatus::Open : CollaborationStatus::Closed,
                'public_email' => $data['public_email'] ?? null,
                'show_email' => $request->boolean('show_email'),
            ]);

            foreach (['avatar' => $avatar, 'cover' => $cover] as $field => $upload) {
                $column = $field.'_path';

                if ($upload !== null) {
                    // Re-submitting the image that is already in use (e.g. saving twice) must not delete it.
                    if ($profile->{$column} !== $upload->path) {
                        $obsoleteFiles[] = $profile->{$column};
                    }
                    $profile->{$column} = $upload->path;
                } elseif ($request->boolean("remove_{$field}_upload_id")) {
                    $obsoleteFiles[] = $profile->{$column};
                    $profile->{$column} = null;
                }
            }

            $profile->user()->associate($user);
            $profile->save();
            $profile->syncCreativeRoles($data['creative_roles']);

            $user->skills()->sync(Skill::idsFromNames($request->skillNames()));
        });

        foreach (array_filter($obsoleteFiles) as $path) {
            $uploads->deleteStoredFile($path);
        }

        return Respond::success($request, 'Profile updated', $user->fresh()->profileUrl());
    }

    /**
     * Popular skills offered as checkboxes, always including the user's current skills.
     *
     * @return Collection<int, string>
     */
    protected function curatedSkills(User $user): Collection
    {
        return Skill::query()
            ->withCount('users')
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->limit(24)
            ->pluck('name')
            ->merge($user->skills->pluck('name'))
            ->unique(fn (string $name) => mb_strtolower($name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
