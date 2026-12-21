<?php

use App\Filament\Support\BlockedForeignKeyDelete;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('fk_children');
    Schema::dropIfExists('fk_parents');

    Schema::create('fk_parents', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->nullable();
    });

    Schema::create('fk_children', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('fk_parent_id')->constrained('fk_parents')->restrictOnDelete();
    });
});

it('detects a restrict foreign key delete violation', function () {
    DB::table('fk_parents')->insert(['id' => 1, 'name' => 'Parent']);
    DB::table('fk_children')->insert(['fk_parent_id' => 1]);

    try {
        DB::table('fk_parents')->where('id', 1)->delete();
        $this->fail('Expected a foreign key constraint violation.');
    } catch (QueryException $exception) {
        expect(BlockedForeignKeyDelete::matches($exception))->toBeTrue();
    }

    expect(DB::table('fk_parents')->where('id', 1)->exists())->toBeTrue();
});

it('ignores unrelated query exceptions', function () {
    $exception = new QueryException(
        'sqlite',
        'select * from missing_table',
        [],
        new PDOException('SQLSTATE[HY000]: General error: 1 no such table: missing_table'),
    );

    expect(BlockedForeignKeyDelete::matches($exception))->toBeFalse();
});
