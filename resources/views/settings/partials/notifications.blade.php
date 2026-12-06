<x-dashboard.settings-section anchor="notifications" icon="bell" title="Notifications"
    description="Choose what you hear about. Switched-off notifications aren't created at all — in the app or by email.">
    <form method="POST" action="{{ route('settings.preferences') }}" data-dv-ajax>
        @csrf
        @method('PUT')

        <h3 class="eyebrow !text-brand-700">In-app notifications</h3>
        <div class="mt-2 divide-y divide-line">
            <x-sk.toggle name="notify_followers" label="New followers" :checked="$settings->notify_followers"
                description="When someone starts following you." />
            <x-sk.toggle name="notify_collaboration" label="Collaboration updates" :checked="$settings->notify_collaboration"
                description="Requests to join your projects, and replies to your own requests." />
            <x-sk.toggle name="notify_commissions" label="Commission updates" :checked="$settings->notify_commissions"
                description="New commission requests and status changes on your commissions." />
            <x-sk.toggle name="notify_messages" label="Direct messages" :checked="$settings->notify_messages"
                description="When someone sends you a new message." />
        </div>

        <h3 class="eyebrow mt-8 !text-brand-700">Email</h3>
        <div class="mt-2">
            <x-sk.toggle name="email_notifications" label="Email me a copy" :checked="$settings->email_notifications"
                tooltip="Emails are only sent for the notification types switched on above."
                description="Also send the notifications above to {{ $user->email }}." />
        </div>

        <div class="mt-4 flex justify-end border-t border-line pt-6">
            <x-sk.button type="submit">Save Preferences</x-sk.button>
        </div>
    </form>
</x-dashboard.settings-section>
