<?php

use App\Filament\Pages\Dashboard;
use App\Models\Aktiviti;
use App\Models\Pegawai;
use App\Models\Ptj;
use App\Models\User;
use App\Models\Waran;
use App\Models\WaranJawatan;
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
    Schema::dropIfExists('jawatans');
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

    Schema::create('jawatans', function (Blueprint $table): void {
        $table->id();
        $table->string('desc_jawatan')->nullable();
        $table->timestamps();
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
        $table->string('no_aktivit')->nullable();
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
        $table->unsignedBigInteger('jawatan_id')->nullable();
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

function makeDashboardUser(int $role, ?int $ptjId = null): User
{
    return User::create([
        'name' => 'USER '.$role,
        'email' => 'dashboard-jik-'.$role.'-'.uniqid().'@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => (string) random_int(100000000000, 999999999999),
        'status' => true,
        'role' => $role,
        'ptj_id' => $ptjId,
    ]);
}

it('shows JIK Mengikut PTJ to admin, superadmin, and the user own PTJ', function () {
    $ptj = Ptj::create(['nama_ptj' => 'HOSPITAL UJIAN', 'kod_ptj' => 4101]);
    $otherPtj = Ptj::create(['nama_ptj' => 'Z HOSPITAL LAIN', 'kod_ptj' => 4104]);

    $this->actingAs(makeDashboardUser(3, $ptj->id));

    Livewire::test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('JIK Mengikut PTJ')
        ->assertSee('HOSPITAL UJIAN')
        ->assertDontSee('Z HOSPITAL LAIN')
        ->assertDontSee('id="jik-ptj"', false)
        ->assertSet('jikPtjId', $ptj->id)
        ->set('jikPtjId', $otherPtj->id)
        ->assertSet('jikPtjId', $ptj->id);

    $this->actingAs(makeDashboardUser(2));

    Livewire::test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('JIK Mengikut PTJ')
        ->assertSee('HOSPITAL UJIAN')
        ->assertDontSee('Pilih PTJ')
        ->assertSet('jikPtjId', $ptj->id);

    $this->actingAs(makeDashboardUser(1));

    Livewire::test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('JIK Mengikut PTJ');
});

it('calculates J I K and status for the selected PTJ by waran and aktiviti', function () {
    $ptj = Ptj::create(['nama_ptj' => 'HOSPITAL JITRA', 'kod_ptj' => 4102]);
    $otherPtj = Ptj::create(['nama_ptj' => 'HOSPITAL LAIN', 'kod_ptj' => 4103]);

    $aktivitiSatu = Aktiviti::create([
        'no_aktivit' => '1.2',
        'nama_aktiviti' => 'Aktiviti 1',
    ]);
    $aktivitiDua = Aktiviti::create([
        'no_aktivit' => '1.3',
        'nama_aktiviti' => 'Aktiviti 2',
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP 45/2025',
        'jenis' => 'Tambah',
        'jik' => 16,
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'PEGAWAI ISI',
        'nokp' => '900101015599',
        'ptj_id' => $ptj->id,
    ]);

    foreach (range(1, 8) as $index) {
        WaranJawatan::create([
            'waran_id' => $waran->id,
            'ptj_id' => $ptj->id,
            'aktiviti_id' => $aktivitiSatu->id,
            'pegawai_id' => $pegawai->id,
            'status' => 'active',
        ]);
    }

    foreach (range(1, 2) as $index) {
        WaranJawatan::create([
            'waran_id' => $waran->id,
            'ptj_id' => $ptj->id,
            'aktiviti_id' => $aktivitiSatu->id,
            'pegawai_id' => null,
            'status' => 'active',
        ]);
    }

    foreach (range(1, 6) as $index) {
        WaranJawatan::create([
            'waran_id' => $waran->id,
            'ptj_id' => $ptj->id,
            'aktiviti_id' => $aktivitiDua->id,
            'pegawai_id' => $pegawai->id,
            'status' => 'active',
        ]);
    }

    WaranJawatan::create([
        'waran_id' => $waran->id,
        'ptj_id' => $otherPtj->id,
        'aktiviti_id' => $aktivitiSatu->id,
        'pegawai_id' => null,
        'status' => 'active',
    ]);

    $removed = WaranJawatan::create([
        'waran_id' => $waran->id,
        'ptj_id' => $ptj->id,
        'aktiviti_id' => $aktivitiSatu->id,
        'pegawai_id' => null,
        'status' => 'removed',
    ]);
    $removed->delete();

    $this->actingAs(makeDashboardUser(2));

    $component = Livewire::test(Dashboard::class)
        ->assertSet('jikPtjId', $ptj->id)
        ->assertSee('WP 45/2025')
        ->assertSee('1.2 - Aktiviti 1')
        ->assertSee('1.3 - Aktiviti 2')
        ->assertSee('Jumlah')
        ->assertSee('80%')
        ->assertSee('100%')
        ->assertSee('88%')
        ->assertDontSee('Tidak Lengkap')
        ->assertDontSee('Lengkap');

    $groups = $component->instance()->jikMengikutPtjGroups($ptj->id);
    $totals = $component->instance()->jikMengikutPtjTotals($groups);

    expect($groups)->toHaveCount(1)
        ->and($groups[0]['no_waran'])->toBe('WP 45/2025')
        ->and($groups[0]['rows'])->toHaveCount(2)
        ->and($groups[0]['rows'][0])->toMatchArray([
            'aktiviti' => '1.2 - Aktiviti 1',
            'j' => 10,
            'i' => 8,
            'k' => 2,
            'status' => 'Tidak Lengkap',
        ])
        ->and($groups[0]['rows'][1])->toMatchArray([
            'aktiviti' => '1.3 - Aktiviti 2',
            'j' => 6,
            'i' => 6,
            'k' => 0,
            'status' => 'Lengkap',
        ])
        ->and($totals)->toMatchArray([
            'j' => 16,
            'i' => 14,
            'k' => 2,
            'status' => 'Tidak Lengkap',
        ]);
});
