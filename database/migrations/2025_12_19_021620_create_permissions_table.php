<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();       // contoh: users.manage.view
            $table->string('module')->index();      // contoh: users, reports, inventory
            $table->string('label')->nullable();    // nama tampilan
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['module', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
