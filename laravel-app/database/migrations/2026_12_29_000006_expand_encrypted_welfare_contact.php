<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_challenges', function (Blueprint $table): void {
            $table->text('preferred_contact')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('worker_challenges', function (Blueprint $table): void {
            $table->string('preferred_contact')->nullable()->change();
        });
    }
};
