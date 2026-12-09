<?php

use App\Filament\Resources\Pegawais\Pages\ListPegawais;
use App\Models\Aktiviti;
use App\Models\Pegawai;
use App\Models\PegawaiKontrak;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.env' => 'local']);

    Schema::dropIfExists('waran_jawatans');
    Schema::dropIfExists('warans');
    Schema::dropIfExists('pegawai_kontraks');
    Schema::dropIfExists('pegawais');
    Schema::dropIfExists('aktivitis');
    Schema::dropIfExists('programs');
    Schema::dropIfExists('ptjs');
    Schema::dropIfExists('users');

    Schema::create('ptjs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_ptj');
        $table->integer('kod_ptj')->default(0);
        $table->boolean('is_jkn')->default(false);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->string('email')->unique();
        $table->string('avatar')->nullable();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->string('nokp')->unique();
        $table->string('phone_number')->nullable();
        $table->boolean('status')->default(true);
        $table->integer('role')->default(3);
        $table->timestamps();
    });

    Schema::create('programs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_program');
        $table->string('desc_program')->nullable();
        $table->timestamps();
    });

    Schema::create('aktivitis', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('program_id');
        $table->string('no_aktivit')->nullable();
        $table->string('nama_aktiviti');
        $table->timestamps();
    });

    Schema::create('pegawais', function (Blueprint $table): void {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->string('jantina')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->unsignedBigInteger('jawatan_gred_id')->nullable();
        $table->boolean('is_kontrak')->default(false);
        $table->boolean('is_jtw')->default(false);
        $table->string('status', 30)->default('aktif');
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('pegawai_kontraks', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('pegawai_id')->nullable();
        $table->unsignedBigInteger('program_id')->nullable();
        $table->unsignedBigInteger('aktiviti_id')->nullable();
        $table->timestamps();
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

    $this->actingAs(User::create([
        'name' => 'ADMIN KONTRAK WARAN',
        'email' => 'admin-kontrak-waran@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '990101015601',
        'status' => true,
        'role' => 1,
    ]));
});

it('shows program and aktiviti in waran column for kontrak pegawai', function () {
    $program = Program::create([
        'nama_program' => 'PROGRAM PERUBATAN',
        'desc_program' => 'Perubatan Negeri',
    ]);

    $aktiviti = Aktiviti::create([
        'program_id' => $program->id,
        'no_aktivit' => '110100',
        'nama_aktiviti' => 'PENGURUSAN',
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'KONTRAK PEGAWAI',
        'nokp' => '900101015602',
        'jantina' => 'Lelaki',
        'ptj_id' => 1,
        'is_kontrak' => true,
    ]);

    PegawaiKontrak::create([
        'pegawai_id' => $pegawai->id,
        'program_id' => $program->id,
        'aktiviti_id' => $aktiviti->id,
    ]);

    Livewire::test(ListPegawais::class)
        ->assertCanSeeTableRecords([$pegawai])
        ->assertSee('PROGRAM PERUBATAN')
        ->assertSee('110100 - PENGURUSAN')
        ->assertSee('Aktif')
        ->assertSeeHtml('>Tidak Lengkap</span><span class="fi-badge inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium bg-success-soft text-fg-success-strong">Aktif</span>');
});
