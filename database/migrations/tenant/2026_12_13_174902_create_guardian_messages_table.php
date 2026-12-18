<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 32);
            $table->string('phone', 20);
            $table->json('parameters');
            $table->text('body');
            $table->string('status', 16)->default('pending')->index();
            $table->text('error')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_messages');
    }
};
