<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            if (! Schema::hasColumn('servicios', 'categoria')) {
                $table->string('categoria', 50)->nullable()->after('nombre');
            }
            if (! Schema::hasColumn('servicios', 'duracion')) {
                $table->string('duracion', 50)->nullable()->after('precio');
            }
        });
    }

    public function down(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->dropColumn(['categoria', 'duracion']);
        });
    }
};