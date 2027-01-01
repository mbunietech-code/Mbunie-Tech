<?php

namespace App\Support;

use App\Models\IdeaSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Drops every idea submitted on the website into the "ideas" group of MChat
 * (same database, tables prefixed mc_). Best effort: a chat problem must never
 * make an idea submission fail.
 */
class IdeaChatRelay
{
    public static function post(IdeaSubmission $idea): void
    {
        try {
            if (! Schema::hasTable('mc_messages') || ! Schema::hasTable('mc_conversations')) {
                return;
            }

            $conversationId = DB::table('mc_conversations')
                ->where('type', 'group')
                ->whereRaw('LOWER(name) = ?', ['ideas'])
                ->value('id');
            if (! $conversationId) {
                return;
            }

            $lines = [
                "\u{1F4A1} New idea: {$idea->title}",
                "From {$idea->name} ({$idea->email}".($idea->phone ? ", {$idea->phone}" : '').") · {$idea->category}",
                '',
                $idea->description,
            ];
            if ($idea->attachment_name) {
                $lines[] = '';
                $lines[] = "Attachment: {$idea->attachment_name} (see Tech admin, Ideas)";
            }

            DB::table('mc_messages')->insert([
                'conversation_id' => $conversationId,
                'sender_id' => null,
                'body' => implode("\n", $lines),
                'type' => 'text',
                'read_by' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Idea could not be relayed to MChat: '.$e->getMessage());
        }
    }
}
