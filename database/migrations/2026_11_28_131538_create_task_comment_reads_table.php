<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How far each account has read the discussion (chat) of each task: comments after last_read_comment_id that
     * someone else wrote are unread.
     */
    public function up(): void
    {
        Schema::create('task_comment_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('last_read_comment_id')->nullable()->constrained('task_comments')->nullOnDelete();
            $table->timestamp('read_at')->nullable();

            $table->unique(['task_id', 'account_id']);
            $table->index('account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_comment_reads');
    }
};
