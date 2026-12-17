<?php

use App\Models\LetakJawatan;
use App\Models\Pegawai;
use App\Models\Pencen;
use App\Models\Ptj;
use App\Models\Waran;
use App\Models\WaranJawatan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('waran_jawatans');
    Schema::dropIfExists('warans');
    Schema::dropIfExists('letak_jawatans');
    Schema::dropIfExists('pencens');
    Schema::dropIfExists('pegawais');
    Schema::dropIfExists('ptjs');

    Schema::create('ptjs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_ptj');
        $table->integer('kod_ptj')->default(0);
        $table->timestamps();
    });

    Schema::create('pegawais', function (Blueprint $table): void {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->string('status')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('warans', function (Blueprint $table): void {
        $table->id();
        $table->string('no_waran')->nullable();
        $table->string('jenis')->nullable();
        $table->integer('jik')->nullable();
        $table->timestamps();
    });

    Schema::create('waran_jawatans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('waran_id')->nullable();
        $table->unsignedBigInteger('pegawai_id')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->string('status')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('letak_jawatans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->unsignedBigInteger('jawatan_gred_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->date('tarikh_kuatkuasa')->nullable();
        $table->timestamps();
    });

    Schema::create('pencens', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->unsignedBigInteger('jawatan_gred_id')->nullable();
        $table->unsignedBigInteger('opsyen_pencen_id')->nullable();
        $table->unsignedBigInteger('jenis_pencen_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->date('tarikh_pencen')->nullable();
        $table->date('tarikh_kuatkuasa')->nullable();
        $table->timestamps();
    });
});

it('deactivates pegawai and detaches waran on or after letak jawatan tarikh kuatkuasa', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ LETAK', 'kod_ptj' => 6101]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'LETAK DUE',
        'nokp' => '800101015701',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create(['no_waran' => 'WP LETAK', 'jenis' => 'Tambah', 'jik' => 1]);
    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
    ]);

    LetakJawatan::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
        'tarikh_kuatkuasa' => now()->toDateString(),
    ]);

    Artisan::call('pegawai:purge-pencen-letak-jawatan');

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_TIDAK_AKTIF)
        ->and($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->fresh()->trashed())->toBeFalse();
});

it('deactivates pegawai on or after pencen tarikh pencen when kuatkuasa is null', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ PENCEN', 'kod_ptj' => 6102]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'PENCEN DUE',
        'nokp' => '800101015702',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    Pencen::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'opsyen_pencen_id' => 1,
        'jenis_pencen_id' => 1,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
        'tarikh_pencen' => now()->toDateString(),
        'tarikh_kuatkuasa' => null,
    ]);

    Artisan::call('pegawai:purge-pencen-letak-jawatan');

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_TIDAK_AKTIF)
        ->and($pegawai->fresh()->trashed())->toBeFalse();
});

it('soft deletes pegawai one month after effective date', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ SOFT', 'kod_ptj' => 6103]);

    $duePegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'DUE SOFT',
        'nokp' => '800101015703',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    $recentPegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'RECENT',
        'nokp' => '800101015704',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    LetakJawatan::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'nama' => $duePegawai->nama,
        'nokp' => $duePegawai->nokp,
        'tarikh_kuatkuasa' => now()->subMonth()->subDay()->toDateString(),
    ]);

    Pencen::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'opsyen_pencen_id' => 1,
        'jenis_pencen_id' => 1,
        'nama' => $recentPegawai->nama,
        'nokp' => $recentPegawai->nokp,
        'tarikh_pencen' => now()->subDays(10)->toDateString(),
        'tarikh_kuatkuasa' => null,
    ]);

    Artisan::call('pegawai:purge-pencen-letak-jawatan');

    expect($duePegawai->fresh()->trashed())->toBeTrue()
        ->and($recentPegawai->fresh()->trashed())->toBeFalse();
});

it('force deletes pegawai three months after effective date', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ FORCE', 'kod_ptj' => 6104]);

    $duePegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'DUE FORCE',
        'nokp' => '800101015705',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    $recentSoftPegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'RECENT SOFT',
        'nokp' => '800101015706',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    LetakJawatan::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'nama' => $duePegawai->nama,
        'nokp' => $duePegawai->nokp,
        'tarikh_kuatkuasa' => now()->subMonths(3)->subDay()->toDateString(),
    ]);

    Pencen::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'opsyen_pencen_id' => 1,
        'jenis_pencen_id' => 1,
        'nama' => $recentSoftPegawai->nama,
        'nokp' => $recentSoftPegawai->nokp,
        'tarikh_pencen' => now()->subMonths(2)->toDateString(),
        'tarikh_kuatkuasa' => null,
    ]);

    $duePegawai->delete();
    $recentSoftPegawai->delete();

    Artisan::call('pegawai:purge-pencen-letak-jawatan');

    expect(Pegawai::withTrashed()->find($duePegawai->id))->toBeNull()
        ->and(Pegawai::onlyTrashed()->find($recentSoftPegawai->id))->not->toBeNull();
});

it('uses pencen tarikh kuatkuasa when present instead of tarikh pencen', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ KUATKUASA', 'kod_ptj' => 6105]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'FUTURE KUATKUASA',
        'nokp' => '800101015707',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    Pencen::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => 1,
        'opsyen_pencen_id' => 1,
        'jenis_pencen_id' => 1,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
        'tarikh_pencen' => now()->subMonth()->toDateString(),
        'tarikh_kuatkuasa' => now()->addDays(5)->toDateString(),
    ]);

    Artisan::call('pegawai:purge-pencen-letak-jawatan');

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->fresh()->trashed())->toBeFalse();
});
