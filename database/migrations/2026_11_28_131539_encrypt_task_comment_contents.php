<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Comment contents are stored encrypted with the application key, as the TaskComment model now casts them.
     * Rows that are already encrypted are left alone, so running it again changes nothing.
     */
    public function up(): void
    {
        DB::table('task_comments')->orderBy('id')->chunkById(200, function ($comments) {
            foreach ($comments as $comment) {
                if ($comment->content === null || $this->isEncrypted($comment->content)) {
                    continue;
                }

                DB::table('task_comments')->where('id', $comment->id)->update(['content' => Crypt::encryptString($comment->content)]);
            }
        });
    }

    /**
     * Store the contents as plain text again.
     */
    public function down(): void
    {
        DB::table('task_comments')->orderBy('id')->chunkById(200, function ($comments) {
            foreach ($comments as $comment) {
                if ($comment->content !== null && $this->isEncrypted($comment->content)) {
                    DB::table('task_comments')->where('id', $comment->id)->update(['content' => Crypt::decryptString($comment->content)]);
                }
            }
        });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
