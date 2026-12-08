<x-dashboard.settings-section anchor="profile" icon="user-round" title="Profile"
    description="How you appear to the community. Your public details are edited on the profile editor.">
    <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            <x-ui.avatar :user="$user" size="lg" />
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 font-display text-lg font-bold text-ink">
                    <span class="truncate">{{ $user->name }}</span>
                    <x-ui.verified-badge :user="$user" />
                    <x-ui.premium-badge :user="$user" />
                </p>
                <p class="text-sm text-ink-2">{{ '@'.$user->username }}</p>
                <x-ui.role-badges :profile="$profile" class="mt-2" />
                @if ($profile->headline)
                    <p class="mt-1 line-clamp-1 text-sm text-ink">{{ $profile->headline }}</p>
                @endif
            </div>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm">
                <x-lucide-pencil class="size-4" aria-hidden="true" /> Edit Profile
            </a>
            <a href="{{ $user->profileUrl() }}" class="btn btn-outline btn-sm">
                <x-lucide-eye class="size-4" aria-hidden="true" /> View profile
            </a>
        </div>
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-line bg-surface-2 p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-2">Visibility</p>
            <p class="mt-1.5 flex items-center gap-1.5 text-[15px] font-semibold text-ink">
                @if ($profile->is_public)
                    <x-lucide-globe class="size-4 text-brand-600" aria-hidden="true" /> Public
                @else
                    <x-lucide-lock class="size-4 text-brand-600" aria-hidden="true" /> Private
                @endif
            </p>
        </div>
        <div class="rounded-2xl border border-line bg-surface-2 p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-2">Commissions</p>
            <p class="mt-1.5 text-[15px] font-semibold text-ink">{{ $profile->commission_status?->label() }}</p>
        </div>
        <div class="rounded-2xl border border-line bg-surface-2 p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-2">Collaboration</p>
            <p class="mt-1.5 text-[15px] font-semibold text-ink">
                {{ $profile->collaboration_status === \App\Enums\CollaborationStatus::Open ? 'Open to projects' : 'Not looking' }}
            </p>
        </div>
    </div>
    <p class="mt-4 text-sm text-ink-2">
        Change your visibility and availability under
        <a href="#privacy" class="font-semibold text-brand-700 hover:text-brand-900">Privacy &amp; availability</a>.
    </p>
</x-dashboard.settings-section>
