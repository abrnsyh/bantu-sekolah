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
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->index()->constrained();
            $table->foreignId('created_by')->index()->constrained('users');
            $table->string('academic_year');
            $table->string('status')->index();
            $table->bigInteger('total_income');
            $table->integer('family_members');
            $table->integer('school_children');
            $table->string('parent_status');
            $table->string('father_job');
            $table->string('house_status');
            $table->string('building_type');
            $table->string('electricity');
            $table->dateTime('submitted_at');
            $table->unique(['student_id', 'academic_year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
