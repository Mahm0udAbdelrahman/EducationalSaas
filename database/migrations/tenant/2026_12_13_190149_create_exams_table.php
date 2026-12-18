<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_group_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('held_on');
            $table->decimal('max_score', 6, 2);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['study_group_id', 'held_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
