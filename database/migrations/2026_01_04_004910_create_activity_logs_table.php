<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up() {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('action'); // e.g., "UPDATE PRICE"
            $table->text('description'); // e.g., "Changed from 5000 to 6000"
            $table->timestamps();
        });
    }
};
