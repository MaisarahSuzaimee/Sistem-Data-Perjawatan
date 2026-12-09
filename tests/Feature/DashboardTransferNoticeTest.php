<?php

use App\Filament\Pages\Dashboard;
use App\Models\Pegawai;
use App\Models\Ptj;
use App\Models\User;
use App\Services\BuangPegawaiFromWaranService;
use Filament\Notifications\Notification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Schema::dropIfExists('notifications');
    Schema::dropIfExists('hebahans');
    Schema::dropIfExists('waran_jawatans');
    Schema::dropIfExists('warans');
    Schema::dropIfExists('aktivitis');
    Schema::dropIfExists('programs');
    Schema::dropIfExists('pegawais');
    Schema::dropIfExists('ptjs');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->string('email')->unique();
        $table->string('password');
        $table->string('nokp')->unique();
        $table->boolean('status')->default(true);
        $table->integer('role')->default(3);
        $table->timestamps();
    });

    Schema::create('ptjs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_ptj');
        $table->integer('kod_ptj')->default(0);
        $table->boolean('is_jkn')->default(false);
        $table->timestamps();
    });

    Schema::create('pegawais', function (Blueprint $table): void {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('programs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_program')->nullable();
        $table->string('desc_program')->nullable();
        $table->timestamps();
    });

    Schema::create('aktivitis', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('program_id')->nullable();
        $table->string('nama_aktiviti')->nullable();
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
        $table->unsignedBigInteger('aktiviti_id')->nullable();
        $table->unsignedBigInteger('waran_tolak_id')->nullable();
        $table->string('status')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('hebahans', function (Blueprint $table): void {
        $table->id();
        $table->string('tajuk')->nullable();
        $table->text('kandungan')->nullable();
        $table->date('tarikh_hebahan')->nullable();
        $table->string('lampiran')->nullable();
        $table->string('status')->nullable();
        $table->date('dipaparkan_sehingga')->nullable();
        $table->timestamps();
    });

    Schema::create('notifications', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->morphs('notifiable');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });
});

it('opens transfer notice modal on dashboard and marks notifications read on faham', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ DASHBOARD', 'kod_ptj' => 4001]);

    $user = User::create([
        'name' => 'USER DASHBOARD',
        'email' => 'user-dashboard@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015520',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'PEGAWAI BAHARU',
        'nokp' => '900101015521',
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($user);

    Notification::make()
        ->title(BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_TITLE)
        ->body("Pegawai {$pegawai->nama} ({$pegawai->nokp}) telah ditambah ke PTJ anda oleh ADMIN dari PTJ ASAL.")
        ->success()
        ->viewData([
            'category' => BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_CATEGORY,
            'pegawai_id' => $pegawai->id,
            'ptj_lama_id' => 1,
            'ptj_baru_id' => $ptj->id,
        ])
        ->sendToDatabase($user);

    expect($user->unreadNotifications()->count())->toBe(1);

    Livewire::test(Dashboard::class)
        ->assertSuccessful()
        ->assertSet('shouldOpenTransferNotice', true)
        ->call('mountTransferNotice')
        ->assertActionMounted('transferNotice')
        ->assertMountedActionModalSee('PEGAWAI BAHARU')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($user->fresh()->unreadNotifications()->count())->toBe(0)
        ->and($user->notifications()->whereNotNull('read_at')->count())->toBe(1);
});

it('does not open transfer notice modal when there are no unread transfers', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ KOSONG', 'kod_ptj' => 4002]);

    $user = User::create([
        'name' => 'USER KOSONG',
        'email' => 'user-kosong@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015522',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->assertSuccessful()
        ->assertSet('shouldOpenTransferNotice', false)
        ->call('mountTransferNotice')
        ->assertActionNotMounted('transferNotice');
});
