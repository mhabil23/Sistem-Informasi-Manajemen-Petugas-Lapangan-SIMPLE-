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
        Schema::create('respondent_rejections', function (Blueprint $table) {
            $table->id();
            $table->string('rejection_number')->unique();
            $table->foreignId('respondent_id')->constrained('respondents')->onDelete('cascade');
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->onDelete('set null');
            $table->foreignId('officer_id')->constrained('users')->onDelete('cascade');
            $table->date('rejection_date');
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->string('signer_type')->default('respondent'); // respondent | witness
            $table->string('witness_name')->nullable();
            $table->string('witness_position')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('officer_signature_path')->nullable();
            $table->string('status')->default('pending'); // pending | approved | rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('replacement_respondent_id')->nullable()->constrained('respondents')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respondent_rejections');
    }
};
