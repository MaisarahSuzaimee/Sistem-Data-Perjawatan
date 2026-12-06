<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('enforces model foreign keys with restrict on mysql', function () {
    if (Schema::getConnection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Foreign key enforcement smoke test runs on MySQL only.');
    }

    $database = Schema::getConnection()->getDatabaseName();

    $constraintExists = DB::table('information_schema.TABLE_CONSTRAINTS')
        ->where('CONSTRAINT_SCHEMA', $database)
        ->where('TABLE_NAME', 'bahagians')
        ->where('CONSTRAINT_NAME', 'bahagians_ptj_id_foreign')
        ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
        ->exists();

    expect($constraintExists)->toBeTrue();

    $deleteRule = DB::table('information_schema.REFERENTIAL_CONSTRAINTS')
        ->where('CONSTRAINT_SCHEMA', $database)
        ->where('CONSTRAINT_NAME', 'bahagians_ptj_id_foreign')
        ->value('DELETE_RULE');

    expect($deleteRule)->toBe('RESTRICT');

    DB::beginTransaction();

    try {
        expect(fn () => DB::table('bahagians')->insert([
            'ptj_id' => 9_999_999_999,
            'nama_bahagian' => 'FK Smoke Invalid',
            'created_at' => now(),
            'updated_at' => now(),
        ]))->toThrow(QueryException::class);
    } finally {
        DB::rollBack();
    }
});
