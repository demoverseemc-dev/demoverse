{{-- Local-only component reference (route registered only when APP_ENV=local). --}}
<x-layouts.app title="Styleguide">
    <div class="space-y-10">
        <header>
            <p class="eyebrow">Design system</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold">Components & <span class="text-gradient">Sakuga VFX</span></h1>
        </header>

        <section class="card space-y-6 p-6" aria-labelledby="sg-buttons">
            <h2 id="sg-buttons" class="section-title">Buttons</h2>
            <div class="flex flex-wrap items-center gap-4">
                <x-sk.button id="sg-primary">Explore Projects</x-sk.button>
                <x-sk.button variant="secondary">Cancel</x-sk.button>
                <x-sk.button size="sm">Follow</x-sk.button>
                <x-sk.button size="lg">Join the Community</x-sk.button>
                <x-sk.button disabled>Disabled</x-sk.button>
                <a href="#" class="btn btn-outline">Outline link</a>
                <a href="#" class="btn btn-ghost">Ghost link</a>
            </div>
        </section>

        <section class="card grid gap-6 p-6 md:grid-cols-2" aria-labelledby="sg-forms">
            <h2 id="sg-forms" class="section-title md:col-span-2">Form controls</h2>
            <x-sk.input name="email" type="email" label="Email address" placeholder="Enter your email" required tooltip="We never show your email publicly." />
            <x-sk.input name="password" type="password" label="Password" placeholder="••••••••" />
            <x-form.textarea name="description" label="Project description" maxlength="2000" hint="Markdown is not supported." />
            <x-form.select name="category" label="Category" :options="['a' => 'Animation', 'g' => 'Game Development']" placeholder="Choose a category" />
            <x-sk.radio name="role" label="Creative role" :options="\App\Enums\CreativeRole::options()" value="animator" />
            <div class="space-y-3">
                <x-sk.checkbox name="remember">Remember me</x-sk.checkbox>
                <x-sk.checkbox name="terms" checked>I accept the Terms of Service</x-sk.checkbox>
                <x-sk.slider name="team" label="Maximum team members" value="4" min="1" max="20" unit="" />
            </div>
            <div class="md:col-span-2">
                <x-sk.toggle name="email_notifications" label="Email notifications" description="Get an email when something important happens." checked tooltip="You can still see everything in-app." />
                <x-sk.toggle name="public" label="Public profile" description="Show your profile in artist discovery." />
            </div>
            <x-sk.rating name="rating" />
            <x-form.upload name="cover_upload_id" kind="cover" label="Cover image" />
        </section>

        <section class="space-y-4" aria-labelledby="sg-tabs">
            <h2 id="sg-tabs" class="section-title">Tabs</h2>
            <x-sk.tabs group="sg" label="Styleguide sections" :tabs="['one' => 'Portfolio', 'two' => 'Projects', 'three' => 'Commissions', 'four' => 'Activity']" />
            <div class="card p-6" data-tab-panel="sg:one">Portfolio panel</div>
            <div class="card p-6" data-tab-panel="sg:two" hidden>Projects panel</div>
            <div class="card p-6" data-tab-panel="sg:three" hidden>Commissions panel</div>
            <div class="card p-6" data-tab-panel="sg:four" hidden>Activity panel</div>
        </section>

        <section class="space-y-4">
            <x-ui.section-heading title="Empty state" />
            <x-ui.empty-state icon="folder-kanban" title="No projects yet" description="Create your first project to start finding collaborators.">
                <x-sk.button :href="route('projects.create')">Create Project</x-sk.button>
            </x-ui.empty-state>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.stat value="24" label="Portfolio Pieces" icon="image" />
            <x-ui.stat value="8" label="Projects" icon="box" />
            <x-ui.stat value="52" label="Followers" icon="users" />
            <x-ui.stat value="12" label="Following" icon="user-check" />
        </section>
    </div>
</x-layouts.app>
