<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();

            // allow = tambah hak akses; deny = cabut hak akses walau role punya
            $table->enum('effect', ['allow', 'deny'])->default('allow');

            $table->timestamps();

            $table->primary(['user_id', 'permission_id']);
            $table->index(['permission_id', 'user_id']);
            $table->index(['user_id', 'effect']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
    }
};
