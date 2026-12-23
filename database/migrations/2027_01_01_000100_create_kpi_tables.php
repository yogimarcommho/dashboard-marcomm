<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('kpis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('weight', 5, 2);
            $table->string('target_text')->nullable();   // keterangan target untuk dibaca
            $table->string('measure_text')->nullable();  // cara ukur
            $table->string('months', 60)->default('1,2,3,4,5,6,7,8,9,10,11,12'); // bulan dinilai
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kpi_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('unit', 30)->nullable();
            $table->decimal('target', 14, 2);
            $table->string('target_overrides')->nullable(); // contoh: "4-12:9" target berbeda per bulan
            $table->string('direction', 10)->default('higher'); // higher | lower
            $table->decimal('share', 6, 4)->default(1);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('status', 20)->default('draft'); // draft | submitted | revision | approved
            $table->decimal('score', 6, 2)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'year', 'month']);
        });

        Schema::create('report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kpi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kpi_part_id')->constrained()->cascadeOnDelete();
            $table->decimal('target', 14, 2);
            $table->decimal('actual', 14, 2)->nullable();
            $table->text('note')->nullable();
            $table->string('evidence_link', 500)->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | revision
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->unique(['report_id', 'kpi_part_id']);
        });

        Schema::create('evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kpi_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidences');
        Schema::dropIfExists('report_items');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('kpi_parts');
        Schema::dropIfExists('kpis');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('settings');
    }
};
