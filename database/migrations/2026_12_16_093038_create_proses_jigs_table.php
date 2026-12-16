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
        Schema::create('proses_jigs', function (Blueprint $table) {
            $table->id();
            $table->string('jig_code', 50)->unique();
            $table->foreignId('stok_masuk_id')->constrained('stok_masuk')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('mesin_id')->constrained('mesin');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('open_batch_id')->nullable()->constrained('proses_opens')->nullOnDelete();
            $table->unsignedInteger('stay_quantity');
            $table->enum('stage', [
                'PASANG_JIG',
                'ACL_5_MENIT',
                'BILAS_1',
                'AIR_PLATING',
                'BILAS_2',
                'MASUK_CAT',
                'SIAP_OPEN',
                'DALAM_OPEN',
                'SELESAI',
            ])->default('PASANG_JIG');
            $table->timestamp('acl_started_at')->nullable();
            $table->timestamp('acl_completed_at')->nullable();
            $table->timestamp('gerek_completed_at')->nullable();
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
        Schema::dropIfExists('proses_jigs');
    }
};
