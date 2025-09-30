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
        Schema::create("history", function(Blueprint $table){
            $table->id();
            $table->string("username");
            $table->string("msg_id");
            $table->string("role");
            $table->text("prompt");
            $table->string("prompt_type")->default("no_file");
            $table->string("chat_id")->nullable();
            $table->string("type")->default("site"); //SHOWS TYPE OF USAGE (TELEGRAM/BALE/SITE)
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
        Schema::dropIfExists("history");
    }
};
