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
        Schema::table('applications', function (Blueprint $table) {
            $table->bigInteger('total_income')->nullable()->change();
            $table->integer('family_members')->nullable()->change();
            $table->integer('school_children')->nullable()->change();
            $table->string('parent_status')->nullable()->change();
            $table->string('father_job')->nullable()->change();
            $table->string('house_status')->nullable()->change();
            $table->string('building_type')->nullable()->change();
            $table->string('electricity')->nullable()->change();
            $table->dateTime('submitted_at')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->bigInteger('total_income')->nullable(false)->change();
            $table->integer('family_members')->nullable(false)->change();
            $table->integer('school_children')->nullable(false)->change();
            $table->string('parent_status')->nullable(false)->change();
            $table->string('father_job')->nullable(false)->change();
            $table->string('house_status')->nullable(false)->change();
            $table->string('building_type')->nullable(false)->change();
            $table->string('electricity')->nullable(false)->change();
            $table->dateTime('submitted_at')->nullable(false)->change();
        });
    }
};
