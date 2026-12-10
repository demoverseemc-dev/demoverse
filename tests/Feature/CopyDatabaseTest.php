<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CopyDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private string $targetPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->targetPath = tempnam(sys_get_temp_dir(), 'dv-copy-').'.sqlite';
        touch($this->targetPath);

        config(['database.connections.copy_target' => [
            'driver' => 'sqlite',
            'database' => $this->targetPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
    }

    protected function tearDown(): void
    {
        DB::purge('copy_target');
        @unlink($this->targetPath);

        parent::tearDown();
    }

    public function test_every_record_is_copied_with_its_id_and_the_source_is_untouched(): void
    {
        $this->migrateTarget();
        $owner = User::factory()->create(['name' => 'Owner']);
        $member = User::factory()->unverified()->create();
        $project = Project::factory()->published()->create(['user_id' => $owner->id]);
        $owner->following()->attach($member->id);
        $conversation = Conversation::between($owner, $member);
        $conversation->messages()->create(['user_id' => $owner->id, 'body' => 'Hello']);
        $sourceUsers = DB::table('users')->orderBy('id')->get();

        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target'])
            ->expectsOutputToContain('Every source row is present in the target')
            ->assertSuccessful();

        $target = DB::connection('copy_target');
        $this->assertEquals($sourceUsers, $target->table('users')->orderBy('id')->get());
        $this->assertSame($project->title, $target->table('projects')->where('id', $project->id)->value('title'));
        $this->assertSame(1, $target->table('follows')->count());
        $this->assertSame('Hello', $target->table('messages')->value('body'));
        $this->assertSame(DB::table('profiles')->count(), $target->table('profiles')->count());
        $this->assertEquals($sourceUsers, DB::table('users')->orderBy('id')->get());
    }

    public function test_running_it_again_skips_rows_that_are_already_copied(): void
    {
        $this->migrateTarget();
        User::factory()->count(2)->create();

        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target'])->assertSuccessful();
        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target'])
            ->expectsOutputToContain('Every source row is present in the target')
            ->assertSuccessful();

        $this->assertSame(2, DB::connection('copy_target')->table('users')->count());
    }

    public function test_existing_target_rows_are_never_overwritten(): void
    {
        $this->migrateTarget();
        $user = User::factory()->create(['name' => 'Source name']);
        DB::connection('copy_target')->table('users')->insert(
            ['name' => 'Already there'] + collect((array) DB::table('users')->find($user->id))->except('name')->all(),
        );

        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target'])->assertSuccessful();

        $this->assertSame('Already there', DB::connection('copy_target')->table('users')->value('name'));
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $this->migrateTarget();
        User::factory()->create();

        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target', '--dry-run' => true])
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        $this->assertSame(0, DB::connection('copy_target')->table('users')->count());
    }

    public function test_an_unmigrated_target_is_refused(): void
    {
        User::factory()->create();

        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target'])
            ->expectsOutputToContain('not migrated')
            ->assertFailed();
    }

    public function test_a_target_missing_migrations_is_refused(): void
    {
        $this->migrateTarget();
        DB::connection('copy_target')->table('migrations')->where('migration', 'like', '%premium_phase_two%')->delete();

        $this->artisan('demoverse:copy-database', ['--from' => 'sqlite', '--to' => 'copy_target'])
            ->expectsOutputToContain('missing migrations')
            ->assertFailed();

        $this->assertSame(0, DB::connection('copy_target')->table('users')->count());
    }

    public function test_a_missing_sqlite_file_is_reported(): void
    {
        $this->artisan('demoverse:copy-database', ['--sqlite' => base_path('nope/missing.sqlite')])
            ->expectsOutputToContain('SQLite file not found')
            ->assertFailed();
    }

    private function migrateTarget(): void
    {
        Artisan::call('migrate', ['--database' => 'copy_target', '--force' => true]);
    }
}
