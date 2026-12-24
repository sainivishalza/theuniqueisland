<?php

namespace App\Support\Agent;

/** What the model decided about one message: the reply it would send, what the message is about, and whether a person must take over. */
final readonly class AgentAnswer
{
    public const INTENTS = ['buyer_question', 'rent_question', 'viewing_request', 'offer', 'broker_update', 'broker_documents', 'general', 'not_for_us'];

    public function __construct(
        public string $reply,
        public string $intent,
        public bool $handoff,
        public string $handoffReason = '',
        public string $model = '',
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        /** @var array<string, mixed> everything the model returned, for jobs that ask for more than a reply */
        public array $data = [],
    ) {}

    /** @param array<string, mixed> $data decoded from the model's JSON */
    public static function fromArray(array $data, string $model = '', int $in = 0, int $out = 0): self
    {
        $intent = in_array($data['intent'] ?? null, self::INTENTS, true) ? $data['intent'] : 'general';

        return new self(trim((string) ($data['reply'] ?? '')), $intent, (bool) ($data['handoff'] ?? true), trim((string) ($data['handoff_reason'] ?? '')), $model, $in, $out, $data);
    }
}
