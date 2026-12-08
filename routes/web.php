<?php

use App\Http\Controllers\Admin\PremiumAdminController;
use App\Http\Controllers\Admin\VerificationAdminController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\CollaborationRequestController;
use App\Http\Controllers\CommissionOfferingController;
use App\Http\Controllers\CommissionRequestController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\GroupConversationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MessageAttachmentController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MessageReactionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayMongoWebhookController;
use App\Http\Controllers\PortfolioItemController;
use App\Http\Controllers\PremiumController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileStyleController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMediaController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\ProjectPinController;
use App\Http\Controllers\ProjectVideoController;
use App\Http\Controllers\SavedProjectController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\VerificationRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::view('/faq', 'pages.faq')->name('faq');
Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('/explore', ExploreController::class)->name('explore');

// Premium plans (guests can compare plans; buying requires an account).
Route::get('/premium', [PremiumController::class, 'show'])->name('premium.show');

// PayMongo webhooks: authenticated by the Paymongo-Signature header, so exempt from CSRF (bootstrap/app.php).
Route::post('/webhooks/paymongo', PayMongoWebhookController::class)->middleware('throttle:120,1')->name('webhooks.paymongo');

/*
|--------------------------------------------------------------------------
| Authenticated + verified area
|--------------------------------------------------------------------------
| Declared before the public {slug} routes so /projects/create etc. win.
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile (the signed-in user's own)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Uploads (step 1 of two-step image uploads; returns JSON {id, url})
    Route::post('/uploads', [UploadController::class, 'store'])->middleware('throttle:uploads')->name('uploads.store');

    // Portfolio
    Route::get('/portfolio/create', [PortfolioItemController::class, 'create'])->name('portfolio.create');
    Route::post('/portfolio', [PortfolioItemController::class, 'store'])->name('portfolio.store');
    Route::get('/portfolio/{portfolioItem}/edit', [PortfolioItemController::class, 'edit'])->name('portfolio.edit');
    Route::put('/portfolio/{portfolioItem}', [PortfolioItemController::class, 'update'])->name('portfolio.update');
    Route::delete('/portfolio/{portfolioItem}', [PortfolioItemController::class, 'destroy'])->name('portfolio.destroy');

    // Projects
    Route::get('/my/projects', [ProjectController::class, 'mine'])->name('projects.mine');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{project}/publish', [ProjectController::class, 'publish'])->name('projects.publish');
    Route::get('/projects/{project}/manage', [ProjectController::class, 'manage'])->name('projects.manage');
    Route::post('/projects/{project}/bookmark', [SavedProjectController::class, 'toggle'])->middleware('throttle:actions')->name('projects.bookmark');
    Route::post('/projects/{project}/pin', [ProjectPinController::class, 'toggle'])->middleware('throttle:actions')->name('projects.pin');
    Route::get('/saved', [SavedProjectController::class, 'index'])->name('saved.index');

    // Project gallery: photos (plan-limited per project) and chunked video uploads.
    Route::post('/projects/{project}/media/photos', [ProjectMediaController::class, 'storePhoto'])->middleware('throttle:uploads')->name('projects.media.photos.store');
    Route::put('/projects/{project}/media/order', [ProjectMediaController::class, 'reorder'])->middleware('throttle:actions')->name('projects.media.reorder');
    Route::patch('/projects/{project}/media/{media}', [ProjectMediaController::class, 'update'])->middleware('throttle:actions')->name('projects.media.update');
    Route::delete('/projects/{project}/media/{media}', [ProjectMediaController::class, 'destroy'])->middleware('throttle:actions')->name('projects.media.destroy');
    Route::post('/projects/{project}/videos', [ProjectVideoController::class, 'start'])->middleware('throttle:uploads')->name('projects.videos.start');
    Route::post('/projects/{project}/videos/{upload}/chunks', [ProjectVideoController::class, 'chunk'])->middleware('throttle:video-chunks')->name('projects.videos.chunk');
    Route::post('/projects/{project}/videos/{upload}/complete', [ProjectVideoController::class, 'complete'])->middleware('throttle:uploads')->name('projects.videos.complete');
    Route::delete('/projects/{project}/videos/{upload}', [ProjectVideoController::class, 'cancel'])->name('projects.videos.cancel');

    // Collaboration requests + team
    Route::post('/projects/{project}/requests', [CollaborationRequestController::class, 'store'])->middleware('throttle:actions')->name('collaboration-requests.store');
    Route::patch('/collaboration-requests/{collaborationRequest}', [CollaborationRequestController::class, 'update'])->name('collaboration-requests.update');
    Route::delete('/collaboration-requests/{collaborationRequest}', [CollaborationRequestController::class, 'destroy'])->name('collaboration-requests.destroy');
    Route::patch('/projects/{project}/members/{member}', [ProjectMemberController::class, 'update'])->name('projects.members.update');
    Route::delete('/projects/{project}/members/{member}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');

    // Following
    Route::post('/artists/{user}/follow', [FollowController::class, 'toggle'])->middleware('throttle:actions')->name('artists.follow');

    // Commissions
    Route::get('/my/commissions', [CommissionOfferingController::class, 'manage'])->name('commissions.manage');
    Route::get('/commissions/create', [CommissionOfferingController::class, 'create'])->name('commissions.create');
    Route::post('/commissions', [CommissionOfferingController::class, 'store'])->name('commissions.store');
    Route::get('/commissions/{offering}/edit', [CommissionOfferingController::class, 'edit'])->name('commissions.edit');
    Route::put('/commissions/{offering}', [CommissionOfferingController::class, 'update'])->name('commissions.update');
    Route::delete('/commissions/{offering}', [CommissionOfferingController::class, 'destroy'])->name('commissions.destroy');
    Route::post('/commissions/{offering}/requests', [CommissionRequestController::class, 'store'])->middleware('throttle:actions')->name('commission-requests.store');
    Route::get('/commission-requests/{commissionRequest}', [CommissionRequestController::class, 'show'])->name('commission-requests.show');
    Route::patch('/commission-requests/{commissionRequest}', [CommissionRequestController::class, 'update'])->name('commission-requests.update');
    Route::post('/commission-requests/{commissionRequest}/feedback', [CommissionRequestController::class, 'feedback'])->name('commission-requests.feedback');

    // Messages (polling JSON endpoints; no websocket server required)
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/start/{user}', [MessageController::class, 'start'])->name('messages.start');
    Route::get('/messages/inbox', [MessageController::class, 'inbox'])->name('messages.inbox');
    Route::get('/messages/people', [MessageController::class, 'people'])->name('messages.people');
    Route::get('/messages/attachments/{attachment}', [MessageAttachmentController::class, 'show'])->whereNumber('attachment')->name('messages.attachments.show');
    Route::post('/messages/groups', [GroupConversationController::class, 'store'])->middleware('throttle:actions')->name('messages.groups.store');

    Route::whereNumber('conversation')->group(function () {
        Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{conversation}', [MessageController::class, 'store'])->middleware('throttle:messages')->name('messages.store');
        Route::get('/messages/{conversation}/poll', [MessageController::class, 'poll'])->name('messages.poll');
        Route::post('/messages/{conversation}/messages/{message}/reactions', [MessageReactionController::class, 'toggle'])
            ->scopeBindings()->whereNumber('message')->middleware('throttle:actions')->name('messages.reactions.toggle');

        // Group conversations (authorized in GroupConversationController via ConversationPolicy)
        Route::get('/messages/{conversation}/avatar', [GroupConversationController::class, 'avatar'])->name('messages.groups.avatar');
        Route::get('/messages/{conversation}/members', [GroupConversationController::class, 'members'])->name('messages.groups.members');
        Route::post('/messages/{conversation}/details', [GroupConversationController::class, 'update'])->middleware('throttle:actions')->name('messages.groups.update');
        Route::post('/messages/{conversation}/members', [GroupConversationController::class, 'addMembers'])->middleware('throttle:actions')->name('messages.groups.members.add');
        Route::delete('/messages/{conversation}/members/{user}', [GroupConversationController::class, 'removeMember'])->middleware('throttle:actions')->name('messages.groups.members.remove');
        Route::patch('/messages/{conversation}/members/{user}', [GroupConversationController::class, 'changeRole'])->middleware('throttle:actions')->name('messages.groups.members.role');
        Route::post('/messages/{conversation}/leave', [GroupConversationController::class, 'leave'])->middleware('throttle:actions')->name('messages.groups.leave');
    });

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Settings (account security — password, 2FA — uses Fortify's /user/* routes)
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences');
    Route::put('/settings/privacy', [SettingsController::class, 'updatePrivacy'])->name('settings.privacy');
    Route::put('/settings/appearance', [SettingsController::class, 'updateAppearance'])->name('settings.appearance');
    Route::put('/settings/theme', [SettingsController::class, 'updateTheme'])->middleware('throttle:actions')->name('settings.theme');
    Route::put('/settings/profile-style', [ProfileStyleController::class, 'update'])->name('settings.profile-style.update');
    Route::delete('/settings/profile-style', [ProfileStyleController::class, 'reset'])->name('settings.profile-style.reset');
    Route::post('/settings/verification', [VerificationRequestController::class, 'store'])->middleware('throttle:actions')->name('settings.verification.store');
    Route::post('/settings/verification/{verificationRequest}/cancel', [VerificationRequestController::class, 'cancel'])->middleware('throttle:actions')->name('settings.verification.cancel');
    Route::delete('/settings/account', [SettingsController::class, 'destroyAccount'])->name('settings.account.destroy');

    // Premium checkout (PayMongo). Returning from checkout never activates Premium by itself.
    Route::post('/premium/checkout', [PremiumController::class, 'checkout'])->middleware('throttle:checkout')->name('premium.checkout');
    Route::get('/premium/checkout/{transaction}/return', [PremiumController::class, 'returned'])->name('premium.checkout.return');
    Route::get('/premium/checkout/{transaction}/cancel', [PremiumController::class, 'canceled'])->name('premium.checkout.cancel');
    Route::get('/premium/checkout/{transaction}/status', [PremiumController::class, 'status'])->middleware('throttle:30,1')->name('premium.checkout.status');
    Route::post('/settings/premium/cancel', [SubscriptionController::class, 'cancel'])->middleware('throttle:actions')->name('settings.premium.cancel');
    Route::post('/settings/premium/resume', [SubscriptionController::class, 'resume'])->middleware('throttle:actions')->name('settings.premium.resume');

    // Creator analytics (totals for everyone, trends for Premium).
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Admin area (platform staff only).
    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/premium', [PremiumAdminController::class, 'index'])->name('premium.index');
        Route::post('/premium/users/{user}/grant', [PremiumAdminController::class, 'grant'])->middleware('throttle:actions')->name('premium.grant');
        Route::post('/premium/users/{user}/revoke', [PremiumAdminController::class, 'revoke'])->middleware('throttle:actions')->name('premium.revoke');
        Route::get('/verification', [VerificationAdminController::class, 'index'])->name('verification.index');
        Route::post('/verification/requests/{verificationRequest}/approve', [VerificationAdminController::class, 'approve'])->middleware('throttle:actions')->name('verification.approve');
        Route::post('/verification/requests/{verificationRequest}/reject', [VerificationAdminController::class, 'reject'])->middleware('throttle:actions')->name('verification.reject');
        Route::post('/verification/users/{user}/grant', [VerificationAdminController::class, 'grant'])->middleware('throttle:actions')->name('verification.grant');
        Route::post('/verification/users/{user}/revoke', [VerificationAdminController::class, 'revoke'])->middleware('throttle:actions')->name('verification.revoke');
    });
});

/*
|--------------------------------------------------------------------------
| Public discovery (guests welcome)
|--------------------------------------------------------------------------
*/

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
Route::get('/artists/{user}', [ArtistController::class, 'show'])->name('artists.show');

Route::get('/portfolio/{portfolioItem}', [PortfolioItemController::class, 'show'])->name('portfolio.show');

Route::get('/commissions', [CommissionOfferingController::class, 'index'])->name('commissions.index');
Route::get('/commissions/{offering}', [CommissionOfferingController::class, 'show'])->name('commissions.show');

/*
|--------------------------------------------------------------------------
| Local-only component reference
|--------------------------------------------------------------------------
*/

if (app()->isLocal()) {
    Route::view('/_styleguide', 'dev.styleguide')->name('dev.styleguide');
}
