<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportSqlite extends Command
{
    /**
     * Tables that are rebuilt by the application and not worth moving.
     *
     * @var list<string>
     */
    private const SKIPPED = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:import-sqlite {file : SQLite 資料庫檔案}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '把 SQLite 檔案的資料搬進目前的資料庫；目前的資料庫必須是剛 migrate 完的空資料庫';

    /**
     * Execute the console command.
     *
     * The file is only read. Everything is written in one transaction, so a failure leaves the target empty.
     */
    public function handle(): int
    {
        $file = realpath((string) $this->argument('file'));

        if ($file === false) {
            $this->error('找不到這個檔案。');

            return self::FAILURE;
        }

        config(['database.connections.import' => ['driver' => 'sqlite', 'database' => $file, 'prefix' => '']]);
        $source = DB::connection('import');
        $target = DB::connection();

        if ($this->migrations($source) !== $this->migrations($target)) {
            $this->error('兩邊的 migration 不一致。請先對兩個資料庫都執行 migrate。');

            return self::FAILURE;
        }

        $tables = array_values(array_diff(Schema::connection('import')->getTableListing(schemaQualified: false), self::SKIPPED));

        foreach ($tables as $table) {
            if ($target->table($table)->exists()) {
                $this->error("目前的資料庫裡，{$table} 已經有資料，沒有搬移任何內容。");

                return self::FAILURE;
            }
        }

        $counts = $target->transaction(fn (): array => array_map(
            fn (string $table): array => [$table, $this->copy($source, $target, $table)],
            $this->parentsFirst($tables),
        ));
        DB::purge('import');
        $this->table(['資料表', '筆數'], $counts);

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function migrations(Connection $connection): array
    {
        return $connection->table('migrations')->orderBy('migration')->pluck('migration')->all();
    }

    /**
     * Order the tables so that every row's parent exists before it is written.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function parentsFirst(array $tables): array
    {
        $ordered = [];
        $visit = function (string $table) use (&$visit, &$ordered, $tables): void {
            if (in_array($table, $ordered, true) || ! in_array($table, $tables, true)) {
                return;
            }

            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] !== $table) {
                    $visit($foreignKey['foreign_table']);
                }
            }

            $ordered[] = $table;
        };
        array_map($visit, $tables);

        return $ordered;
    }

    private function copy(Connection $source, Connection $target, string $table): int
    {
        $rows = $source->table($table)->get()->map(fn (object $row): array => (array) $row);
        $rows->chunk(50)->each(fn ($chunk) => $target->table($table)->insert($chunk->values()->all()));
        $copied = $target->table($table)->count();

        if ($copied !== $rows->count()) {
            throw new \RuntimeException("{$table} 應有 {$rows->count()} 筆，實際寫入 {$copied} 筆。");
        }

        return $copied;
    }
}
