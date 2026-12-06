@php
    $brand = config('demoverse.brand');
    $toc = [
        'overview' => 'Overview',
        'what-you-give-us' => 'Information you give us',
        'automatic' => 'Information collected automatically',
        'public' => 'What other people can see',
        'uploads' => 'Uploaded images',
        'messages' => 'Messages and requests',
        'notifications' => 'Notifications and emails',
        'payments' => 'Payments',
        'demo' => 'Demo content',
        'cookies' => 'Cookies',
        'retention' => 'Keeping and deleting data',
        'choices' => 'Your choices and contact',
    ];
@endphp

<x-layouts.public title="Privacy Policy" description="What {{ $brand }} stores about you, what is public, how uploads and notification emails work, and the choices you have.">
    <x-marketing.page-hero eyebrow="Legal" icon="shield-check" title="Privacy Policy"
        lead="What we store, what other people can see, and the controls you have. No ads, no selling your data." />

    <x-marketing.legal-page :toc="$toc" updated="November 23, 2026">
        <h2 id="overview">1. Overview</h2>
        <p>
            {{ $brand }} stores the information needed to run a creative collaboration platform: your account, your profile and portfolio, the
            projects and commission listings you publish, and the conversations you take part in. We use it to provide the service, keep it secure and
            send you the notifications you ask for. We don't sell your personal data, and we don't show advertising.
        </p>

        <h2 id="what-you-give-us">2. Information you give us</h2>
        <ul>
            <li><strong>Account:</strong> your name, username, email address and password. Passwords are stored only as a secure one-way hash. If you turn on two-factor authentication, we store its secret and recovery codes encrypted.</li>
            <li><strong>Profile:</strong> your headline, bio, creative role, skills, location, website, social links, commission and collaboration availability, avatar and cover image and, only if you add one, a public contact email.</li>
            <li><strong>Content:</strong> portfolio items, projects, commission listings, collaboration and commission requests, and the images you upload with them.</li>
            <li><strong>Messages:</strong> direct messages you send to other members.</li>
            <li><strong>Contact form:</strong> the name, email address, topic and message you send us, linked to your account if you are signed in.</li>
            <li><strong>Settings:</strong> your notification, privacy and appearance preferences.</li>
        </ul>

        <h2 id="automatic">3. Information collected automatically</h2>
        <p>
            When you use the site, our server processes your IP address and basic request information (such as your browser type) to keep you signed in,
            protect forms against abuse and apply rate limits. Your active sessions are stored on our server. We don't use third-party analytics,
            advertising pixels or tracking scripts.
        </p>

        <h2 id="public">4. What other people can see</h2>
        <ul>
            <li>Your name, username, avatar, profile details, skills and visible portfolio items, unless you hide your profile from discovery in your privacy settings.</li>
            <li>Published public projects, their team members and commission listings you publish. Unlisted projects are visible only to people who have the link; private projects and drafts are visible only to you and your team.</li>
            <li>Who you follow and who follows you, and the activity you choose to show.</li>
        </ul>
        <p>
            <strong>Your account email address is never shown to other members.</strong> A public contact email appears on your profile only if you add one
            and choose to display it.
        </p>

        <h2 id="uploads">5. Uploaded images</h2>
        <p>
            Images you upload are stored on our server and delivered through direct links so they load quickly. Even when an image belongs to a private
            project, anyone who obtains its exact link may be able to open it, so please don't upload confidential material. Uploads that are never
            attached to your content are cleaned up automatically, and replacing or removing an image deletes the old file.
        </p>

        <h2 id="messages">6. Messages and requests</h2>
        <p>
            Direct messages are visible to the people in the conversation. Collaboration requests are visible to you and the project's owner, and commission
            requests to you and the artist. Please don't share passwords or payment details in messages.
        </p>

        <h2 id="notifications">7. Notifications and emails</h2>
        <p>
            We store in-app notifications about activity that involves you, such as new followers, collaboration requests, messages and commission updates.
            If email notifications are on, we also send these by email. Account emails (email verification and password resets) are always sent because
            your account needs them. You can change notification preferences at any time in Settings.
        </p>

        <h2 id="payments">8. Payments</h2>
        <p>
            {{ $brand }} does not process payments. We never collect card numbers, bank details or other payment information. Any payment for a commission
            or collaboration is arranged directly between members, outside the platform, and is governed by whatever service they choose.
        </p>

        <h2 id="demo">9. Demo content</h2>
        <p>
            Some accounts, projects and images were created to demonstrate the platform and are labelled "Demo". They are not real people, and the
            information on them is fictional.
        </p>

        <h2 id="cookies">10. Cookies</h2>
        <p>
            We only use cookies that are needed for the site to work: a session cookie that keeps you signed in, a security token that protects forms
            against cross-site request forgery, and, if you tick "remember me", a cookie that keeps you signed in between visits. We don't use advertising
            or cross-site tracking cookies.
        </p>

        <h2 id="retention">11. Keeping and deleting data</h2>
        <p>
            We keep your information for as long as your account exists. When you delete your account from Settings, your account, profile, portfolio,
            the projects you own and the messages you sent are deleted. Contact form messages are kept for as long as needed to handle your request and
            are no longer linked to your account once it is deleted.
        </p>

        <h2 id="choices">12. Your choices and contact</h2>
        <ul>
            <li>Edit your profile, hide it from discovery, or control who can message you at any time.</li>
            <li>Turn email notifications on or off, per type, in Settings.</li>
            <li>Delete individual portfolio items, projects and listings, or your whole account.</li>
        </ul>
        <p>
            Depending on where you live, you may have additional rights, such as asking for a copy of your data or for corrections. To make a request or
            ask a question about this policy, <a href="{{ route('contact') }}">contact us</a>.
        </p>
    </x-marketing.legal-page>
</x-layouts.public>
