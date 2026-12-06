<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<array{table: string, column: string, references: string}>
     */
    private array $foreignKeys = [
        // Hierarchy / lookup
        ['table' => 'duns', 'column' => 'parlimen_id', 'references' => 'parlimens'],
        ['table' => 'bahagians', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'units', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'units', 'column' => 'bahagian_id', 'references' => 'bahagians'],
        ['table' => 'subunits', 'column' => 'unit_id', 'references' => 'units'],
        ['table' => 'subunits', 'column' => 'dun_id', 'references' => 'duns'],
        ['table' => 'aktivitis', 'column' => 'program_id', 'references' => 'programs'],
        ['table' => 'butirans', 'column' => 'aktiviti_id', 'references' => 'aktivitis'],
        ['table' => 'program_ptj', 'column' => 'program_id', 'references' => 'programs'],
        ['table' => 'program_ptj', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'jawatan__greds', 'column' => 'jawatan_id', 'references' => 'jawatans'],
        ['table' => 'jawatan__greds', 'column' => 'gred_id', 'references' => 'greds'],
        ['table' => 'jawatan__greds', 'column' => 'kumpulan_id', 'references' => 'kumpulans'],
        ['table' => 'butiran__jawatans', 'column' => 'butiran_id', 'references' => 'butirans'],
        ['table' => 'butiran__jawatans', 'column' => 'jawatan_gred_id', 'references' => 'jawatan__greds'],

        // Users / staff
        ['table' => 'users', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'pegawais', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'pegawais', 'column' => 'bahagian_id', 'references' => 'bahagians'],
        ['table' => 'pegawais', 'column' => 'unit_id', 'references' => 'units'],
        ['table' => 'pegawais', 'column' => 'subunit_id', 'references' => 'subunits'],
        ['table' => 'pegawais', 'column' => 'jawatan_gred_id', 'references' => 'jawatan__greds'],
        ['table' => 'pegawais', 'column' => 'opsyen_pencen_id', 'references' => 'opsyen_pencens'],
        ['table' => 'pegawai_kontraks', 'column' => 'pegawai_id', 'references' => 'pegawais'],
        ['table' => 'pegawai_kontraks', 'column' => 'program_id', 'references' => 'programs'],
        ['table' => 'pegawai_kontraks', 'column' => 'aktiviti_id', 'references' => 'aktivitis'],

        // Waran
        ['table' => 'waran_jawatans', 'column' => 'waran_id', 'references' => 'warans'],
        ['table' => 'waran_jawatans', 'column' => 'waran_tolak_id', 'references' => 'warans'],
        ['table' => 'waran_jawatans', 'column' => 'menggantikan_waran_id', 'references' => 'warans'],
        ['table' => 'waran_jawatans', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'waran_jawatans', 'column' => 'bahagian_id', 'references' => 'bahagians'],
        ['table' => 'waran_jawatans', 'column' => 'unit_id', 'references' => 'units'],
        ['table' => 'waran_jawatans', 'column' => 'subunit_id', 'references' => 'subunits'],
        ['table' => 'waran_jawatans', 'column' => 'aktiviti_id', 'references' => 'aktivitis'],
        ['table' => 'waran_jawatans', 'column' => 'pegawai_id', 'references' => 'pegawais'],
        ['table' => 'waran_jawatans', 'column' => 'jawatan_gred_id', 'references' => 'jawatan__greds'],
        ['table' => 'waran_programs', 'column' => 'waran_id', 'references' => 'warans'],
        ['table' => 'waran_programs', 'column' => 'program_id', 'references' => 'programs'],
        ['table' => 'waran__programs', 'column' => 'waran_id', 'references' => 'warans'],
        ['table' => 'waran__programs', 'column' => 'aktiviti_id', 'references' => 'aktivitis'],
        ['table' => 'waran__programs', 'column' => 'bahagian_id', 'references' => 'bahagians'],

        // Pencen / letak / TBK
        ['table' => 'letak_jawatans', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'letak_jawatans', 'column' => 'jawatan_gred_id', 'references' => 'jawatan__greds'],
        ['table' => 'pencens', 'column' => 'ptj_id', 'references' => 'ptjs'],
        ['table' => 'pencens', 'column' => 'jawatan_gred_id', 'references' => 'jawatan__greds'],
        ['table' => 'pencens', 'column' => 'opsyen_pencen_id', 'references' => 'opsyen_pencens'],
        ['table' => 'pencens', 'column' => 'jenis_pencen_id', 'references' => 'jenis_pencens'],
        ['table' => 'tbks', 'column' => 'pegawai_id', 'references' => 'pegawais'],
        ['table' => 'tbks', 'column' => 'waran_jawatan_id', 'references' => 'waran_jawatans'],
    ];

    /**
     * Columns that still need bigint unsigned alignment on MySQL.
     *
     * @var list<array{table: string, column: string, nullable: bool}>
     */
    private array $columnsToWiden = [
        ['table' => 'duns', 'column' => 'parlimen_id', 'nullable' => false],
        ['table' => 'bahagians', 'column' => 'ptj_id', 'nullable' => false],
        ['table' => 'subunits', 'column' => 'unit_id', 'nullable' => false],
        ['table' => 'subunits', 'column' => 'dun_id', 'nullable' => true],
        ['table' => 'aktivitis', 'column' => 'program_id', 'nullable' => false],
        ['table' => 'butirans', 'column' => 'aktiviti_id', 'nullable' => false],
        ['table' => 'jawatan__greds', 'column' => 'jawatan_id', 'nullable' => false],
        ['table' => 'jawatan__greds', 'column' => 'gred_id', 'nullable' => false],
        ['table' => 'jawatan__greds', 'column' => 'kumpulan_id', 'nullable' => true],
        ['table' => 'butiran__jawatans', 'column' => 'butiran_id', 'nullable' => false],
        ['table' => 'butiran__jawatans', 'column' => 'jawatan_gred_id', 'nullable' => false],
        ['table' => 'users', 'column' => 'ptj_id', 'nullable' => false],
        ['table' => 'pegawais', 'column' => 'ptj_id', 'nullable' => false],
        ['table' => 'pegawais', 'column' => 'bahagian_id', 'nullable' => true],
        ['table' => 'pegawais', 'column' => 'unit_id', 'nullable' => true],
        ['table' => 'pegawais', 'column' => 'subunit_id', 'nullable' => true],
        ['table' => 'pegawais', 'column' => 'jawatan_gred_id', 'nullable' => false],
        ['table' => 'pegawais', 'column' => 'opsyen_pencen_id', 'nullable' => true],
        ['table' => 'pegawai_kontraks', 'column' => 'pegawai_id', 'nullable' => false],
        ['table' => 'pegawai_kontraks', 'column' => 'program_id', 'nullable' => true],
        ['table' => 'pegawai_kontraks', 'column' => 'aktiviti_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'waran_id', 'nullable' => false],
        ['table' => 'waran_jawatans', 'column' => 'waran_tolak_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'ptj_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'bahagian_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'unit_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'subunit_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'aktiviti_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'pegawai_id', 'nullable' => true],
        ['table' => 'waran_jawatans', 'column' => 'jawatan_gred_id', 'nullable' => true],
        ['table' => 'waran_programs', 'column' => 'waran_id', 'nullable' => false],
        ['table' => 'waran_programs', 'column' => 'program_id', 'nullable' => false],
        ['table' => 'waran__programs', 'column' => 'waran_id', 'nullable' => false],
        ['table' => 'waran__programs', 'column' => 'aktiviti_id', 'nullable' => false],
        ['table' => 'waran__programs', 'column' => 'bahagian_id', 'nullable' => false],
        ['table' => 'letak_jawatans', 'column' => 'ptj_id', 'nullable' => false],
        ['table' => 'letak_jawatans', 'column' => 'jawatan_gred_id', 'nullable' => false],
        ['table' => 'pencens', 'column' => 'ptj_id', 'nullable' => false],
        ['table' => 'pencens', 'column' => 'jawatan_gred_id', 'nullable' => false],
        ['table' => 'pencens', 'column' => 'opsyen_pencen_id', 'nullable' => true],
        ['table' => 'pencens', 'column' => 'jenis_pencen_id', 'nullable' => false],
        ['table' => 'tbks', 'column' => 'pegawai_id', 'nullable' => false],
        ['table' => 'tbks', 'column' => 'waran_jawatan_id', 'nullable' => false],
    ];

    public function up(): void
    {
        if (! $this->isMysql()) {
            return;
        }

        $this->cleanOrphans();
        $this->assertNoRequiredOrphansRemain();
        $this->widenColumns();
        $this->addForeignKeys();
    }

    public function down(): void
    {
        if (! $this->isMysql()) {
            return;
        }

        foreach (array_reverse($this->foreignKeys) as $fk) {
            if (! Schema::hasTable($fk['table']) || ! Schema::hasColumn($fk['table'], $fk['column'])) {
                continue;
            }

            $name = $this->foreignKeyName($fk['table'], $fk['column']);

            if (! $this->foreignKeyExists($fk['table'], $name)) {
                continue;
            }

            Schema::table($fk['table'], function (Blueprint $table) use ($name) {
                $table->dropForeign($name);
            });
        }
    }

    private function isMysql(): bool
    {
        return Schema::getConnection()->getDriverName() === 'mysql';
    }

    private function cleanOrphans(): void
    {
        // Nullable bad refs first.
        $this->nullOrphans('units', 'ptj_id', 'ptjs');
        $this->nullOrphans('units', 'bahagian_id', 'bahagians');
        $this->nullOrphans('pegawais', 'subunit_id', 'subunits');
        $this->nullOrphans('pegawais', 'bahagian_id', 'bahagians');
        $this->nullOrphans('pegawais', 'unit_id', 'units');
        $this->nullOrphans('pegawais', 'opsyen_pencen_id', 'opsyen_pencens');
        $this->nullOrphans('waran_jawatans', 'ptj_id', 'ptjs');
        $this->nullOrphans('waran_jawatans', 'bahagian_id', 'bahagians');
        $this->nullOrphans('waran_jawatans', 'unit_id', 'units');
        $this->nullOrphans('waran_jawatans', 'subunit_id', 'subunits');
        $this->nullOrphans('waran_jawatans', 'aktiviti_id', 'aktivitis');
        $this->nullOrphans('waran_jawatans', 'pegawai_id', 'pegawais');
        $this->nullOrphans('waran_jawatans', 'jawatan_gred_id', 'jawatan__greds');
        $this->nullOrphans('waran_jawatans', 'waran_tolak_id', 'warans');
        $this->nullOrphans('waran_jawatans', 'menggantikan_waran_id', 'warans');
        $this->nullOrphans('subunits', 'dun_id', 'duns');
        $this->nullOrphans('jawatan__greds', 'kumpulan_id', 'kumpulans');
        $this->nullOrphans('pegawai_kontraks', 'program_id', 'programs');
        $this->nullOrphans('pegawai_kontraks', 'aktiviti_id', 'aktivitis');
        $this->nullOrphans('pencens', 'opsyen_pencen_id', 'opsyen_pencens');

        // Clear dependents of rows we will delete.
        DB::table('units')
            ->whereIn('bahagian_id', function ($query) {
                $query->select('b.id')
                    ->from('bahagians as b')
                    ->leftJoin('ptjs as p', 'p.id', '=', 'b.ptj_id')
                    ->whereNull('p.id');
            })
            ->update(['bahagian_id' => null]);

        DB::table('waran_jawatans')
            ->whereIn('bahagian_id', function ($query) {
                $query->select('b.id')
                    ->from('bahagians as b')
                    ->leftJoin('ptjs as p', 'p.id', '=', 'b.ptj_id')
                    ->whereNull('p.id');
            })
            ->update(['bahagian_id' => null]);

        // Required-FK orphans: delete unreferenced / leaf rows.
        DB::table('butiran__jawatans')
            ->whereNotIn('jawatan_gred_id', DB::table('jawatan__greds')->select('id'))
            ->delete();

        DB::table('butiran__jawatans')
            ->whereNotIn('butiran_id', DB::table('butirans')->select('id'))
            ->delete();

        DB::table('waran_jawatan_trade_offs')
            ->where(function ($query) {
                $query->whereIn('waran_jawatan_id', function ($sub) {
                    $sub->select('w.id')
                        ->from('waran_jawatans as w')
                        ->leftJoin('warans as r', 'r.id', '=', 'w.waran_id')
                        ->whereNull('r.id');
                })->orWhereIn('trade_off_waran_jawatan_id', function ($sub) {
                    $sub->select('w.id')
                        ->from('waran_jawatans as w')
                        ->leftJoin('warans as r', 'r.id', '=', 'w.waran_id')
                        ->whereNull('r.id');
                });
            })
            ->delete();

        DB::table('tbks')
            ->whereIn('waran_jawatan_id', function ($query) {
                $query->select('w.id')
                    ->from('waran_jawatans as w')
                    ->leftJoin('warans as r', 'r.id', '=', 'w.waran_id')
                    ->whereNull('r.id');
            })
            ->delete();

        DB::table('waran_jawatans')
            ->whereNotIn('waran_id', DB::table('warans')->select('id'))
            ->delete();

        DB::table('bahagians')
            ->whereNotIn('ptj_id', DB::table('ptjs')->select('id'))
            ->delete();

        DB::table('duns')
            ->whereNotIn('parlimen_id', DB::table('parlimens')->select('id'))
            ->delete();

        DB::table('jawatan__greds')
            ->where(function ($query) {
                $query->whereNotIn('jawatan_id', DB::table('jawatans')->select('id'))
                    ->orWhereNotIn('gred_id', DB::table('greds')->select('id'));
            })
            ->delete();
    }

    private function nullOrphans(string $table, string $column, string $parents): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column) || ! Schema::hasTable($parents)) {
            return;
        }

        DB::table($table)
            ->whereNotNull($column)
            ->whereNotIn($column, DB::table($parents)->select('id'))
            ->update([$column => null]);
    }

    private function assertNoRequiredOrphansRemain(): void
    {
        $checks = [
            ['table' => 'duns', 'column' => 'parlimen_id', 'parents' => 'parlimens', 'nullable' => false],
            ['table' => 'bahagians', 'column' => 'ptj_id', 'parents' => 'ptjs', 'nullable' => false],
            ['table' => 'subunits', 'column' => 'unit_id', 'parents' => 'units', 'nullable' => false],
            ['table' => 'aktivitis', 'column' => 'program_id', 'parents' => 'programs', 'nullable' => false],
            ['table' => 'butirans', 'column' => 'aktiviti_id', 'parents' => 'aktivitis', 'nullable' => false],
            ['table' => 'program_ptj', 'column' => 'program_id', 'parents' => 'programs', 'nullable' => false],
            ['table' => 'program_ptj', 'column' => 'ptj_id', 'parents' => 'ptjs', 'nullable' => false],
            ['table' => 'jawatan__greds', 'column' => 'jawatan_id', 'parents' => 'jawatans', 'nullable' => false],
            ['table' => 'jawatan__greds', 'column' => 'gred_id', 'parents' => 'greds', 'nullable' => false],
            ['table' => 'butiran__jawatans', 'column' => 'butiran_id', 'parents' => 'butirans', 'nullable' => false],
            ['table' => 'butiran__jawatans', 'column' => 'jawatan_gred_id', 'parents' => 'jawatan__greds', 'nullable' => false],
            ['table' => 'users', 'column' => 'ptj_id', 'parents' => 'ptjs', 'nullable' => false],
            ['table' => 'pegawais', 'column' => 'ptj_id', 'parents' => 'ptjs', 'nullable' => false],
            ['table' => 'pegawais', 'column' => 'jawatan_gred_id', 'parents' => 'jawatan__greds', 'nullable' => false],
            ['table' => 'pegawai_kontraks', 'column' => 'pegawai_id', 'parents' => 'pegawais', 'nullable' => false],
            ['table' => 'waran_jawatans', 'column' => 'waran_id', 'parents' => 'warans', 'nullable' => false],
            ['table' => 'waran_programs', 'column' => 'waran_id', 'parents' => 'warans', 'nullable' => false],
            ['table' => 'waran_programs', 'column' => 'program_id', 'parents' => 'programs', 'nullable' => false],
            ['table' => 'waran__programs', 'column' => 'waran_id', 'parents' => 'warans', 'nullable' => false],
            ['table' => 'waran__programs', 'column' => 'aktiviti_id', 'parents' => 'aktivitis', 'nullable' => false],
            ['table' => 'waran__programs', 'column' => 'bahagian_id', 'parents' => 'bahagians', 'nullable' => false],
            ['table' => 'letak_jawatans', 'column' => 'ptj_id', 'parents' => 'ptjs', 'nullable' => false],
            ['table' => 'letak_jawatans', 'column' => 'jawatan_gred_id', 'parents' => 'jawatan__greds', 'nullable' => false],
            ['table' => 'pencens', 'column' => 'ptj_id', 'parents' => 'ptjs', 'nullable' => false],
            ['table' => 'pencens', 'column' => 'jawatan_gred_id', 'parents' => 'jawatan__greds', 'nullable' => false],
            ['table' => 'pencens', 'column' => 'jenis_pencen_id', 'parents' => 'jenis_pencens', 'nullable' => false],
            ['table' => 'tbks', 'column' => 'pegawai_id', 'parents' => 'pegawais', 'nullable' => false],
            ['table' => 'tbks', 'column' => 'waran_jawatan_id', 'parents' => 'waran_jawatans', 'nullable' => false],
        ];

        $remaining = [];

        foreach ($checks as $check) {
            if (! Schema::hasTable($check['table']) || ! Schema::hasColumn($check['table'], $check['column'])) {
                continue;
            }

            $count = DB::table($check['table'])
                ->whereNotIn($check['column'], DB::table($check['parents'])->select('id'))
                ->count();

            if ($count > 0) {
                $remaining[] = "{$check['table']}.{$check['column']}={$count}";
            }
        }

        if ($remaining !== []) {
            throw new RuntimeException(
                'Cannot add foreign keys; required orphans remain: '.implode(', ', $remaining)
            );
        }
    }

    private function widenColumns(): void
    {
        foreach ($this->columnsToWiden as $column) {
            if (! Schema::hasTable($column['table']) || ! Schema::hasColumn($column['table'], $column['column'])) {
                continue;
            }

            $nullSql = $column['nullable'] ? 'NULL' : 'NOT NULL';
            $table = $column['table'];
            $name = $column['column'];

            DB::statement("ALTER TABLE `{$table}` MODIFY `{$name}` BIGINT UNSIGNED {$nullSql}");
        }
    }

    private function addForeignKeys(): void
    {
        foreach ($this->foreignKeys as $fk) {
            if (! Schema::hasTable($fk['table']) || ! Schema::hasColumn($fk['table'], $fk['column'])) {
                continue;
            }

            if (! Schema::hasTable($fk['references'])) {
                continue;
            }

            $name = $this->foreignKeyName($fk['table'], $fk['column']);

            if ($this->foreignKeyExists($fk['table'], $name)) {
                continue;
            }

            Schema::table($fk['table'], function (Blueprint $table) use ($fk, $name) {
                $table->foreign($fk['column'], $name)
                    ->references('id')
                    ->on($fk['references'])
                    ->restrictOnDelete()
                    ->restrictOnUpdate();
            });
        }
    }

    private function foreignKeyName(string $table, string $column): string
    {
        return "{$table}_{$column}_foreign";
    }

    private function foreignKeyExists(string $table, string $name): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $count = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $database)
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $name)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->count();

        return $count > 0;
    }
};
