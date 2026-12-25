<?php

use App\Models\AiProvider;
use Illuminate\Database\Migrations\Migration;

/** Ready rows for two more free AI services, asked after the ones already set up. A row is skipped until its key is pasted in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['name' => 'Groq', 'base_url' => 'https://api.groq.com/openai/v1', 'model' => 'openai/gpt-oss-120b'],
            ['name' => 'Google AI Studio (Gemini)', 'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai', 'model' => 'gemini-3.5-flash-lite'],
        ] as $row) {
            if (! AiProvider::where('base_url', 'like', $row['base_url'].'%')->exists()) {
                AiProvider::create($row + ['api_key' => '', 'is_active' => true, 'sort' => (int) AiProvider::max('sort') + 1]);
            }
        }
    }

    public function down(): void
    {
        // Rows with a saved key are kept: removing them would lose the key.
        AiProvider::whereIn('name', ['Groq', 'Google AI Studio (Gemini)'])->get()->filter(fn (AiProvider $p) => (string) $p->api_key === '')->each->delete();
    }
};
