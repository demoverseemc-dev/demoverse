<x-dashboard.settings-section anchor="appearance" icon="sun-medium" title="Appearance"
    description="Tune the interface to the way you like to work.">
    {{-- After saving, the per-browser sidebar memory is cleared so the saved default applies, then the page reloads. --}}
    <form method="POST" action="{{ route('settings.appearance') }}" data-dv-ajax
        x-on:dv:success="(() => { try { localStorage.removeItem('dv.sidebar') } catch (e) {} })()">
        @csrf
        @method('PUT')

        <h3 class="eyebrow !text-brand-700">Theme</h3>
        <div class="mt-3 grid gap-4 sm:grid-cols-[minmax(0,260px)_1fr] sm:items-center">
            {{-- The only theme: shown as the active choice (no non-functional dark option). --}}
            <div class="relative rounded-2xl border-2 border-brand-500 bg-white p-2.5 shadow-[0_10px_24px_-16px_rgb(109_40_217/0.7)]" aria-current="true">
                <div class="overflow-hidden rounded-xl border border-line bg-canvas" aria-hidden="true">
                    <div class="flex h-24">
                        <div class="w-1/4 border-r border-line bg-white p-2">
                            <div class="h-1.5 w-full rounded-full bg-brand-500/80"></div>
                            <div class="mt-2 h-1.5 w-3/4 rounded-full bg-brand-100"></div>
                            <div class="mt-1.5 h-1.5 w-2/3 rounded-full bg-line"></div>
                            <div class="mt-1.5 h-1.5 w-3/4 rounded-full bg-line"></div>
                        </div>
                        <div class="flex-1 p-2.5">
                            <div class="h-6 rounded-lg bg-gradient-to-r from-brand-100 to-brand-50"></div>
                            <div class="mt-2 grid grid-cols-3 gap-1.5">
                                <div class="h-9 rounded-md border border-line bg-white"></div>
                                <div class="h-9 rounded-md border border-line bg-white"></div>
                                <div class="h-9 rounded-md border border-line bg-white"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between px-1.5 pb-0.5 pt-2.5">
                    <p class="flex items-center gap-2 text-[15px] font-semibold text-ink"><x-lucide-sun class="size-4 text-brand-600" aria-hidden="true" /> Light</p>
                    <span class="badge badge-solid !py-0.5"><x-lucide-check class="size-3" aria-hidden="true" /> Active</span>
                </div>
            </div>
            <p class="text-sm leading-relaxed text-ink-2">
                {{ config('demoverse.brand') }} uses a bright, light theme by default. It's currently the only theme — a dark theme isn't available yet.
            </p>
        </div>

        <h3 class="eyebrow mt-8 !text-brand-700">Layout &amp; motion</h3>

        <div class="mt-2 divide-y divide-line">
            <x-sk.toggle name="sidebar_collapsed" label="Start with a collapsed sidebar" :checked="$settings->sidebar_collapsed"
                description="Show only icons in the desktop sidebar. You can still expand it any time." />
            <x-sk.toggle name="reduce_motion" label="Reduce interface motion" :checked="$settings->reduce_motion"
                description="Turns off interface animations and transitions. Sakuga effects follow your operating system's reduced-motion setting." />
        </div>

        <div class="mt-4 flex justify-end border-t border-line pt-6">
            <x-sk.button type="submit">Save Appearance</x-sk.button>
        </div>
    </form>
</x-dashboard.settings-section>
