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
        Schema::create('cms_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('types_label');
            $table->json('types');
            $table->json('questions');
            $table->text('note')->nullable();
            $table->string('button_label');
            $table->text('confirmation');
            $table->unsignedSmallInteger('keep_months');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_forms');
    }
};
