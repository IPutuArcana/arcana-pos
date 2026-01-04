<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up() {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_code')->unique();
            $table->foreignId('user_id')->constrained(); // Cashier
            $table->decimal('total', 10, 2);
            $table->decimal('paid_amount', 10, 2);
            $table->timestamps(); // Serves as transaction date
        });
    }
};
