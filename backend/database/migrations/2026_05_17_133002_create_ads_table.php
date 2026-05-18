<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('slug');
            $table->text('description');
            $table->decimal('price', 15, 2)->nullable();
            $table->boolean('is_negotiable')->default(false);
            $table->string('location');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('images')->nullable(); // JSON array of image file paths
            $table->string('status')->default('pending'); // pending, active, sold, rejected
            $table->string('premium_type')->default('free'); // free, featured, highlighted
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads');
    }
};
