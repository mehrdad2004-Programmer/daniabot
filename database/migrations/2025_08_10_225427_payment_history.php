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
        Schema::create("payment_history", function(Blueprint $table){
            $table->id();
            $table->string("username");
            $table->string("amount");
            $table->string("authority");
            $table->string("product");
            $table->string("ref_id")->nullable();
            $table->string("status")->default("NOK");
            $table->string("date");
            $table->string("time");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("payment_history");
    }
};
