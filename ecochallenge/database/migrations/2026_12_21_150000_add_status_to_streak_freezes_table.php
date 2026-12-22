<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasStatus = Schema::hasColumn('streak_freezes', 'status');
        $hasResolvedAt = Schema::hasColumn('streak_freezes', 'resolved_at');
        $hasResolvedBy = Schema::hasColumn('streak_freezes', 'resolved_by');

        Schema::table('streak_freezes', function (Blueprint $table) use ($hasStatus, $hasResolvedAt, $hasResolvedBy) {
            if (! $hasStatus) {
                $table->string('status', 20)->default('active')->after('marked_by');
            }

            if (! $hasResolvedAt) {
                $table->timestamp('resolved_at')->nullable()->after('status');
            }

            if (! $hasResolvedBy) {
                $table->foreignId('resolved_by')
                    ->nullable()
                    ->after('resolved_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        $hasResolvedBy = Schema::hasColumn('streak_freezes', 'resolved_by');
        $colsToDrop = array_values(array_filter(
            ['status', 'resolved_at'],
            fn (string $col) => Schema::hasColumn('streak_freezes', $col)
        ));

        Schema::table('streak_freezes', function (Blueprint $table) use ($hasResolvedBy, $colsToDrop) {
            if ($hasResolvedBy) {
                $table->dropConstrainedForeignId('resolved_by');
            }

            if ($colsToDrop !== []) {
                $table->dropColumn($colsToDrop);
            }
        });
    }
};