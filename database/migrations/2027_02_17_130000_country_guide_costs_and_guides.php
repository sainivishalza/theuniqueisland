<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Typical buying costs per country, filled in only from what a partner firm told us and shown only with an approved guide,
     * and the "How to pay safely" guide, written once here and editable in Admin, Pages.
     */
    public function up(): void
    {
        Schema::table('country_guides', function (Blueprint $table) {
            $table->decimal('legal_fee_percent', 5, 2)->nullable()->after('visa_note');
            $table->decimal('transfer_tax_percent', 5, 2)->nullable()->after('legal_fee_percent');
            $table->string('cost_note', 500)->nullable()->after('transfer_tax_percent');
        });

        if (! DB::table('pages')->where('slug', 'how-to-pay-safely')->exists()) {
            $blocks = [
                ['type' => 'text', 'data' => ['text' => 'The Unique Island never takes payments or deposits, for a sale or for a rental. You pay the seller only through a safe route that your own lawyer sets up. These steps keep your money safe.']],
                ['type' => 'heading', 'data' => ['text' => 'Before any money moves']],
                ['type' => 'list', 'data' => ['items' => [
                    'Appoint your own independent lawyer in the island\'s country. Never use a lawyer the seller or broker chose for you.',
                    'Have your lawyer check the title at the official land registry, and confirm that a foreign buyer may hold it.',
                    'See the island, in person or on a live video call, before you agree to anything.',
                    'Agree the price and the terms in a written contract that your lawyer has read.',
                ]]],
                ['type' => 'heading', 'data' => ['text' => 'Paying safely']],
                ['type' => 'list', 'data' => ['items' => [
                    'Pay into an escrow account or your lawyer\'s client account, so the money is released only when the title is transferred to you.',
                    'Find the escrow company yourself and check that it is licensed. Do not use one only because the seller suggested it.',
                    'Confirm bank details by phone with your lawyer, on a number you found yourself, before every transfer.',
                    'Never send money to a personal account, a crypto wallet or a gift card, and never pay a "reservation fee" to see an island.',
                ]]],
                ['type' => 'heading', 'data' => ['text' => 'Warning signs']],
                ['type' => 'list', 'data' => ['items' => [
                    'Pressure to pay quickly, or a price far below similar islands.',
                    'Bank details that change by email, or an account in a different name or country.',
                    'A seller who will not allow a visit, a video call or a registry check.',
                ]]],
                ['type' => 'text', 'data' => ['text' => 'If something feels wrong, stop and tell us. This is general guidance, not legal advice: your lawyer decides what is right for your purchase.']],
            ];
            DB::table('pages')->insert([
                'slug' => 'how-to-pay-safely', 'kind' => 'guide', 'is_published' => true,
                'title' => json_encode(['en' => 'How to pay safely for an island']),
                'meta_title' => 'How to pay safely for an island', 'meta_description' => 'Escrow, your own lawyer and the warning signs: how to buy an island without risking your money.',
                'blocks' => json_encode($blocks), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('country_guides', fn (Blueprint $table) => $table->dropColumn(['legal_fee_percent', 'transfer_tax_percent', 'cost_note']));
    }
};
