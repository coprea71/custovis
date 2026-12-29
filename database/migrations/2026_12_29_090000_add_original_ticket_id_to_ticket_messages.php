<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where a merged message came from; null = its current ticket, 0 = merged before this was recorded.
        // No foreign key: the origin must stay known even if the stub ticket is deleted.
        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('original_ticket_id')->nullable()->after('ticket_id');
        });

        $targets = DB::table('tickets')->whereNotNull('merged_into_id')->distinct()->pluck('merged_into_id');

        foreach ($targets->chunk(500) as $ids) {
            DB::table('ticket_messages')->whereIn('ticket_id', $ids->all())->update(['original_ticket_id' => 0]);
        }
    }

    public function down(): void
    {
        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->dropColumn('original_ticket_id');
        });
    }
};
