<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La campaña: cuándo empieza y cuándo termina.
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('active')->default(true); // interruptor manual
            $table->timestamps();

            $table->index(['active', 'starts_at', 'ends_at']);
        });

        // Los productos en oferta: precio, unidades disponibles y límite por cliente.
        Schema::create('flash_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flash_sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                          // fixed | percent
            $table->decimal('value', 12, 2);                     // precio fijo o % de descuento
            $table->unsignedInteger('quantity');                 // unidades a precio de oferta
            $table->unsignedInteger('sold')->default(0);         // unidades ya vendidas
            $table->unsignedInteger('per_customer_limit')->nullable();
            $table->timestamps();

            $table->unique(['flash_sale_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flash_sale_items');
        Schema::dropIfExists('flash_sales');
    }
};
