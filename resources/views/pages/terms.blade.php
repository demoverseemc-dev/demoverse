@php
    $brand = config('demoverse.brand');
    $toc = [
        'about-these-terms' => 'About these terms',
        'your-account' => 'Your account',
        'your-content' => 'Your content',
        'acceptable-use' => 'Acceptable use',
        'projects' => 'Projects and collaboration',
        'commissions' => 'Commissions and payments',
        'badges-demo' => 'Badges and demo content',
        'moderation' => 'Reports and moderation',
        'notifications' => 'Notifications and emails',
        'ending' => 'Closing your account',
        'liability' => 'Disclaimers and liability',
        'changes' => 'Changes and contact',
    ];
@endphp

<x-layouts.public title="Terms of Service" description="The rules for using {{ $brand }}: accounts, your content, collaboration, commissions, moderation and more.">
    <x-marketing.page-hero eyebrow="Legal" icon="file-text" title="Terms of Service"
        lead="The ground rules for using {{ $brand }}, written to be read. By creating an account or using the site, you agree to them." />

    <x-marketing.legal-page :toc="$toc" updated="November 23, 2026">
        <h2 id="about-these-terms">1. About these terms</h2>
        <p>
            These terms describe how you may use {{ $brand }}, a platform where animators, game developers and digital artists share their work,
            publish projects, find collaborators and offer commissions. They apply to everyone who visits the site, whether or not you have an account.
            Our <a href="{{ route('privacy') }}">Privacy Policy</a> explains what we do with your data and is part of these terms.
        </p>

        <h2 id="your-account">2. Your account</h2>
        <ul>
            <li>You must be old enough to agree to these terms where you live. If you are under that age, you need a parent or guardian's permission.</li>
            <li>Give accurate information when you register and keep your email address up to date, because we use it for verification, password resets and the notifications you choose to receive.</li>
            <li>You are responsible for activity on your account. Use a strong, unique password and consider turning on two-factor authentication in Settings.</li>
            <li>Usernames must not impersonate another person, brand or organisation. One person may not run accounts to evade a restriction.</li>
        </ul>

        <h2 id="your-content">3. Your content</h2>
        <p>
            You keep ownership of everything you post: artwork, portfolio pieces, project descriptions, commission listings and messages.
            By posting content, you give {{ $brand }} a non-exclusive, worldwide, royalty-free permission to store, display, resize and distribute it
            on the platform, only so that we can operate the service and show it to the people you shared it with. That permission ends when you delete
            the content or your account.
        </p>
        <p>
            Only upload work you created or have the right to share, and credit collaborators where appropriate. If you use references, assets or
            third-party material, make sure their licences allow it.
        </p>

        <h2 id="acceptable-use">4. Acceptable use</h2>
        <p>Keep {{ $brand }} a place where creators feel safe sharing unfinished work. You agree not to:</p>
        <ul>
            <li>harass, threaten, bully or discriminate against anyone, or post hateful content;</li>
            <li>post sexual content involving minors, non-consensual intimate imagery, or content that is illegal where you live;</li>
            <li>upload work you don't have the rights to, including traced or AI-reproduced copies passed off as original work;</li>
            <li>spam, scam, phish, or post misleading commission offers or fake projects;</li>
            <li>collect other users' personal data, scrape the site, or try to break, overload or bypass its security and rate limits;</li>
            <li>request or take payments through the platform under false pretences, or ask anyone for their password.</li>
        </ul>

        <h2 id="projects">5. Projects and collaboration</h2>
        <p>
            Project owners decide who joins their team, what roles are open and whether team members may edit the project. A collaboration request is an
            expression of interest, not a contract. Agreements about credit, ownership of the finished work, revenue sharing or deadlines are made directly
            between collaborators; {{ $brand }} is not a party to them. We strongly recommend writing them down before work begins.
        </p>

        <h2 id="commissions">6. Commissions and payments</h2>
        <p>
            Artists may list the custom work they accept, with a price range and estimated delivery time, and clients may send commission requests.
            <strong>{{ $brand }} does not process, hold, refund or guarantee any payment.</strong> Prices shown on listings are guidance set by the artist.
            Payment is arranged directly between the client and the artist, outside the platform, and any dispute about payment, quality or delivery is
            between them. Never share card or bank details in messages.
        </p>

        <h2 id="badges-demo">7. Badges and demo content</h2>
        <p>
            The verification badge is granted only by {{ $brand }} staff after a manual review and confirms that an account belongs to the creator it
            represents. It is not an endorsement of quality and may be removed at any time, for example if an account breaks these terms.
        </p>
        <p>
            Some accounts, projects and artwork exist to demonstrate the platform. They are labelled "Demo", are not real offers of work and do not
            represent real people.
        </p>

        <h2 id="moderation">8. Reports and moderation</h2>
        <p>
            You can report content or users through the <a href="{{ route('contact') }}">contact form</a>. We may review reported content and, where it breaks
            these terms or the law, remove it, limit features, or suspend or close the accounts involved. Where practical we will tell you why.
        </p>

        <h2 id="notifications">9. Notifications and emails</h2>
        <p>
            We send emails that are necessary to run your account, such as email verification and password reset links. Activity notifications
            (new followers, collaboration requests, messages and commission updates) appear in the app and, if you keep email notifications on, by
            email as well. You can change these preferences at any time in Settings.
        </p>

        <h2 id="ending">10. Closing your account</h2>
        <p>
            You may delete your account at any time from Settings. This permanently removes your profile, portfolio and the projects you own. We may
            suspend or close accounts that seriously or repeatedly break these terms.
        </p>

        <h2 id="liability">11. Disclaimers and liability</h2>
        <p>
            {{ $brand }} is provided "as is". We work to keep it available and secure, but we can't promise it will always be uninterrupted or
            error-free, and we are not responsible for the content users post, for agreements made between users, or for work delivered or not delivered
            through collaborations or commissions. To the extent the law allows, we are not liable for indirect or consequential losses. Nothing in these
            terms limits rights you have under laws that can't be excluded.
        </p>

        <h2 id="changes">12. Changes and contact</h2>
        <p>
            We may update these terms as the platform evolves. When we make meaningful changes, we will update the date at the top of this page and, where
            appropriate, let you know in the app. Questions about these terms? <a href="{{ route('contact') }}">Send us a message</a>.
        </p>
    </x-marketing.legal-page>
</x-layouts.public>
