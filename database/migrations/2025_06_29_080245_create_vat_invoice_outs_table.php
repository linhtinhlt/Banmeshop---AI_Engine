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
        Schema::create('vat_invoice_outs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // mã hóa đơn nội bộ
            $table->string('order_code')->nullable(); // mã phiếu xuất (wo)
            $table->unsignedBigInteger('wo_id')->nullable(); // liên kết với warehouseout
            $table->string('serial'); // 1C23TPA
            $table->string('symbol'); // HDGTGT, C23TTV, v.v.
            $table->date('date_export');
            $table->string('currency', 10)->default('VND');
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(10);
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2); // chưa VAT
            $table->decimal('amount', 12, 2); // đã VAT
            $table->string('amount_in_words')->nullable();
            $table->tinyInteger('payment_type')->nullable(); // 4 = chuyển khoản, ...
            $table->string('cus_name')->nullable();
            $table->string('cus_buyer')->nullable();
            $table->string('cus_address')->nullable();
            $table->string('cus_phone')->nullable();
             $table->string('cus_tax_code')->nullable();
            $table->text('raw_response')->nullable(); // lưu XML hoặc phản hồi API
            $table->boolean('is_signed')->default(false);
            $table->string('inv_code')->nullable();       // Số hóa đơn chính thức
            $table->string('inv_serial')->nullable();     // Ký hiệu hóa đơn
            $table->string('pdf_url')->nullable();        // Link file PDF
            $table->string('view_url')->nullable();       // Link xem online
            $table->string('id_attr')->nullable();        // Mã dùng thao tác với PA
               $table->string('nextaction')->nullable();    
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vat_invoice_outs');
    }
};
