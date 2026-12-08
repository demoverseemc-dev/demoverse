<?php

namespace App\Support;

use App\Models\User;

/**
 * Reusable plan checks: what a user's current plan allows, from config/premium.php.
 *
 * Usage: Entitlements::for($user)->limit('pinned_projects'), ->isPremium(), ->storageRemaining().
 * Every limit is enforced on the server; the browser only mirrors these values for friendlier messages.
 */
class Entitlements
{
    private ?int $storageUsedCache = null;

    public function __construct(public readonly ?User $user) {}

    public static function for(?User $user): self
    {
        return new self($user);
    }

    public function isPremium(): bool
    {
        return $this->user?->isPremium() === true;
    }

    /** "premium" or "free". */
    public function plan(): string
    {
        return $this->isPremium() ? 'premium' : 'free';
    }

    public function planLabel(): string
    {
        return (string) config('premium.plans.'.$this->plan().'.label');
    }

    public function limit(string $key): mixed
    {
        return config('premium.plans.'.$this->plan().'.'.$key);
    }

    public function hasAdvancedAnalytics(): bool
    {
        return $this->limit('analytics') === 'advanced';
    }

    /**
     * A yes/no plan feature, e.g. "animated_avatar" or "profile_customization".
     */
    public function allows(string $feature): bool
    {
        return (bool) $this->limit($feature);
    }

    public function photosPerProject(): int
    {
        return (int) $this->limit('photos_per_project');
    }

    public function videoMaxSeconds(): int
    {
        return (int) $this->limit('video_max_seconds');
    }

    public function videoMaxBytes(): int
    {
        return (int) $this->limit('video_max_bytes');
    }

    public function storageLimit(): int
    {
        return (int) $this->limit('storage_bytes');
    }

    /**
     * Bytes the user's stored uploads take up (every kept upload, attached or awaiting a form).
     */
    public function storageUsed(): int
    {
        if ($this->user === null) {
            return 0;
        }

        return $this->storageUsedCache ??= (int) $this->user->uploads()->sum('size');
    }

    public function storageRemaining(): int
    {
        return max(0, $this->storageLimit() - $this->storageUsed());
    }

    public function isOverStorage(): bool
    {
        return $this->storageUsed() > $this->storageLimit();
    }

    /** 0–100 for progress bars (capped at 100 even when over the allowance). */
    public function storagePercent(): int
    {
        $limit = $this->storageLimit();

        return $limit > 0 ? (int) min(100, round($this->storageUsed() / $limit * 100)) : 100;
    }

    /**
     * Values exposed to the browser for client-side pre-checks.
     *
     * @return array{plan: string, storage_limit: int, storage_used: int, storage_remaining: int, pinned_projects: int, photos_per_project: int, video_max_seconds: int, video_max_bytes: int, upgrade_url: string}
     */
    public function toClient(): array
    {
        return [
            'plan' => $this->plan(),
            'storage_limit' => $this->storageLimit(),
            'storage_used' => $this->storageUsed(),
            'storage_remaining' => $this->storageRemaining(),
            'pinned_projects' => (int) $this->limit('pinned_projects'),
            'photos_per_project' => $this->photosPerProject(),
            'video_max_seconds' => $this->videoMaxSeconds(),
            'video_max_bytes' => $this->videoMaxBytes(),
            'upgrade_url' => route('premium.show'),
        ];
    }

    /** "3 min", "15 min", "90 sec". */
    public static function duration(int $seconds): string
    {
        return $seconds >= 60 && $seconds % 60 === 0 ? ($seconds / 60).' min' : $seconds.' sec';
    }

    /** The Premium storage allowance as text, e.g. "20 GB". */
    public static function premiumStorageLabel(): string
    {
        return self::bytes((int) config('premium.plans.premium.storage_bytes'));
    }

    /**
     * Human-readable size in binary units without trailing zeros: "0 B", "1.5 MB", "20 GB".
     * (Number::fileSize() needs the intl extension, which is not guaranteed on the server.)
     */
    public static function bytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = max(0, $bytes);
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        $formatted = rtrim(rtrim(number_format($value, $unit >= 3 ? 2 : 1, '.', ''), '0'), '.');

        return $formatted.' '.$units[$unit];
    }
}
