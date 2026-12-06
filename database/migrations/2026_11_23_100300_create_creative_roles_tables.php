<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multiple creative roles per profile.
 *
 * - creative_roles: reference data (seeded here so the backfill below can run).
 * - creative_role_profile: pivot, unique per (profile, role).
 * - Backfills every existing profile's single `profiles.creative_role` value into the pivot.
 *
 * The legacy `profiles.creative_role` column is intentionally kept: it now stores the profile's
 * primary (first) role and is kept in sync by Profile::syncCreativeRoles(), so nothing that still
 * reads it breaks. It can be dropped in a later migration once nothing depends on it.
 */
return new class extends Migration
{
    /**
     * Role reference data: slug (matches the App\Enums\CreativeRole values) => name.
     *
     * @var array<string, string>
     */
    private const ROLES = [
        'animator' => 'Animator',
        'game_developer' => 'Game Developer',
        'illustrator' => 'Illustrator',
        '2d_artist' => '2D Artist',
        '3d_artist' => '3D Artist',
        'ui_ux_designer' => 'UI/UX Designer',
        'other' => 'Other',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('creative_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->string('slug', 40)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('creative_role_profile', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creative_role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['profile_id', 'creative_role_id']);
            $table->index('creative_role_id');
        });

        $now = now();
        $order = 0;

        foreach (self::ROLES as $slug => $name) {
            DB::table('creative_roles')->insert([
                'name' => $name,
                'slug' => $slug,
                'sort_order' => $order++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roleIds = DB::table('creative_roles')->pluck('id', 'slug');

        DB::table('profiles')
            ->select(['id', 'creative_role'])
            ->whereNotNull('creative_role')
            ->orderBy('id')
            ->chunkById(500, function ($profiles) use ($roleIds, $now) {
                $rows = [];

                foreach ($profiles as $profile) {
                    $roleId = $roleIds[$profile->creative_role] ?? $roleIds['other'];
                    $rows[] = [
                        'profile_id' => $profile->id,
                        'creative_role_id' => $roleId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('creative_role_profile')->insertOrIgnore($rows);
            });
    }

    /**
     * Reverse the migrations. The legacy column still holds each profile's primary role, so no data is lost.
     */
    public function down(): void
    {
        Schema::dropIfExists('creative_role_profile');
        Schema::dropIfExists('creative_roles');
    }
};
