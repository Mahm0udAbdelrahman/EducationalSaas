<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardian_messages', function (Blueprint $table) {
            $table->string('channel', 16)->default('whatsapp')->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('guardian_messages', function (Blueprint $table) {
            $table->dropColumn('channel');
        });
    }
};
