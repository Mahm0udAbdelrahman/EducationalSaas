<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->foreignId('study_group_id')->nullable()->change();
            $table->foreignId('course_id')->nullable()->after('study_group_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_online')->default(false)->after('max_score');
            $table->timestamp('opens_at')->nullable()->after('is_online');
            $table->timestamp('closes_at')->nullable()->after('opens_at');
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('closes_at');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
            $table->dropColumn(['is_online', 'opens_at', 'closes_at', 'duration_minutes']);
        });
    }
};
