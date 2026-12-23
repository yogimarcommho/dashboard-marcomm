<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('workspace', 20)->nullable()->after('position'); // kevin|kelly|bowo|rafi|mutek|indah
        });
        Schema::table('kpi_parts', function (Blueprint $table) {
            $table->string('auto_source', 40)->nullable()->after('sort');
        });

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->date('due_date')->nullable();
            $table->string('priority', 10)->default('normal'); // tinggi|normal|rendah
            $table->string('status', 15)->default('baru'); // baru|dikerjakan|selesai
            $table->string('kind', 15)->default('pribadi'); // pribadi|delegasi|sistem
            $table->foreignId('kpi_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('meeting_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('system_key', 120)->nullable()->unique();
            $table->timestamp('completed_at')->nullable();
            $table->date('ext_date')->nullable();
            $table->string('ext_reason')->nullable();
            $table->string('ext_status', 10)->nullable(); // menunggu|disetujui|ditolak
            $table->timestamps();
            $table->index(['assignee_id', 'status']);
        });

        Schema::create('task_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->timestamps();
        });

        Schema::create('design_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('branch', 60)->nullable();
            $table->text('details')->nullable();
            $table->string('sla_class', 10); // rutin|menengah|besar
            $table->timestamp('brief_at');
            $table->date('deadline');
            $table->string('stage', 15)->default('desain'); // desain|approval|revisi|produksi|pemasangan|selesai
            $table->unsignedTinyInteger('revisions')->default(0);
            $table->timestamp('approval_requested_at')->nullable();
            $table->unsignedSmallInteger('approval_wait_days')->default(0);
            $table->timestamp('finished_at')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('photo_name')->nullable();
            $table->string('brief_path')->nullable();
            $table->string('brief_name')->nullable();
            $table->timestamps();
        });

        Schema::create('souvenirs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->string('category', 60)->nullable();
            $table->string('type', 10)->default('rutin'); // rutin|seasonal|arsip
            $table->unsignedInteger('branch_standard')->nullable();
            $table->unsignedInteger('global_standard')->nullable();
            $table->timestamps();
        });

        Schema::create('souvenir_standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('souvenir_id')->constrained()->cascadeOnDelete();
            $table->string('branch', 60);
            $table->unsignedInteger('standard');
            $table->timestamps();
            $table->unique(['souvenir_id', 'branch']);
        });

        Schema::create('souvenir_type_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('souvenir_id')->constrained()->cascadeOnDelete();
            $table->string('from_type', 10);
            $table->string('to_type', 10);
            $table->string('reason')->nullable();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('menunggu'); // menunggu|disetujui|ditolak|otomatis
            $table->timestamps();
        });

        Schema::create('stock_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('status', 10)->default('preview'); // preview|tersimpan
            $table->timestamp('saved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_upload_id')->constrained()->cascadeOnDelete();
            $table->string('branch', 60);
            $table->string('code', 60);
            $table->string('name');
            $table->string('category', 60)->nullable();
            $table->integer('qty');
            $table->foreignId('souvenir_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = semua tim
            $table->string('title');
            $table->date('date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('log_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->date('date');
            $table->string('title');
            $table->json('data')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'type', 'date']);
        });

        // Isi profil Meja Kerja & sumber isian otomatis untuk data Tahap 1 yang sudah ada.
        foreach (['kevin', 'kelly', 'bowo', 'rafi', 'mutek', 'indah'] as $slug) {
            DB::table('users')->where('email', "$slug@marcomm.local")->update(['workspace' => $slug]);
        }
        foreach (\Database\Seeders\KpiData::AUTO as $slug => $map) {
            $userId = DB::table('users')->where('workspace', $slug)->value('id');
            if (!$userId) {
                continue;
            }
            foreach ($map as $label => $source) {
                $kpiIds = DB::table('kpis')->where('user_id', $userId)->pluck('id');
                DB::table('kpi_parts')->whereIn('kpi_id', $kpiIds)->where('label', $label)->whereNull('auto_source')->update(['auto_source' => $source]);
            }
        }
    }

    public function down(): void
    {
        foreach (['log_entries', 'events', 'stock_rows', 'stock_uploads', 'souvenir_type_changes', 'souvenir_standards', 'souvenirs', 'design_jobs', 'task_updates', 'tasks', 'meetings'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('kpi_parts', fn (Blueprint $table) => $table->dropColumn('auto_source'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('workspace'));
    }
};
