<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tag_task', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->unique(['task_id', 'tag_id']);
        });

        DB::statement('INSERT INTO tag_task (task_id, tag_id) SELECT id, tag_id FROM tasks WHERE tag_id IS NOT NULL');

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tag_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('tag_id')->nullable()->constrained();
        });

        DB::statement('UPDATE tasks SET tag_id = (SELECT MIN(tag_id) FROM tag_task WHERE tag_task.task_id = tasks.id)');

        Schema::dropIfExists('tag_task');
    }
};
