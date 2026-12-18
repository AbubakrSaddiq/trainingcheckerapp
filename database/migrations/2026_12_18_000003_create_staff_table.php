<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('staff_id')->unique();
            $table->string('surname');
            $table->string('first_name');
            $table->string('other_names')->nullable();
            $table->string('gender');
            $table->string('designation');
            $table->string('grade_level');
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('employment_status')->default('active')->index();
            $table->string('official_email')->nullable()->unique();
            $table->string('phone_number')->nullable();
            $table->timestamps();

            $table->index(['surname', 'first_name']);

            // A unit is only allowed if it belongs to the same department.
            $table->foreign(['unit_id', 'department_id'])
                ->references(['id', 'department_id'])
                ->on('units')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
