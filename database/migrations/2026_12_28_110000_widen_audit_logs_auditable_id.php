<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // OAuth clients have UUID keys, which MySQL/MariaDB refuse in an integer column.
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('auditable_id', 36)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Fails on purpose once UUID entries exist: audit entries are not dropped silently.
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('auditable_id')->nullable()->change();
        });
    }
};
