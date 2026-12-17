<?php

use App\Filament\Resources\Warans\Widgets\WaranStats;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\Waran;
use App\Models\WaranJawatan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Schema::dropIfExists('waran_jawatans');
    Schema::dropIfExists('pegawais');
    Schema::dropIfExists('aktivitis');
    Schema::dropIfExists('ptjs');
    Schema::dropIfExists('warans');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('nokp')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->integer('role')->default(1);
        $table->boolean('status')->default(true);
        $table->timestamps();
    });

    Schema::create('ptjs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_ptj')->nullable();
        $table->timestamps();
    });

    Schema::create('aktivitis', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_aktiviti')->nullable();
        $table->timestamps();
    });

    Schema::create('warans', function (Blueprint $table): void {
        $table->id();
        $table->string('no_waran')->nullable();
        $table->string('jenis')->nullable();
        $table->integer('jik')->nullable();
        $table->integer('jik_tolak')->nullable();
        $table->timestamps();
    });

    Schema::create('pegawais', function (Blueprint $table): void {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('waran_jawatans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('waran_id')->nullable();
        $table->unsignedBigInteger('waran_tolak_id')->nullable();
        $table->unsignedBigInteger('pegawai_id')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->unsignedBigInteger('aktiviti_id')->nullable();
        $table->unsignedBigInteger('jawatan_id')->nullable();
        $table->string('status')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    $this->actingAs(User::query()->create([
        'name' => 'Admin Stats',
        'email' => 'admin-waran-stats@moh.gov.my',
        'password' => bcrypt('password'),
        'role' => 1,
        'status' => true,
    ]));
});

it('counts seimbang using status_jik like the waran table', function () {
    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'SEIMBANG PEGAWAI',
        'nokp' => '900101015901',
    ]);

    $seimbang = Waran::create([
        'no_waran' => 'WP SEIMBANG/2025',
        'jenis' => 'Tolak',
        'jik' => 1,
    ]);

    WaranJawatan::create([
        'waran_id' => $seimbang->id,
        'pegawai_id' => $pegawai->id,
        'status' => 'active',
    ]);

    $kurang = Waran::create([
        'no_waran' => 'WP KURANG/2025',
        'jenis' => 'Tambah',
        'jik' => 2,
    ]);

    WaranJawatan::create([
        'waran_id' => $kurang->id,
        'pegawai_id' => $pegawai->id,
        'status' => 'active',
    ]);

    expect($seimbang->fresh()->status_jik)->toBe('Seimbang')
        ->and($kurang->fresh()->status_jik)->toBe('Kurang');

    Livewire::test(WaranStats::class)
        ->assertSet('totalWaran', 2)
        ->assertSet('seimbang', 1)
        ->assertSet('tidakSeimbang', 1);
});
