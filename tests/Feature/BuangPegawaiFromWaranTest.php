<?php

use App\JenisPergerakan;
use App\Models\Jawatan_Gred;
use App\Models\LetakJawatan;
use App\Models\Pegawai;
use App\Models\Pencen;
use App\Models\PergerakanPegawai;
use App\Models\PertukaranLuaran;
use App\Models\Ptj;
use App\Models\User;
use App\Models\Waran;
use App\Models\WaranJawatan;
use App\Services\BuangPegawaiFromWaranService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Schema::dropIfExists('notifications');
    Schema::dropIfExists('pergerakan_pegawais');
    Schema::dropIfExists('pertukaran_luarans');
    Schema::dropIfExists('pencens');
    Schema::dropIfExists('letak_jawatans');
    Schema::dropIfExists('waran_jawatans');
    Schema::dropIfExists('warans');
    Schema::dropIfExists('pegawais');
    Schema::dropIfExists('jawatan__greds');
    Schema::dropIfExists('jawatans');
    Schema::dropIfExists('greds');
    Schema::dropIfExists('ptjs');
    Schema::dropIfExists('users');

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

    Schema::create('ptjs', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_ptj');
        $table->integer('kod_ptj')->default(0);
        $table->boolean('is_jkn')->default(false);
        $table->timestamps();
    });

    Schema::create('jawatans', function (Blueprint $table): void {
        $table->id();
        $table->string('kod_jawatan')->nullable();
        $table->string('desc_jawatan')->nullable();
        $table->timestamps();
    });

    Schema::create('greds', function (Blueprint $table): void {
        $table->id();
        $table->string('kod_gred')->nullable();
        $table->string('desc_gred')->nullable();
        $table->timestamps();
    });

    Schema::create('jawatan__greds', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('jawatan_id');
        $table->unsignedBigInteger('gred_id');
        $table->unsignedBigInteger('kumpulan_id')->nullable();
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
        $table->unsignedBigInteger('jawatan_gred_id')->nullable();
        $table->boolean('ada_unit')->default(0);
        $table->boolean('ada_subunit')->default(0);
        $table->boolean('is_kontrak')->default(false);
        $table->string('status')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('pertukaran_luarans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('ptj_id');
        $table->unsignedBigInteger('jawatan_id');
        $table->unsignedBigInteger('gred_id');
        $table->string('nama');
        $table->string('nokp');
        $table->text('kementerian_jabatan');
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('pencens', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
        $table->timestamps();
    });

    Schema::create('letak_jawatans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('ptj_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('nokp')->nullable();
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
        $table->boolean('is_kup')->default(false);
        $table->string('status')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('pergerakan_pegawais', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('pegawai_id')->nullable();
        $table->unsignedBigInteger('pertukaran_luaran_id')->nullable();
        $table->unsignedBigInteger('pencen_id')->nullable();
        $table->unsignedBigInteger('letak_jawatan_id')->nullable();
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

it('applies due pertukaran dalaman on save: updates ptj, detaches pegawai, and notifies destination users', function () {
    $sourcePtj = Ptj::create(['nama_ptj' => 'PTJ SUMBER', 'kod_ptj' => 1001]);
    $destPtj = Ptj::create(['nama_ptj' => 'PTJ DESTINASI', 'kod_ptj' => 1002]);

    $actor = User::create([
        'name' => 'USER SUMBER',
        'email' => 'user-sumber@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015501',
        'status' => true,
        'role' => 3,
        'ptj_id' => $sourcePtj->id,
    ]);

    $destUser = User::create([
        'name' => 'USER DESTINASI',
        'email' => 'user-destinasi@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015502',
        'status' => true,
        'role' => 3,
        'ptj_id' => $destPtj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'AHMAD BIN ALI',
        'nokp' => '900101015503',
        'ptj_id' => $sourcePtj->id,
        'bahagian_id' => 11,
        'unit_id' => 22,
        'subunit_id' => 33,
        'ada_unit' => 0,
        'ada_subunit' => 0,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $sourcePtj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    $dueDate = now()->toDateString();

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN->value,
        'ptj_id' => $destPtj->id,
        'tarikh_putus_sandang' => $dueDate,
        'catatan' => 'Pertukaran ke destinasi',
    ], $actor);

    $pegawai->refresh();

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->ptj_id)->toBe($destPtj->id)
        ->and($pegawai->bahagian_id)->toBeNull()
        ->and($pegawai->unit_id)->toBeNull()
        ->and($pegawai->subunit_id)->toBeNull()
        ->and($pegawai->ada_unit)->toBe(0)
        ->and($pegawai->ada_subunit)->toBe(0);

    $pergerakan = PergerakanPegawai::query()->first();

    expect($pergerakan)->not->toBeNull()
        ->and($pergerakan->pegawai_id)->toBe($pegawai->id)
        ->and($pergerakan->ptj_lama_id)->toBe($sourcePtj->id)
        ->and($pergerakan->ptj_baru_id)->toBe($destPtj->id)
        ->and($pergerakan->waran_jawatan_id)->toBe($waranJawatan->id)
        ->and($pergerakan->jenis_pergerakan)->toBe(JenisPergerakan::PERTUKARAN_DALAMAN)
        ->and($pergerakan->tarikh_putus_sandang->toDateString())->toBe($dueDate)
        ->and($pergerakan->catatan)->toBe('Pertukaran ke destinasi');

    $notification = DB::table('notifications')
        ->where('notifiable_type', User::class)
        ->where('notifiable_id', $destUser->id)
        ->first();

    expect($notification)->not->toBeNull();

    $data = json_decode($notification->data, true);

    expect($data['title'] ?? null)->toBe(BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_TITLE)
        ->and($data['title'] ?? null)->toBe('Makluman Pegawai Baharu')
        ->and($data['viewData']['category'] ?? null)->toBe(BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_CATEGORY)
        ->and($data['viewData']['pegawai_id'] ?? null)->toBe($pegawai->id)
        ->and($data['body'] ?? '')->toBe('Telah berpindah dari PTJ SUMBER ke PTJ DESTINASI.');
});

it('defers future pertukaran dalaman without detaching waran, changing ptj, or notifying', function () {
    $sourcePtj = Ptj::create(['nama_ptj' => 'PTJ SUMBER FUTURE', 'kod_ptj' => 1003]);
    $destPtj = Ptj::create(['nama_ptj' => 'PTJ DESTINASI FUTURE', 'kod_ptj' => 1004]);

    $actor = User::create([
        'name' => 'USER FUTURE',
        'email' => 'user-future@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015521',
        'status' => true,
        'role' => 3,
        'ptj_id' => $sourcePtj->id,
    ]);

    User::create([
        'name' => 'USER DEST FUTURE',
        'email' => 'user-dest-future@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015522',
        'status' => true,
        'role' => 3,
        'ptj_id' => $destPtj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'FUTURE DALAMAN',
        'nokp' => '900101015523',
        'ptj_id' => $sourcePtj->id,
        'bahagian_id' => 11,
        'unit_id' => 22,
        'subunit_id' => 33,
        'ada_unit' => 0,
        'ada_subunit' => 0,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-FUTURE/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $sourcePtj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    $futureDate = now()->addDays(10)->toDateString();

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN->value,
        'ptj_id' => $destPtj->id,
        'tarikh_putus_sandang' => $futureDate,
        'catatan' => 'Deferred dalaman',
    ], $actor);

    $pegawai->refresh();
    $pergerakan = PergerakanPegawai::query()->first();

    expect($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id)
        ->and($pegawai->ptj_id)->toBe($sourcePtj->id)
        ->and($pegawai->bahagian_id)->toBe(11)
        ->and($pegawai->unit_id)->toBe(22)
        ->and($pegawai->subunit_id)->toBe(33)
        ->and($pergerakan)->not->toBeNull()
        ->and($pergerakan->ptj_baru_id)->toBe($destPtj->id)
        ->and($pergerakan->tarikh_putus_sandang->toDateString())->toBe($futureDate)
        ->and(DB::table('notifications')->count())->toBe(0);
});

it('notifies destination ptj users when admin performs due cross-ptj pertukaran dalaman', function () {
    $sourcePtj = Ptj::create(['nama_ptj' => 'PTJ ASAL', 'kod_ptj' => 1101]);
    $destPtj = Ptj::create(['nama_ptj' => 'PTJ BARU', 'kod_ptj' => 1102]);

    $admin = User::create([
        'name' => 'ADMIN',
        'email' => 'admin-transfer@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015511',
        'status' => true,
        'role' => 1,
        'ptj_id' => null,
    ]);

    $destUser = User::create([
        'name' => 'USER BARU',
        'email' => 'user-baru@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015512',
        'status' => true,
        'role' => 3,
        'ptj_id' => $destPtj->id,
    ]);

    $this->actingAs($admin);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'ADMIN TRANSFER PEGAWAI',
        'nokp' => '900101015513',
        'ptj_id' => $sourcePtj->id,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-ADMIN/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $sourcePtj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN->value,
        'ptj_id' => $destPtj->id,
        'tarikh_putus_sandang' => now()->toDateString(),
    ], $admin);

    $notification = DB::table('notifications')
        ->where('notifiable_type', User::class)
        ->where('notifiable_id', $destUser->id)
        ->first();

    expect($notification)->not->toBeNull();

    $data = json_decode($notification->data, true);

    expect($data['title'] ?? null)->toBe(BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_TITLE)
        ->and($data['viewData']['category'] ?? null)->toBe(BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_CATEGORY)
        ->and($data['body'] ?? '')->toBe('Telah berpindah dari PTJ ASAL ke PTJ BARU.');
});

it('does not notify when role user keeps the same ptj for due pertukaran dalaman', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ SAMA', 'kod_ptj' => 2001]);

    $actor = User::create([
        'name' => 'USER SAMA',
        'email' => 'user-sama@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015504',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    User::create([
        'name' => 'USER SAMA 2',
        'email' => 'user-sama-2@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015505',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'SITI AMINAH',
        'nokp' => '900101015506',
        'ptj_id' => $ptj->id,
        'bahagian_id' => 11,
        'unit_id' => 22,
        'subunit_id' => 33,
        'ada_unit' => 0,
        'ada_subunit' => 0,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-SAMA/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN->value,
        'ptj_id' => $ptj->id,
        'tarikh_putus_sandang' => now()->toDateString(),
    ], $actor);

    $pegawai->refresh();

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->bahagian_id)->toBeNull()
        ->and($pegawai->unit_id)->toBeNull()
        ->and($pegawai->subunit_id)->toBeNull()
        ->and($pegawai->ada_unit)->toBe(0)
        ->and($pegawai->ada_subunit)->toBe(0)
        ->and(PergerakanPegawai::query()->count())->toBe(1)
        ->and(DB::table('notifications')->count())->toBe(0);
});

it('records future pertukaran luaran without detaching waran or changing status', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ LUARAN', 'kod_ptj' => 2501]);

    $actor = User::create([
        'name' => 'USER LUARAN',
        'email' => 'user-luaran@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015509',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $jawatanGred = Jawatan_Gred::create([
        'jawatan_id' => DB::table('jawatans')->insertGetId([
            'kod_jawatan' => 'J01',
            'desc_jawatan' => 'Pegawai',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
        'gred_id' => DB::table('greds')->insertGetId([
            'kod_gred' => 'G41',
            'desc_gred' => 'Gred 41',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'LUARAN PEGAWAI',
        'nokp' => '900101015510',
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => $jawatanGred->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-LUARAN/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    $futureDate = now()->addDays(10)->toDateString();

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN->value,
        'tarikh_putus_sandang' => $futureDate,
        'kementerian_jabatan' => 'Kementerian Pendidikan',
        'catatan' => 'Pindah ke kementerian lain',
    ], $actor);

    $pegawai->refresh();
    $luaran = PertukaranLuaran::query()->first();
    $pergerakan = PergerakanPegawai::query()->first();

    expect($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id)
        ->and($pegawai->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->isLockedByPertukaranLuaran())->toBeFalse()
        ->and($luaran)->not->toBeNull()
        ->and($luaran->kementerian_jabatan)->toBe('Kementerian Pendidikan')
        ->and($pergerakan)->not->toBeNull()
        ->and($pergerakan->jenis_pergerakan)->toBe(JenisPergerakan::PERTUKARAN_LUARAN)
        ->and($pergerakan->tarikh_putus_sandang->toDateString())->toBe($futureDate)
        ->and(DB::table('notifications')->count())->toBe(0);
});

it('applies putus sandang immediately when luaran date is today or earlier', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ LUARAN DUE', 'kod_ptj' => 2504]);

    $actor = User::create([
        'name' => 'USER LUARAN DUE',
        'email' => 'user-luaran-due@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015540',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $jawatanGred = Jawatan_Gred::create([
        'jawatan_id' => DB::table('jawatans')->insertGetId([
            'kod_jawatan' => 'J02',
            'desc_jawatan' => 'Pegawai 2',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
        'gred_id' => DB::table('greds')->insertGetId([
            'kod_gred' => 'G44',
            'desc_gred' => 'Gred 44',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'LUARAN DUE',
        'nokp' => '900101015541',
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => $jawatanGred->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-LUARAN-DUE/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN->value,
        'tarikh_putus_sandang' => now()->toDateString(),
        'kementerian_jabatan' => 'Kementerian Kesihatan',
    ], $actor);

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->fresh()->status)->toBe(Pegawai::STATUS_TIDAK_AKTIF)
        ->and($pegawai->fresh()->isLockedByPertukaranLuaran())->toBeTrue();
});

it('cancels pertukaran luaran, restores aktif status, and leaves waran unchanged', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ CANCEL', 'kod_ptj' => 2505]);

    $jawatanGred = Jawatan_Gred::create([
        'jawatan_id' => DB::table('jawatans')->insertGetId([
            'kod_jawatan' => 'J03',
            'desc_jawatan' => 'Pegawai 3',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
        'gred_id' => DB::table('greds')->insertGetId([
            'kod_gred' => 'G48',
            'desc_gred' => 'Gred 48',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ]);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'CANCEL PEGAWAI',
        'nokp' => '900101015542',
        'ptj_id' => $ptj->id,
        'jawatan_gred_id' => $jawatanGred->id,
        'status' => Pegawai::STATUS_TIDAK_AKTIF,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP CANCEL/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => null,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    $luaran = PertukaranLuaran::create([
        'ptj_id' => $ptj->id,
        'jawatan_id' => $jawatanGred->jawatan_id,
        'gred_id' => $jawatanGred->gred_id,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
        'kementerian_jabatan' => 'Kementerian Dalam Negeri',
    ]);

    PergerakanPegawai::create([
        'pegawai_id' => $pegawai->id,
        'pertukaran_luaran_id' => $luaran->id,
        'ptj_lama_id' => $ptj->id,
        'waran_jawatan_id' => $waranJawatan->id,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => now()->toDateString(),
    ]);

    app(BuangPegawaiFromWaranService::class)->cancelPertukaranLuaran($pegawai);

    expect($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->fresh()->hasActivePertukaranLuaran())->toBeFalse()
        ->and(PergerakanPegawai::withTrashed()->where('pegawai_id', $pegawai->id)->exists())->toBeFalse()
        ->and(PertukaranLuaran::withTrashed()->find($luaran->id))->toBeNull()
        ->and($waranJawatan->fresh()->pegawai_id)->toBeNull();
});

it('rejects pertukaran luaran without kementerian jabatan or jawatan gred', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ LUARAN FAIL', 'kod_ptj' => 2502]);

    $actor = User::create([
        'name' => 'USER LUARAN FAIL',
        'email' => 'user-luaran-fail@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015530',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'FAIL PEGAWAI',
        'nokp' => '900101015531',
        'ptj_id' => $ptj->id,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-LUARAN-FAIL/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    expect(fn () => app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN->value,
        'tarikh_putus_sandang' => '2026-12-03',
    ], $actor))->toThrow(ValidationException::class);

    expect(fn () => app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN->value,
        'tarikh_putus_sandang' => '2026-12-03',
        'kementerian_jabatan' => 'Kementerian Pendidikan',
    ], $actor))->toThrow(ValidationException::class);

    expect($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id)
        ->and(PertukaranLuaran::query()->count())->toBe(0)
        ->and(PergerakanPegawai::query()->count())->toBe(0);
});

it('blocks penamatan when pegawai has no pencen or letak jawatan record', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ BLOK', 'kod_ptj' => 2503]);

    $actor = User::create([
        'name' => 'USER BLOK',
        'email' => 'user-blok@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015532',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'BLOK PEGAWAI',
        'nokp' => '900101015533',
        'ptj_id' => $ptj->id,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-BLOK/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    expect(fn () => app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PENAMATAN_PERKHIDMATAN->value,
        'tarikh_putus_sandang' => now()->toDateString(),
    ], $actor))->toThrow(ValidationException::class);

    expect($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id)
        ->and($pegawai->fresh()->ptj_id)->toBe($ptj->id)
        ->and(PergerakanPegawai::query()->count())->toBe(0);
});

it('records future penamatan without detaching waran when pencen exists', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ PENAMATAN', 'kod_ptj' => 2504]);

    $actor = User::create([
        'name' => 'USER PENAMATAN',
        'email' => 'user-penamatan@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015534',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'PENAMATAN FUTURE',
        'nokp' => '900101015534',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $pencen = Pencen::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-PENAMATAN/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    $futureDate = now()->addDays(10)->toDateString();

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PENAMATAN_PERKHIDMATAN->value,
        'tarikh_putus_sandang' => $futureDate,
        'catatan' => 'Bersara',
    ], $actor);

    $pergerakan = PergerakanPegawai::query()->first();

    expect($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id)
        ->and($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pergerakan)->not->toBeNull()
        ->and($pergerakan->jenis_pergerakan)->toBe(JenisPergerakan::PENAMATAN_PERKHIDMATAN)
        ->and($pergerakan->pencen_id)->toBe($pencen->id)
        ->and($pergerakan->letak_jawatan_id)->toBeNull()
        ->and($pergerakan->ptj_lama_id)->toBe($ptj->id)
        ->and($pergerakan->waran_jawatan_id)->toBe($waranJawatan->id)
        ->and($pergerakan->tarikh_putus_sandang->toDateString())->toBe($futureDate)
        ->and($pergerakan->catatan)->toBe('Bersara');
});

it('detaches waran on due penamatan when letak jawatan exists', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ LETAK', 'kod_ptj' => 2505]);

    $actor = User::create([
        'name' => 'USER LETAK',
        'email' => 'user-letak@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015535',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'LETAK DUE',
        'nokp' => '900101015535',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $letak = LetakJawatan::withoutGlobalScopes()->create([
        'ptj_id' => $ptj->id,
        'nama' => $pegawai->nama,
        'nokp' => $pegawai->nokp,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-LETAK/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PENAMATAN_PERKHIDMATAN->value,
        'tarikh_putus_sandang' => now()->toDateString(),
    ], $actor);

    $pergerakan = PergerakanPegawai::query()->first();

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->fresh()->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pergerakan)->not->toBeNull()
        ->and($pergerakan->letak_jawatan_id)->toBe($letak->id)
        ->and($pergerakan->pencen_id)->toBeNull()
        ->and($pergerakan->jenis_pergerakan)->toBe(JenisPergerakan::PENAMATAN_PERKHIDMATAN);
});

it('detaches pegawai immediately for ralat without changing status or ptj', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ RALAT', 'kod_ptj' => 2601]);

    $actor = User::create([
        'name' => 'USER RALAT',
        'email' => 'user-ralat@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015540',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'RALAT PEGAWAI',
        'nokp' => '900101015540',
        'ptj_id' => $ptj->id,
        'status' => Pegawai::STATUS_AKTIF,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-RALAT/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => false,
    ]);

    app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::RALAT->value,
        'catatan' => 'Salah assign',
    ], $actor);

    $pegawai->refresh();

    expect($waranJawatan->fresh()->pegawai_id)->toBeNull()
        ->and($pegawai->status)->toBe(Pegawai::STATUS_AKTIF)
        ->and($pegawai->ptj_id)->toBe($ptj->id)
        ->and(PergerakanPegawai::query()->count())->toBe(0);
});

it('blocks role user from removing kup penyandang', function () {
    $ptj = Ptj::create(['nama_ptj' => 'PTJ KUP', 'kod_ptj' => 3001]);

    $actor = User::create([
        'name' => 'USER KUP',
        'email' => 'user-kup@moh.gov.my',
        'password' => bcrypt('password'),
        'nokp' => '880101015507',
        'status' => true,
        'role' => 3,
        'ptj_id' => $ptj->id,
    ]);

    $this->actingAs($actor);

    $pegawai = Pegawai::withoutGlobalScopes()->create([
        'nama' => 'KUP PEGAWAI',
        'nokp' => '900101015508',
        'ptj_id' => $ptj->id,
    ]);

    $waran = Waran::create([
        'no_waran' => 'WP BUANG-KUP/2026',
        'jenis' => 'Tambah',
        'jik' => 1,
    ]);

    $waranJawatan = WaranJawatan::create([
        'waran_id' => $waran->id,
        'pegawai_id' => $pegawai->id,
        'ptj_id' => $ptj->id,
        'status' => 'active',
        'is_kup' => true,
    ]);

    expect(fn () => app(BuangPegawaiFromWaranService::class)->handle($waranJawatan, [
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN->value,
        'ptj_id' => $ptj->id,
        'tarikh_putus_sandang' => '2026-12-04',
    ], $actor))->toThrow(ValidationException::class);

    expect($waranJawatan->fresh()->pegawai_id)->toBe($pegawai->id)
        ->and(PergerakanPegawai::query()->count())->toBe(0);
});
