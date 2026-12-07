<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->string('evidence_path');
            $table->string('evidence_original_name');
            $table->string('evidence_mime_type', 100);
            $table->unsignedBigInteger('evidence_size');
            $table->text('note')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('evidence_deleted_at')->nullable();
            $table->foreignId('evidence_deleted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['task_id', 'submitted_at']);
            $table->index(['status', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_submissions');
    }
};
