<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zeolite_modules', function (Blueprint $table) {
            $table->id();
            $table->string('module_code')->unique();
            $table->string('zeolite_type');
            $table->decimal('initial_mass_g', 10, 2);
            $table->string('status')->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zeolite_modules');
    }
};