<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('streak_freezes')) {
            Schema::create('streak_freezes', function (Blueprint $table) {
                $table->id();
                $table->date('freeze_date')->unique();
                $table->string('reason', 255);
                $table->foreignId('marked_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('streak_freezes');
    }
};