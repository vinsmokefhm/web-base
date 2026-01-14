<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('icon')->nullable();

            // route/path ke halaman
            $table->string('path')->nullable(); // contoh: /users, /reports/sales

            // submenu
            $table->foreignId('parent_id')->nullable()
                ->constrained('menus')
                ->nullOnDelete();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            // kalau diisi: menu tampil hanya jika user punya permission ini
            $table->string('permission_code')->nullable()->index();

            // bantu grouping modul
            $table->string('module')->nullable()->index();

            $table->timestamps();

            $table->index(['parent_id', 'sort_order']);
            $table->index(['is_active', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
