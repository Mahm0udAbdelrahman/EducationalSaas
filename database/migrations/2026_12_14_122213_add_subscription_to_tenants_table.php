<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing tenants get no dates: a tenant without a trial or a paid period is complimentary and never expires.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('status')->constrained()->nullOnDelete();
            $table->timestamp('trial_ends_at')->nullable()->after('plan_id');
            $table->timestamp('subscription_ends_at')->nullable()->after('trial_ends_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['trial_ends_at', 'subscription_ends_at']);
        });
    }
};
