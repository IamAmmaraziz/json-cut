<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('script');
            $table->string('audio_path')->nullable();
            $table->decimal('audio_duration_s', 10, 3)->nullable();
            $table->string('timing_mode');
            $table->string('style_preset')->default('cinematic_stick');
            $table->string('status')->default('draft');
            $table->text('status_error')->nullable();
            $table->timestamps();
        });

        Schema::create('project_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->json('document');
            $table->json('story_state')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'number']);
        });

        Schema::create('generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_version_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('chunk_index')->nullable();
            $table->string('scene_id')->nullable();
            $table->string('kind');
            $table->string('model');
            $table->json('story_state')->nullable();
            $table->longText('request');
            $table->longText('response');
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('estimated_usd', 12, 6)->nullable();
            $table->timestamps();
        });

        Schema::create('render_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_version_id')->constrained()->cascadeOnDelete();
            $table->string('profile');
            $table->string('status');
            $table->string('output_path')->nullable();
            $table->json('report')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('render_reports');
        Schema::dropIfExists('generation_logs');
        Schema::dropIfExists('project_versions');
        Schema::dropIfExists('projects');
    }
};
