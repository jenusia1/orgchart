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
        Schema::create('schemas', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['draft', 'published'])->default('draft');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->json('settings')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('published_from_id')->nullable(); // Для связи черновика с опубликованной версией
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->foreign('published_from_id')->references('id')->on('schemas')->onDelete('set null');
        });

        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('color')->default('112e68');
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->foreignId('schema_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('color')->nullable();
            $table->text('info')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->integer('order')->default(0);
            $table->foreignId('schema_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->index('parent_id');
            $table->index('manager_id');
            $table->foreign('parent_id')->references('id')->on('departments')->nullOnDelete();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('firstname');
            $table->string('lastname');
            $table->string('middlename')->nullable();
            $table->string('position');
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->string('post_index')->nullable();
            $table->string('post_address')->nullable();
            $table->string('room')->nullable();
            $table->json('tags')->nullable();
            $table->json('tasks')->nullable();
            $table->date('hire_date')->nullable();
            $table->date('dob')->nullable();
            $table->string('status')->nullable();
            $table->string('photo')->nullable();
            $table->string('color')->nullable();
            $table->integer('order')->default(0);
            $table->string('type')->nullable();
            $table->foreignId('schema_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->index('department_id');
            $table->index('email');
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
        });

        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('name');
            $table->string('color')->nullable();
            $table->integer('order')->default(0);
            $table->foreignId('schema_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->index('department_id');
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
        });

        Schema::create('schema_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schema_id')->constrained()->onDelete('cascade');
            $table->json('data');
            $table->string('reason')->nullable(); // publish/backup/milestone
            $table->string('version')->nullable(); // v1.0, v1.5
            $table->timestamps();
        });

        Schema::create('schema_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schema_id')->constrained()->onDelete('cascade');
            $table->string('entity_type'); // employee, department, vacancy
            $table->unsignedBigInteger('entity_id');
            $table->string('field');
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->foreignId('user_id')->constrained();
            $table->string('batch_id')->nullable()->index();
            $table->foreignId('snapshot_id')->nullable()->constrained('schema_snapshots');
            $table->timestamps();

            $table->index(['schema_id', 'entity_type', 'entity_id']);
            $table->index('created_at');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->foreign('manager_id')->references('id')->on('employees')->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('manager_id')->references('id')->on('employees')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('schema_changes');
        Schema::dropIfExists('schema_snapshots');
        Schema::dropIfExists('vacancies');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('organizations');
        Schema::dropIfExists('schemas');

        Schema::enableForeignKeyConstraints();
    }
};
