<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // Kolom yang dipakai AuditService kamu
            if (!Schema::hasColumn('audit_logs', 'module')) {
                $table->string('module', 100)->nullable()->after('action')->index();
            }

            if (!Schema::hasColumn('audit_logs', 'entity_type')) {
                $table->string('entity_type', 100)->nullable()->after('module');
            }

            if (!Schema::hasColumn('audit_logs', 'entity_id')) {
                $table->unsignedBigInteger('entity_id')->nullable()->after('entity_type')->index();
            }

            if (!Schema::hasColumn('audit_logs', 'summary')) {
                $table->string('summary', 255)->nullable()->after('entity_id');
            }

            if (!Schema::hasColumn('audit_logs', 'meta')) {
                $table->json('meta')->nullable()->after('summary');
            }

            if (!Schema::hasColumn('audit_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('meta');
            }

            // Kolom user_agent sudah ada di dump, jadi ini aman-guard
            if (!Schema::hasColumn('audit_logs', 'user_agent')) {
                $table->string('user_agent', 500)->nullable()->after('ip_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // Drop hanya kolom yang kita tambahkan (kalau ada)
            if (Schema::hasColumn('audit_logs', 'module')) $table->dropColumn('module');
            if (Schema::hasColumn('audit_logs', 'entity_type')) $table->dropColumn('entity_type');
            if (Schema::hasColumn('audit_logs', 'entity_id')) $table->dropColumn('entity_id');
            if (Schema::hasColumn('audit_logs', 'summary')) $table->dropColumn('summary');
            if (Schema::hasColumn('audit_logs', 'meta')) $table->dropColumn('meta');
            if (Schema::hasColumn('audit_logs', 'ip_address')) $table->dropColumn('ip_address');
            // user_agent jangan di-drop karena bisa eksis dari awal
        });
    }
};
