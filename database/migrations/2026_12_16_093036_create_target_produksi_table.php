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
        Schema::create('target_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mesin_id')->constrained('mesin')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->date('target_date');
            $table->unsignedSmallInteger('target_open_batches')->default(6);
            $table->unsignedSmallInteger('jigs_per_batch')->default(6);
            $table->unsignedInteger('stay_per_jig')->default(250);
            $table->unsignedInteger('target_quantity');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['mesin_id', 'product_id', 'target_date']);
            $table->index('target_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('target_produksi');
    }
};
