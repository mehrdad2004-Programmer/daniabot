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
        Schema::create("active_plans", function(Blueprint $table){
            $table->id();
            $table->string("username");
            $table->string("generate");
            $table->string("ocr");
            $table->string("text");
            $table->string("type");
            $table->string("title");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("active_plans");
    }
};
