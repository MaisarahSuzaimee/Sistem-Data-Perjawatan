<?php

use App\JenisPergerakan;
use App\Models\Pegawai;
use App\Models\PergerakanPegawai;
use App\Models\PertukaranLuaran;
use App\Models\Ptj;
use App\Models\User;
use App\Models\Waran;
use App\Models\WaranJawatan;
use App\Services\BuangPegawaiFromWaranService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('notifications');
    Schema::dropIfExists('pergerakan_pegawais');
    Schema::dropIfExists('pertukaran_luarans');
    Schema::dropIfExists('waran_jawatans');
    Schema::dropIfExists('warans');
    Schema::dropIfExists('pegawais');
    Schema::dropIfExists('users');
    Schema::dropIfExists('ptjs');

    Schema::create('ptjs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_ptj');
        $table->integer('kod_ptj')->default(0);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('nokp')->nullable();
        $table->boolean('status')->default(true);
        $table->unsignedTinyInteger('role')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->timestamps();
    });

    Schema::create('pegawais', function (Blueprint $table): void {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->unsignedBigInteger('bahagian_id')->nullable();
        $table->unsignedBigInteger('unit_id')->nullable();
        $table->unsignedBigInteger('subunit_id')->nullable();
        $table->boolean('ada_unit')->default(0);
        $table->boolean('ada_subunit')->default(0);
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

    Schema::create('pertukaran_luarans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('ptj_id');
        $table->unsignedBigInteger('jawatan_id')->default(1);
        $table->unsignedBigInteger('gred_id')->default(1);
        $table->string('nama');
        $table->string('nokp');
        $table->text('kementerian_jabatan');
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('pergerakan_pegawais', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('pegawai_id')->nullable();
        $table->unsignedBigInteger('pertukaran_luaran_id')->nullable();
        $table->unsignedBigInteger('ptj_lama_id');
        $table->unsignedBigInteger('ptj_baru_id')->nullable();
        $table->unsignedBigInteger('waran_jawatan_id')->nullable();
        $table->integer('jenis_pergerakan');
        $table->date('tarikh_putus_sandang');
        $table->text('catatan')->nullable();
        $table->softDeletes();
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

it('detaches waran for pending penamatan on or after tarikh putus sandang', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ PENAMATAN PURGE', 'kod_ptj' => 5103]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'PENAMATAN PENDING',
        'nokp' => '900101015702',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create(['no_waran' => 'WP PENAMATAN DUE', 'jenis' => 'Tambah', 'jik' => 1]);
    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $pegawai->id,
        'ptj_lama_id' => $ptj->id,
        'waran_jawatan_id' => $waranJawatan->id,
        'jenis_pergerakan' => JenisPergerakan::PENAMATAN_PERKHIDMATAN,
        'tarikh_putus_sandang' => now()->subDay()->toDateString(),
    ]);

    Artisan::call('pegawai:purge-pertukaran-luaran');

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->fresh()->trashed())->toBeFalse();
});

it('applies pending pertukaran dalaman on or after tarikh putus sandang', function () {
    $sourcePtj = Ptj::create(['nama_ptj' => 'PTJ DALAMAN SUMBER', 'kod_ptj' => 5101]);
    $destPtj = Ptj::create(['nama_ptj' => 'PTJ DALAMAN DEST', 'kod_ptj' => 5102]);

    $destUser = User::create([
        'name' => 'USER DALAMAN DEST',
        'email' => 'user-dalaman-dest@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015701',
        'status' => true,
        'role' => 3,
        'ptj_id' => $destPtj->id,
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'DALAMAN PENDING',
        'nokp' => '900101015701',
        'ptj_id' => $sourcePtj->id,
        'bahagian_id' => 11,
        'unit_id' => 22,
        'subunit_id' => 33,
        'ada_unit' => 0,
        'ada_subunit' => 0,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create(['no_waran' => 'WP DALAMAN DUE', 'jenis' => 'Tambah', 'jik' => 1]);
    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $sourcePtj->id,
        'status' => 'active',
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $pegawai->id,
        'ptj_lama_id' => $sourcePtj->id,
        'ptj_baru_id' => $destPtj->id,
        'waran_jawatan_id' => $waranJawatan->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN,
        'tarikh_putus_sandang' => now()->subDay()->toDateString(),
    ]);

    Artisan::call('pegawai:purge-pertukaran-luaran');

    $pegawai->refresh();

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->ptj_id)->toBe($destPtj->id)
        ->and($pegawai->bahagian_id)->toBeNull()
        ->and($pegawai->unit_id)->toBeNull()
        ->and($pegawai->subunit_id)->toBeNull()
        ->and($pegawai->status)->toBe(Pegawai::STATUS_AKTIF);

    $notification = DB::table('notifications')
        ->where('notifiable_type', User::class)
        ->where('notifiable_id', $destUser->id)
        ->first();

    expect($notification)->not->toBeNull();

    $data = json_decode($notification->data, true);

    expect($data['title'] ?? null)->toBe(BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_TITLE)
        ->and($data['body'] ?? '')->toContain('Sistem')
        ->and($data['body'] ?? '')->toContain('PTJ DALAMAN SUMBER');
});

it('deactivates and detaches pegawai on or after tarikh putus sandang', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ DUE', 'kod_ptj' => 5001]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'DUE DEACTIVATE',
        'nokp' => '900101015601',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create(['no_waran' => 'WP DUE', 'jenis' => 'Tambah', 'jik' => 1]);
    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $pegawai->id,
        'ptj_lama_id' => $ptj->id,
        'waran_jawatan_id' => $waranJawatan->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->toDateString(),
    ]);

    Artisan::call('pegawai:purge-pertukaran-luaran');

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_TIDAK_AKTIF)
        ->and($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->fresh()->trashed())->toBeFalse();
});

it('soft deletes pegawai one month after tarikh putus sandang', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ SOFT', 'kod_ptj' => 5002]);

    $duePegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'DUE SOFT',
        'nokp' => '900101015602',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    $recentPegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'RECENT',
        'nokp' => '900101015603',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $duePegawai->id,
        'ptj_lama_id' => $ptj->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->subMonth()->subDay()->toDateString(),
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $recentPegawai->id,
        'ptj_lama_id' => $ptj->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->subDays(10)->toDateString(),
    ]);

    Artisan::call('pegawai:purge-pertukaran-luaran');

    expect($duePegawai->fresh()->trashed())->toBeTrue()
        ->and($recentPegawai->fresh()->trashed())->toBeFalse();
});

it('force deletes pegawai three months after tarikh putus sandang', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ FORCE', 'kod_ptj' => 5003]);

    $duePegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'DUE FORCE',
        'nokp' => '900101015604',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    $recentSoftPegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'RECENT SOFT',
        'nokp' => '900101015605',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $duePegawai->id,
        'ptj_lama_id' => $ptj->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->subMonths(3)->subDay()->toDateString(),
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $recentSoftPegawai->id,
        'ptj_lama_id' => $ptj->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->subMonths(2)->toDateString(),
    ]);

    $duePegawai->delete();
    $recentSoftPegawai->delete();

    Artisan::call('pegawai:purge-pertukaran-luaran');

    expect(Pegawai::withTrashed()->find($duePegawai->id))->toBeNull()
        ->and(Pegawai::onlyTrashed()->find($recentSoftPegawai->id))->not->toBeNull();
});

it('ignores cancelled pertukaran luaran during purge', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ IGNORE', 'kod_ptj' => 5004]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'CANCELLED',
        'nokp' => '900101015606',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create(['no_waran' => 'WP IGNORE', 'jenis' => 'Tambah', 'jik' => 1]);
    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
    ]);

    $luaran = PertukaranLuaran::create([
        'ptj_id' => $ptj->id,
        'jawatan_id' => 1,
        'gred_id' => 1,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
        'kementerian_jabatan' => 'Kementerian',
    ]);

    $pergerakan = PergerakanPegawai::create([
        'pegawai_id' => $pegawai->id,
        'pertukaran_luaran_id' => $luaran->id,
        'ptj_lama_id' => $ptj->id,
        'waran_jawatan_id' => $waranJawatan->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->subMonths(4)->toDateString(),
    ]);

    $pergerakan->delete();
    $luaran->delete();

    Artisan::call('pegawai:purge-pertukaran-luaran');

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->fresh()->trashed())->toBeFalse()
        ->and($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id);
});
