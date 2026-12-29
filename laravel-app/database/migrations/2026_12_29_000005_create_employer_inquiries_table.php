<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employer_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->string('email')->index();
            $table->string('phone', 40);
            $table->string('destination_country');
            $table->string('position');
            $table->unsignedInteger('workers_needed')->nullable();
            $table->string('target_start_date')->nullable();
            $table->text('description');
            $table->string('status')->default('new')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_inquiries');
    }
};
