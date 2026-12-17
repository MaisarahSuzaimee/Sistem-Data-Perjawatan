<?php

use App\Models\Pegawai;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('pegawais');

    Schema::create('pegawais', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->boolean('is_kontrak')->default(false);
        $table->string('status', 30)->default('aktif');
        $table->timestamps();
        $table->softDeletes();
    });
});

it('defaults pegawai status to aktif', function () {
    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'STATUS DEFAULT',
        'nokp' => '900101015601',
        'ptj_id' => 1,
    ]);

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->isAktif())->toBeTrue();
});

it('can be set to tidak aktif', function () {
    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'STATUS TIDAK AKTIF',
        'nokp' => '900101015602',
        'ptj_id' => 1,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_TIDAK_AKTIF)
        ->and($pegawai->fresh()->isAktif())->toBeFalse()
        ->and(Pegawai::statusOptions())->toBe([
            'aktif' => 'Aktif',
            'tidak_aktif' => 'Tidak Aktif',
        ]);
});
