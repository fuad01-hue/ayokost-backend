<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('call_sessions')) {
            Schema::create('call_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('call_id')->unique();
                $table->string('tenant_name')->index();
                $table->string('caller_role', 20); // tenant | owner
                $table->string('status', 20)->default('ringing')->index(); // ringing | accepted | ended
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_sessions');
    }
};
