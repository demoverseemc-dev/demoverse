<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Sakuga;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\ViewErrorBag;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One tracker per request: which Sakuga components the rendered page uses.
        $this->app->scoped(Sakuga::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Production safety: migrate:fresh, migrate:refresh, migrate:reset and db:wipe refuse to run.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Behind a host's TLS terminator the request may look like plain HTTP; links must still be https.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('components.ui.pagination');

        // Error pages (e.g. a 404 for an unknown URL) render without the web middleware that normally shares
        // $errors; form components in the layout still read it. ShareErrorsFromSession overrides this when it runs.
        View::share('errors', new ViewErrorBag);

        /*
         * Case-insensitive "contains" search that treats % and _ in user input literally.
         * An explicit ESCAPE clause is required: SQLite has no default LIKE escape character.
         */
        Builder::macro('whereContains', function (string $column, string $term, string $boolean = 'and') {
            /** @var Builder $this */
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

            return $this->whereRaw('lower('.$this->getGrammar()->wrap($column).') like ? escape \'!\'', [mb_strtolower($pattern)], $boolean);
        });

        Builder::macro('orWhereContains', function (string $column, string $term) {
            /** @var Builder $this */
            return $this->whereContains($column, $term, 'or');
        });

        Blade::directive('sakuga', function (string $expression) {
            return "<?php echo app(\\App\\Support\\Sakuga::class)->use({$expression}); ?>";
        });

        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        // Video chunks: a 500 MB video is ~100 chunks, so allow a steady stream from one member.
        RateLimiter::for('video-chunks', function (Request $request) {
            return Limit::perMinute(240)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('messages', function (Request $request) {
            return Limit::perMinute(40)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('actions', function (Request $request) {
            return Limit::perMinute(90)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Starting a checkout creates a PayMongo session: keep it well below anything abusive.
        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });

        // Platform staff only (users.is_admin, set with `php artisan demoverse:admin`).
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());
    }
}
