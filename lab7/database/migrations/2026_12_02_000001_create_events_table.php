<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->text('description');
            $table->string('category', 40)->default('Academic');
            $table->dateTime('starts_at');
            $table->string('venue', 120);
            $table->unsignedInteger('capacity');
            $table->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $table->timestamps();

           
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
