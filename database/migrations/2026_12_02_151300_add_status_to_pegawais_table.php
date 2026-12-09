<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('pegawais', 'status')) {
            return;
        }

        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('status', 30)->default('aktif')->after('emel')->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('pegawais', 'status')) {
            return;
        }

        Schema::table('pegawais', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
