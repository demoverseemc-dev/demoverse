<x-layouts.app title="Create Project">
    <div class="space-y-8">
        <header>
            <a href="{{ route('projects.mine') }}" class="link-arrow"><x-lucide-arrow-left class="size-4" aria-hidden="true" /> My Projects</a>
            <h1 class="mt-4 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Create a <span class="text-gradient">project</span></h1>
            <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ink-2">Share your idea, say who you need, and start building your team. Save a draft anytime — nothing is public until you publish.</p>
        </header>

        @include('projects.form')
    </div>
</x-layouts.app>
