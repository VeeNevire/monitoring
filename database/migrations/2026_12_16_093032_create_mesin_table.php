<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mesin', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->enum('process_type', ['GEREK', 'OPEN', 'LAINNYA'])->default('GEREK');
            $table->enum('status', ['RUNNING', 'IDLE', 'DOWNTIME', 'MAINTENANCE'])->default('IDLE');
            $table->unsignedInteger('capacity_per_hour')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mesin');
    }
};
