<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_user_id')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // apa yang berubah
            $table->string('action')->index(); // created|updated|deleted|login|assign_role|grant_permission
            $table->string('auditable_type')->nullable(); // model class
            $table->unsignedBigInteger('auditable_id')->nullable();

            // snapshot
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // metadata
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->timestamps();

            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
