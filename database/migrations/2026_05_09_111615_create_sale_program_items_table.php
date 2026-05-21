<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_program_items', function (Blueprint $table) {

            $table->id();

            $table->foreignId('sale_program_id')
                ->constrained('sale_programs')
                ->onDelete('cascade');

            // product thật
            $table->unsignedBigInteger('product_id');

            // sale | gift
            $table->enum('item_type', ['sale','gift'])
                ->default('sale');

            // quà thuộc sản phẩm sale nào
            $table->unsignedBigInteger('parent_item_id')
                ->nullable();

            // 1 sale tặng bao nhiêu
            $table->integer('gift_qty')
                ->default(1);

            // snapshot tại lúc tạo CTKM
            $table->decimal('original_price',15,2)
                ->default(0);

            $table->decimal('cost_price',15,2)
                ->default(0);

            $table->integer('discount_pct')
                ->default(0);

            // giá chốt
            $table->decimal('sale_price',15,2)
                ->default(0);

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_program_items');
    }
};