<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('question', 300)->nullable();
            $table->string('page_type', 20)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_events');
    }
};
