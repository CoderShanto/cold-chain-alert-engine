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
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sensor_id')->constrained()->cascadeOnDelete(); // sensors টেবিলের id
            $table->decimal('value', 8, 2);
            $table->timestamp('timestamp');
            $table->timestamps();

            // Duplicate readings আটকানোর জন্য ইউনিক কনস্ট্রেইন্ট
            $table->unique(['sensor_id', 'timestamp']);
            $table->index(['sensor_id', 'timestamp']);
            $table->index('tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
