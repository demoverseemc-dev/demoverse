@props(['request'])

{{--
    Incoming collaboration request for a project the viewer owns. Accept / Decline PATCH collaboration-requests.update
    through the Sakuga action bridge (data-payload). On a confirmed 2xx the bridge calls done() and fires dv:action;
    the row then fades out and the panel's counter is decremented.
    Expects user.profile + project eager-loaded.
--}}
@php
    $applicant = $request->user;
    $project = $request->project;
@endphp

<li x-data="{ handled: false }" x-show="!handled" x-transition.opacity.duration.300ms
    x-on:dv:action="setTimeout(() => { handled = true; $dispatch('dv-request-handled') }, 650)"
    {{ $attributes->class('rounded-2xl border border-line bg-surface-2 p-4') }}>
    <div class="flex items-start gap-3">
        <a href="{{ $applicant->profileUrl() }}" class="shrink-0 rounded-full" aria-label="{{ $applicant->name }}, view profile">
            <x-ui.avatar :user="$applicant" size="md" />
        </a>
        <div class="min-w-0 flex-1">
            <p class="text-[15px] leading-snug text-ink">
                <a href="{{ $applicant->profileUrl() }}" class="font-semibold hover:text-brand-700">{{ $applicant->name }}</a>
                <x-ui.demo-badge :user="$applicant" />
                <span class="text-ink-2">wants to join</span>
                <a href="{{ route('projects.show', $project) }}" class="font-semibold text-brand-700 hover:text-brand-900">{{ $project->title }}</a>
            </p>
            <p class="mt-1 text-xs text-ink-2">
                @if ($request->desired_role)
                    <span class="font-semibold text-ink">{{ $request->desired_role }}</span> ·
                @endif
                <time datetime="{{ $request->created_at->toIso8601String() }}">{{ $request->created_at->diffForHumans() }}</time>
            </p>
            @if ($request->message)
                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink-2">&ldquo;{{ $request->message }}&rdquo;</p>
            @endif
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-2 sm:pl-14">
        <x-sk.button size="sm" :action="route('collaboration-requests.update', $request)" method="PATCH"
            data-payload='{"status":"accepted"}' :aria-label="'Accept '.$applicant->name.' into '.$project->title">Accept</x-sk.button>
        <x-sk.button size="sm" variant="secondary" :action="route('collaboration-requests.update', $request)" method="PATCH"
            data-payload='{"status":"rejected"}' confirm="Decline this request?" data-confirm-label="Decline"
            :aria-label="'Decline the request from '.$applicant->name">Decline</x-sk.button>
        <a href="{{ route('projects.manage', $project) }}" class="btn btn-ghost btn-sm">Manage team</a>
    </div>
</li>
