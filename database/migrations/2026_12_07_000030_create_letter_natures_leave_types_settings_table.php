<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grup 3: letter_natures, leave_types, settings
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- letter_natures ---
        Schema::create('letter_natures', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->nullable()->unique();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
        });

        // --- leave_types ---
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->nullable()->unique();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
        });

        // --- settings ---
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->string('group', 50)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('letter_natures');
    }
};
