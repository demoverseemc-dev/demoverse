<x-layouts.app title="Edit profile">
    @php
        $userSkills = $user->skills->pluck('name')->map(fn ($name) => mb_strtolower($name))->all();
        $socials = $profile->social_links ?? [];
    @endphp

    <div class="mx-auto max-w-4xl">
        <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Your profile</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink">Edit profile</h1>
                <p class="mt-2 max-w-xl text-[15px] text-ink-2">This is how other creators see you. Your login email is never shown on your profile.</p>
            </div>
            <a href="{{ $user->profileUrl() }}" class="btn btn-outline shrink-0"><x-lucide-eye class="size-4" aria-hidden="true" /> View profile</a>
        </header>

        <form method="POST" action="{{ route('profile.update') }}" data-dv-ajax class="space-y-6" novalidate>
            @csrf
            @method('PUT')

            {{-- Images --}}
            <section class="card p-6 sm:p-8" aria-labelledby="images-heading">
                <h2 id="images-heading" class="font-display text-lg font-bold text-ink">Profile images</h2>
                <p class="mt-1 text-sm text-ink-2">A clear avatar and a wide cover make your profile stand out in discovery.</p>
                <div class="mt-6 grid gap-8 md:grid-cols-[200px_minmax(0,1fr)]">
                    <x-form.upload name="avatar_upload_id" kind="avatar" label="Avatar" :current="$profile->avatarUrl()" aspect="aspect-square" round class="max-w-[200px]" hint="Square image, at least 400×400." />
                    <x-form.upload name="cover_upload_id" kind="cover" label="Cover banner" :current="$profile->coverUrl()" aspect="aspect-[4/1]" hint="Wide image, about 1600×400. Without one we show a purple gradient." />
                </div>
            </section>

            {{-- Basics --}}
            <section class="card p-6 sm:p-8" aria-labelledby="basics-heading">
                <h2 id="basics-heading" class="font-display text-lg font-bold text-ink">Basics</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                    <x-sk.input name="name" label="Display name" :value="$user->name" autocomplete="name" required />
                    <x-sk.input name="username" label="Username" :value="$user->username" autocomplete="username" required
                        hint="3–30 lowercase letters, numbers or underscores. Changing it changes your profile link." />
                    <x-sk.input name="headline" label="Headline" :value="$profile->headline" placeholder="e.g. 2D animator crafting cozy worlds" class="sm:col-span-2" />
                    <x-form.textarea name="bio" label="Short bio" :value="$profile->bio" rows="3" maxlength="280" placeholder="One or two sentences shown under your name." class="sm:col-span-2" />
                    <x-form.textarea name="about" label="About me" :value="$profile->about" rows="6" maxlength="2000" placeholder="Your background, style, tools and what you'd love to work on." class="sm:col-span-2" />
                </div>
                <x-form.role-picker :roles="$roles" :selected="$profile->creativeRoles->pluck('id')->all()" class="mt-6" />
            </section>

            {{-- Skills --}}
            <section class="card p-6 sm:p-8" aria-labelledby="skills-heading">
                <h2 id="skills-heading" class="font-display text-lg font-bold text-ink">Skills</h2>
                <p class="mt-1 text-sm text-ink-2">Pick up to {{ \App\Http\Requests\UpdateProfileRequest::MAX_SKILLS }} skills. They help people find you in artist discovery.</p>
                @if ($curatedSkills->isNotEmpty())
                    <fieldset class="mt-6">
                        <legend class="sr-only">Popular skills</legend>
                        <div class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2 md:grid-cols-3">
                            @foreach ($curatedSkills as $skillName)
                                <x-sk.checkbox name="skills[]" :value="$skillName" :checked="in_array(mb_strtolower($skillName), $userSkills, true)">{{ $skillName }}</x-sk.checkbox>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
                <p class="field-error" data-error-for="skills" role="alert">{{ $errors->first('skills') }}</p>
                <x-sk.input name="skills_other" label="Other skills" placeholder="e.g. Rigging, Pixel Art, Shader Graph" class="mt-6"
                    hint="Separate skills with commas. New skills are added to the directory." />
            </section>

            {{-- Availability --}}
            <section class="card p-6 sm:p-8" aria-labelledby="availability-heading">
                <h2 id="availability-heading" class="font-display text-lg font-bold text-ink">Availability</h2>
                <x-sk.radio name="commission_status" label="Commission availability" :options="$availability" :value="$profile->commission_status" inline class="mt-6"
                    tooltip="Shown as a badge on your profile and artist card. “Waitlist” means you're booked but still collecting requests." />
                <x-sk.toggle name="open_to_collaborate" label="Open to collaborate" class="mt-6 border-t border-line pt-24"
                    description="Show a badge that you're open to joining projects and teams."
                    :checked="$profile->collaboration_status === \App\Enums\CollaborationStatus::Open" />
            </section>

            {{-- Links & contact --}}
            <section class="card p-6 sm:p-8" aria-labelledby="links-heading">
                <h2 id="links-heading" class="font-display text-lg font-bold text-ink">Links & contact</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                    <x-sk.input name="location" label="Location" :value="$profile->location" placeholder="e.g. Manila, Philippines" autocomplete="address-level2" />
                    <x-sk.input name="website_url" type="url" label="Website" :value="$profile->website_url" placeholder="https://your-site.com" autocomplete="url" />
                </div>

                <h3 class="mt-8 text-sm font-bold uppercase tracking-wider text-ink-2">Social links</h3>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">
                    @foreach ($platforms as $platform => $meta)
                        <x-sk.input name="social_links[{{ $platform }}]" type="url" :label="$meta['label']" :value="$socials[$platform] ?? null" placeholder="https://" />
                    @endforeach
                </div>
                <p class="field-hint">Only secure links (https://) are accepted.</p>

                <h3 class="mt-8 text-sm font-bold uppercase tracking-wider text-ink-2">Public contact email</h3>
                <x-sk.input name="public_email" type="email" label="Contact email" :value="$profile->public_email" placeholder="hello@your-studio.com" autocomplete="email" class="mt-4 sm:max-w-md"
                    hint="Use a separate address for commissions or business enquiries." />
                <x-sk.toggle name="show_email" label="Show contact email on my profile" class="mt-2 pt-24"
                    description="Visitors will see the contact email above in your profile sidebar."
                    tooltip="Only this address is shown — never your login email"
                    :checked="$profile->show_email" />
            </section>

            <div class="sticky bottom-20 z-20 flex flex-col-reverse items-stretch gap-3 rounded-[var(--radius-card)] border border-line bg-white/95 p-4 shadow-lift backdrop-blur sm:flex-row sm:items-center sm:justify-between lg:bottom-4">
                <p class="text-sm text-ink-2">Changes appear on your public profile right away.</p>
                <div class="flex items-center justify-end gap-3">
                    <a href="{{ $user->profileUrl() }}" class="btn btn-ghost">Cancel</a>
                    <x-sk.button type="submit">Save Changes</x-sk.button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
