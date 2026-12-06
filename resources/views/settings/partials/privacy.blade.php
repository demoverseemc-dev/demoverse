<x-dashboard.settings-section anchor="privacy" icon="shield" title="Privacy & availability"
    description="Control who can find you, who can message you, and whether you're taking on work.">
    <form method="POST" action="{{ route('settings.privacy') }}" data-dv-ajax>
        @csrf
        @method('PUT')

        <h3 class="eyebrow !text-brand-700">Visibility</h3>
        <div class="mt-2 divide-y divide-line">
            <x-sk.toggle name="is_public" label="Public profile" :checked="$profile->is_public"
                tooltip="Private profiles are hidden from discovery and only you can see your profile page"
                description="Appear in Explore, artist search and recommendations." />
            <x-sk.toggle name="allow_messages_from_anyone" label="Allow messages from anyone" :checked="$settings->allow_messages_from_anyone"
                description="When off, only people you follow can start a conversation with you." />
            <x-sk.toggle name="show_activity" label="Show my activity" :checked="$settings->show_activity"
                description="Share new uploads, projects and follows with your followers. Turning this off also hides activity you've already shared." />
        </div>

        <h3 class="eyebrow mt-8 !text-brand-700">Availability</h3>
        <div class="mt-2 divide-y divide-line">
            <x-sk.toggle name="open_to_collaboration" label="Open to collaboration"
                :checked="$profile->collaboration_status === \App\Enums\CollaborationStatus::Open"
                description="Show project owners that you're looking for a team to join." />
            <div class="py-5">
                <x-sk.radio name="commission_status" label="Commission status" :options="$commissionOptions" :value="$profile->commission_status" inline
                    tooltip="Shown on your profile and artist card. Choose Waitlist if you're booked but still collecting requests." />
            </div>
        </div>

        <div class="mt-4 flex justify-end border-t border-line pt-6">
            <x-sk.button type="submit">Save Privacy</x-sk.button>
        </div>
    </form>
</x-dashboard.settings-section>
