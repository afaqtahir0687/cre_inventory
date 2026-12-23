<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->foreignId('product_id')->constrained()->onDelete('restrict');
            $table->date('adjustment_date');
            $table->enum('direction', ['in', 'out'])->default('in');
            $table->decimal('quantity', 15, 2);
            $table->string('reason')->default('other');
            $table->text('notes')->nullable();
            $table->integer('stock_before')->default(0);
            $table->integer('stock_after')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'product_id']);
            $table->index(['shop_id', 'adjustment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
