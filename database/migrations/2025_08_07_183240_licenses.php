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
        Schema::create("licenses", function(Blueprint $table){
            $table->id();
            $table->string("username");
            $table->string("license");
            $table->string("text_no");
            $table->integer("image_no");
            $table->integer("ocr_no");
            $table->timestamp("expire_at");
            $table->string("price");
            $table->string("status");
            $table->string("date");
            $table->string("time");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("licenses");
    }
};
