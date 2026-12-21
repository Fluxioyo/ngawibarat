<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sus_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sus_response_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('question_number');
            $table->unsignedTinyInteger('response');
            $table->timestamps();
            $table->unique(['sus_response_id', 'question_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sus_answers');
    }
};
