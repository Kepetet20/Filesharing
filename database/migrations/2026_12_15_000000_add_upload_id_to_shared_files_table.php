<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shared_files', function (Blueprint $table) {
            $table->string('upload_id', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('shared_files', function (Blueprint $table) {
            $table->dropUnique(['upload_id']);
            $table->dropColumn('upload_id');
        });
    }
};
