<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Divide o catálogo em "Máquinas" (tratores, ceifeiras…) e "Acessórios" (alfaias rebocadas ou acopladas:
    // reboques, pulverizadores, enfardadeiras…). O admin escolhe isto em cada categoria.
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_accessory')->default(false)->after('description')->index();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['is_accessory']);
            $table->dropColumn('is_accessory');
        });
    }
};
