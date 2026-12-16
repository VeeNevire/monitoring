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
        Schema::create('proses_opens', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->foreignId('mesin_id')->constrained('mesin');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('user_id')->constrained('users');
            $table->enum('stage', ['BILAS_OPEN', 'OPEN_PROSES', 'SUHU_200_SELESAI'])->default('BILAS_OPEN');
            $table->unsignedTinyInteger('jig_count')->default(0);
            $table->unsignedInteger('total_stay')->default(0);
            $table->unsignedSmallInteger('temperature_celsius')->nullable();
            $table->unsignedInteger('good_quantity')->default(0);
            $table->unsignedInteger('reject_quantity')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('stage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proses_opens');
    }
};
