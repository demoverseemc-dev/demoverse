<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Copies every record from the local SQLite database into another (already migrated) database, typically
 * the production PostgreSQL database. It never deletes, truncates or overwrites anything: rows whose key
 * already exists in the target are skipped, so the copy can be re-run safely after an interruption.
 */
#[Signature('demoverse:copy-database
    {--sqlite= : Path to the SQLite file to copy from (default: the "sqlite" connection)}
    {--from= : Source connection name, instead of --sqlite}
    {--to= : Target connection name (default: the default connection, e.g. pgsql)}
    {--chunk=500 : Rows per insert}
    {--dry-run : Only check the target and report what would be copied}')]
#[Description('Copy all records from SQLite into the (migrated) production database without deleting or overwriting anything')]
class CopyDatabase extends Command
{
    /**
     * Transient tables that are never copied: users simply sign in again and queues start empty.
     *
     * @var list<string>
     */
    private const SKIPPED_TABLES = [
        'migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
    ];

    private const SOURCE_CONNECTION = 'demoverse_copy_source';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $source = $this->sourceConnection();
        $target = DB::connection($this->option('to') ?: config('database.default'));

        if ($source === null) {
            return self::FAILURE;
        }

        if ($source->getDatabaseName() === $target->getDatabaseName() && $source->getDriverName() === $target->getDriverName()) {
            $this->error('The source and target are the same database.');

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('From', $source->getDriverName().' · '.$source->getDatabaseName());
        $this->components->twoColumnDetail('To', $target->getDriverName().' · '.$target->getDatabaseName());

        if (! $this->targetIsMigrated($source, $target)) {
            return self::FAILURE;
        }

        $tables = $this->orderedTables($source, $target);

        if ($tables === null || ! $this->preflight($source, $target, $tables)) {
            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->components->info('Dry run: nothing was written.');

            return self::SUCCESS;
        }

        foreach ($tables as $table) {
            try {
                $inserted = $this->copyTable($source, $target, $table);
            } catch (Throwable $exception) {
                $this->components->error("Copying {$table} failed: {$exception->getMessage()}");
                $this->line('Nothing in the source was changed. Fix the problem and run the command again; rows already copied are skipped.');

                return self::FAILURE;
            }

            $this->components->twoColumnDetail($table, "{$inserted} copied");
        }

        $this->resetSequences($target, $tables);

        return $this->verify($source, $target, $tables) ? self::SUCCESS : self::FAILURE;
    }

    private function sourceConnection(): ?Connection
    {
        if ($from = $this->option('from')) {
            return DB::connection($from);
        }

        $path = $this->option('sqlite') ?: config('database.connections.sqlite.database');

        if (! is_string($path) || ! is_file($path)) {
            $this->error('SQLite file not found: '.(is_string($path) ? $path : '(none)'));

            return null;
        }

        config(['database.connections.'.self::SOURCE_CONNECTION => [
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        return DB::connection(self::SOURCE_CONNECTION);
    }

    /**
     * The target must already have the same schema: every migration the source ran must have run there too.
     */
    private function targetIsMigrated(Connection $source, Connection $target): bool
    {
        if (! $target->getSchemaBuilder()->hasTable('migrations')) {
            $this->error('The target database is not migrated. Run `php artisan migrate --force` against it first.');

            return false;
        }

        $missing = $source->table('migrations')->pluck('migration')
            ->diff($target->table('migrations')->pluck('migration'));

        if ($missing->isNotEmpty()) {
            $this->error('The target is missing migrations the source has run. Run `php artisan migrate --force` against it first:');
            $missing->each(fn (string $migration) => $this->line("  - {$migration}"));

            return false;
        }

        return true;
    }

    /**
     * Source tables in foreign-key order (parents before children), so constraints hold while inserting.
     *
     * @return list<string>|null
     */
    private function orderedTables(Connection $source, Connection $target): ?array
    {
        $tables = collect($source->getSchemaBuilder()->getTables())
            ->pluck('name')
            ->reject(fn (string $name) => in_array($name, self::SKIPPED_TABLES, true) || str_starts_with($name, 'sqlite_'))
            ->values();

        $missing = $tables->reject(fn (string $name) => $target->getSchemaBuilder()->hasTable($name));

        if ($missing->isNotEmpty()) {
            $this->error('These tables do not exist in the target: '.$missing->implode(', '));

            return null;
        }

        $parents = $tables->mapWithKeys(fn (string $name) => [$name => collect($target->getSchemaBuilder()->getForeignKeys($name))
            ->pluck('foreign_table')
            ->reject(fn (string $parent) => $parent === $name)
            ->intersect($tables)
            ->values()
            ->all()]);

        $ordered = [];

        while (count($ordered) < $tables->count()) {
            $ready = $tables->reject(fn (string $name) => in_array($name, $ordered, true))
                ->filter(fn (string $name) => array_diff($parents[$name], $ordered) === []);

            // A foreign-key cycle: fall back to name order for what is left (inserts may then need a retry).
            if ($ready->isEmpty()) {
                $ready = $tables->reject(fn (string $name) => in_array($name, $ordered, true));
            }

            array_push($ordered, ...$ready->sort()->values()->all());
        }

        return $ordered;
    }

    /**
     * Report row counts and stop when a column is missing in the target or a value would not fit there
     * (SQLite does not enforce string lengths, PostgreSQL does).
     *
     * @param  list<string>  $tables
     */
    private function preflight(Connection $source, Connection $target, array $tables): bool
    {
        $problems = [];
        $rows = [];

        foreach ($tables as $table) {
            $targetColumns = collect($target->getSchemaBuilder()->getColumns($table))->keyBy('name');

            foreach ($source->getSchemaBuilder()->getColumnListing($table) as $column) {
                $definition = $targetColumns->get($column);

                if ($definition === null) {
                    $problems[] = "{$table}.{$column} does not exist in the target";

                    continue;
                }

                if (preg_match('/^(?:character varying|varchar|character|char|nvarchar|nchar)\((\d+)\)/i', $definition['type'], $match)) {
                    $longest = (int) $source->table($table)->max(DB::raw('length('.$source->getQueryGrammar()->wrap($column).')'));

                    if ($longest > (int) $match[1]) {
                        $problems[] = "{$table}.{$column} has a value of {$longest} characters; the target allows {$match[1]}";
                    }
                }
            }

            $rows[] = [$table, $source->table($table)->count(), $target->table($table)->count()];
        }

        $this->table(['Table', 'Rows in source', 'Rows already in target'], $rows);

        foreach ($problems as $problem) {
            $this->components->error($problem);
        }

        return $problems === [];
    }

    private function copyTable(Connection $source, Connection $target, string $table): int
    {
        $booleans = collect($target->getSchemaBuilder()->getColumns($table))
            ->filter(fn (array $column) => in_array(strtolower($column['type_name']), ['bool', 'boolean'], true))
            ->pluck('name')
            ->all();

        $order = $this->orderColumns($source, $table);
        $chunk = max(1, (int) $this->option('chunk'));
        $inserted = 0;

        $target->transaction(function () use ($source, $target, $table, $booleans, $order, $chunk, &$inserted) {
            $query = $source->table($table);

            foreach ($order as $column) {
                $query->orderBy($column);
            }

            $query->chunk($chunk, function ($rows) use ($target, $table, $booleans, &$inserted) {
                $records = $rows->map(function (object $row) use ($booleans) {
                    $record = (array) $row;

                    foreach ($booleans as $column) {
                        if (array_key_exists($column, $record) && $record[$column] !== null) {
                            $record[$column] = (bool) $record[$column];
                        }
                    }

                    return $record;
                })->all();

                $inserted += $target->table($table)->insertOrIgnore($records);
            });
        });

        return $inserted;
    }

    /**
     * Primary-key columns (or every column) so chunked reads are stable.
     *
     * @return list<string>
     */
    private function orderColumns(Connection $source, string $table): array
    {
        $primary = collect($source->getSchemaBuilder()->getIndexes($table))->firstWhere('primary', true);

        return $primary['columns'] ?? $source->getSchemaBuilder()->getColumnListing($table);
    }

    /**
     * PostgreSQL id sequences do not move when ids are inserted explicitly; point them past the copied rows.
     *
     * @param  list<string>  $tables
     */
    private function resetSequences(Connection $target, array $tables): void
    {
        if ($target->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($tables as $table) {
            $increments = collect($target->getSchemaBuilder()->getColumns($table))->firstWhere('auto_increment', true);

            if ($increments === null) {
                continue;
            }

            $column = $increments['name'];
            $wrappedTable = $target->getQueryGrammar()->wrapTable($table);
            $wrappedColumn = $target->getQueryGrammar()->wrap($column);

            $target->statement(
                "select setval(pg_get_serial_sequence(?, ?), coalesce((select max({$wrappedColumn}) from {$wrappedTable}), 1), (select count(*) > 0 from {$wrappedTable}))",
                [$table, $column],
            );
        }
    }

    /**
     * @param  list<string>  $tables
     */
    private function verify(Connection $source, Connection $target, array $tables): bool
    {
        $short = collect($tables)
            ->map(fn (string $table) => [$table, $source->table($table)->count(), $target->table($table)->count()])
            ->filter(fn (array $counts) => $counts[2] < $counts[1]);

        if ($short->isNotEmpty()) {
            $this->components->warn('Some tables have fewer rows in the target than in the source (rows that clashed with an existing unique value were skipped):');
            $this->table(['Table', 'Source', 'Target'], $short->values()->all());

            return false;
        }

        $this->components->info('Every source row is present in the target. The source database was not modified.');

        return true;
    }
}
