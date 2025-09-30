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
        Schema::create("payments", function(Blueprint $table){
            $table->id();
            $table->string("username");
            $table->string("type")->default("license");
            $table->string("license");
            $table->string("amount");
            $table->string("RRN");
            $table->string("token");
            $table->string("date");
            $table->string("time");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("payments");
    }
};
