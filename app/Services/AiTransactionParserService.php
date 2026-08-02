<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AiTransactionParserService
{
    /**
     * @return array{ok: bool, message: string|null, proposals: array<int, array<string, mixed>>}
     */
    public function parse(string $sourceText): array
    {
        if (filled(config('services.groq.key'))) {
            return $this->parseWithGroq($sourceText);
        }

        if (filled(config('services.gemini.key'))) {
            return $this->parseWithGemini($sourceText);
        }

        return $this->fallbackOrFailure($sourceText);
    }

    /**
     * @return array{ok: bool, message: string|null, proposals: array<int, array<string, mixed>>}
     */
    private function parseWithGroq(string $sourceText): array
    {
        try {
            $response = Http::timeout(15)
                ->withToken((string) config('services.groq.key'))
                ->baseUrl(rtrim((string) config('services.groq.base_url'), '/'))
                ->post('/chat/completions', [
                    'model' => config('services.groq.model'),
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $this->systemPrompt(),
                        ],
                        [
                            'role' => 'user',
                            'content' => $sourceText,
                        ],
                    ],
                    'temperature' => 0,
                    'response_format' => [
                        'type' => 'json_schema',
                        'json_schema' => [
                            'name' => 'transaction_parse_result',
                            'strict' => true,
                            'schema' => $this->jsonSchema(),
                        ],
                    ],
                ]);
        } catch (ConnectionException) {
            return $this->fallbackOrFailure($sourceText);
        }

        if (! $response->successful()) {
            return $this->fallbackOrFailure($sourceText);
        }

        $decoded = json_decode((string) Arr::get($response->json(), 'choices.0.message.content'), true);

        return $this->resultFromDecoded($decoded, $sourceText);
    }

    /**
     * @return array{ok: bool, message: string|null, proposals: array<int, array<string, mixed>>}
     */
    private function parseWithGemini(string $sourceText): array
    {
        try {
            $response = Http::timeout(15)
                ->baseUrl(rtrim((string) config('services.gemini.base_url'), '/'))
                ->post('/v1beta/models/'.config('services.gemini.model').':generateContent?key='.config('services.gemini.key'), [
                    'contents' => [[
                        'parts' => [[
                            'text' => $this->prompt($sourceText),
                        ]],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (ConnectionException) {
            return $this->fallbackOrFailure($sourceText);
        }

        if (! $response->successful()) {
            return $this->fallbackOrFailure($sourceText);
        }

        $payload = $response->json();
        $json = Arr::get($payload, 'candidates.0.content.parts.0.text');

        if (is_array($payload) && isset($payload['transactions'])) {
            $decoded = $payload;
        } elseif (is_string($json)) {
            $decoded = json_decode($json, true);
        } else {
            $decoded = null;
        }

        if (! is_array($decoded)) {
            return $this->failure();
        }

        return $this->resultFromDecoded($decoded, $sourceText);
    }

    /**
     * @param  array<string, mixed>|null  $decoded
     * @return array{ok: bool, message: string|null, proposals: array<int, array<string, mixed>>}
     */
    private function resultFromDecoded(?array $decoded, string $sourceText): array
    {
        if (! is_array($decoded)) {
            return $this->failure();
        }

        $proposals = collect($decoded['transactions'] ?? $decoded)
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item) => $this->normalizeProposal($item, $sourceText))
            ->filter()
            ->values()
            ->all();

        if ($proposals === []) {
            return $this->failure('لم يتم العثور على عمليات واضحة في النص.');
        }

        return [
            'ok' => true,
            'message' => null,
            'proposals' => $proposals,
        ];
    }

    /**
     * @return array{ok: bool, message: string|null, proposals: array<int, array<string, mixed>>}
     */
    private function fallbackOrFailure(string $sourceText): array
    {
        $proposals = $this->parseLocally($sourceText);

        if ($proposals === []) {
            return $this->failure();
        }

        return [
            'ok' => true,
            'message' => 'تم تحليل النص محليًا لأن خدمة التحليل الذكي غير متاحة مؤقتًا. يرجى مراجعة العملية قبل الحفظ.',
            'proposals' => $proposals,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseLocally(string $sourceText): array
    {
        return collect(preg_split('/[\r\n؛]+/u', $sourceText) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->reject(fn (string $line) => preg_match('/(الإجمالي|الاجمالي|المتبقي|يتبقى|الناتج)/u', $line) === 1)
            ->map(fn (string $line) => $this->localProposalFromLine($line, $sourceText))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function localProposalFromLine(string $line, string $sourceText): ?array
    {
        if (! preg_match('/(?P<number>[0-9٠-٩][0-9٠-٩٬,]*)\s*(?P<unit>الف|ألف|الاف|آلاف|مليون|ملايين)?/u', $line, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $amount = $this->integerFromArabicDigits($match['number'][0]);
        $unit = $match['unit'][0] ?? '';

        if (in_array($unit, ['الف', 'ألف', 'الاف', 'آلاف'], true)) {
            $amount *= 1000;
        } elseif (in_array($unit, ['مليون', 'ملايين'], true)) {
            $amount *= 1000000;
        }

        if ($amount < 1) {
            return null;
        }

        $description = trim(str_replace($match[0][0], '', $line));
        $description = preg_replace('/\s+/u', ' ', $description) ?: '';

        $kind = Transaction::KIND_EXPENSE;
        if (preg_match('/(استلم|استلام|وصلني|دخل|دفعة من العميل|من العميل)/u', $line) === 1) {
            $kind = Transaction::KIND_RECEIPT;
        } elseif (preg_match('/(تعويض|مرتجع|استرجاع|رجع لي|رد لي|سدد لي)/u', $line) === 1) {
            $kind = Transaction::KIND_REIMBURSEMENT;
        }

        $paidBy = null;
        $fundingSource = null;
        if ($kind === Transaction::KIND_EXPENSE) {
            $paidBy = preg_match('/(الوالد|ابي|أبي|ابوي|أبوي)/u', $line) === 1
                ? Transaction::PAID_BY_FATHER
                : Transaction::PAID_BY_USER;
            $fundingSource = $paidBy === Transaction::PAID_BY_FATHER || preg_match('/(من المشروع|من الصندوق|تحويل|حساب المشروع)/u', $line) === 1
                ? Transaction::FUNDING_PROJECT
                : Transaction::FUNDING_PERSONAL;
        }

        return $this->normalizeProposal([
            'kind' => $kind,
            'description' => $description !== '' ? $description : $line,
            'amount' => $amount,
            'paid_by' => $paidBy,
            'funding_source' => $fundingSource,
            'occurred_at' => now(config('app.timezone'))->format('Y-m-d\TH:i'),
            'ai_confidence' => 70,
            'review_reason' => 'تم استخراج العملية محليًا من نص واضح. يرجى مراجعتها قبل الحفظ.',
        ], $sourceText);
    }

    private function integerFromArabicDigits(string $value): int
    {
        $normalized = strtr($value, [
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
            '٬' => '',
            ',' => '',
        ]);

        return (int) preg_replace('/\D+/', '', $normalized);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function normalizeProposal(array $item, string $sourceText): ?array
    {
        $description = trim((string) ($item['description'] ?? ''));

        if ($description !== '' && preg_match('/(الإجمالي|الاجمالي|المتبقي|يتبقى|الناتج)/u', $description)) {
            return null;
        }

        $kind = (string) ($item['kind'] ?? '');
        $paidBy = $item['paid_by'] ?? null;
        $fundingSource = $item['funding_source'] ?? null;

        if ($kind === Transaction::KIND_EXPENSE && $paidBy === Transaction::PAID_BY_FATHER) {
            $fundingSource = Transaction::FUNDING_PROJECT;
        }

        $proposal = [
            'kind' => $kind,
            'description' => $description,
            'amount' => (int) ($item['amount'] ?? 0),
            'paid_by' => $paidBy,
            'funding_source' => $fundingSource,
            'contract_id' => $item['contract_id'] ?? null,
            'occurred_at' => blank($item['occurred_at'] ?? null)
                ? now(config('app.timezone'))->format('Y-m-d\TH:i')
                : $item['occurred_at'],
            'notes' => $item['notes'] ?? null,
            'created_via' => Transaction::VIA_AI,
            'source_text' => $sourceText,
            'ai_confidence' => max(0, min(100, (int) ($item['ai_confidence'] ?? 60))),
            'review_reason' => $item['review_reason'] ?? 'يرجى مراجعة العملية قبل الحفظ.',
            'amount_suggestions' => $item['amount_suggestions'] ?? [],
        ];

        $validator = Validator::make($proposal, [
            'kind' => ['required', Rule::in([Transaction::KIND_RECEIPT, Transaction::KIND_EXPENSE, Transaction::KIND_REIMBURSEMENT])],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'paid_by' => ['nullable', Rule::in([Transaction::PAID_BY_USER, Transaction::PAID_BY_FATHER])],
            'funding_source' => ['nullable', Rule::in([Transaction::FUNDING_PROJECT, Transaction::FUNDING_PERSONAL])],
            'occurred_at' => ['required', 'date'],
            'ai_confidence' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        if ($validator->fails()) {
            return null;
        }

        if ($proposal['kind'] !== Transaction::KIND_EXPENSE) {
            $proposal['paid_by'] = null;
            $proposal['funding_source'] = null;
            $proposal['contract_id'] = null;
        }

        return $proposal;
    }

    private function prompt(string $sourceText): string
    {
        return <<<PROMPT
حلل النص العربي/اليمني التالي إلى JSON فقط. لا تحفظ شيئًا. تجاهل أسطر الإجمالي والمتبقي والناتج. أعد مصفوفة transactions.
كل عملية تحتوي: kind(receipt|expense|reimbursement), description, amount كعدد صحيح بالريال اليمني, paid_by(user|father|null), funding_source(project|personal|null), occurred_at بصيغة YYYY-MM-DDTHH:MM, notes, ai_confidence من 0 إلى 100, review_reason.
الأب يدفع دائمًا من أموال المشروع. المصروف الشخصي funding_source=personal. لا تخمن مبلغًا غامضًا.

النص:
{$sourceText}
PROMPT;
    }

    private function systemPrompt(): string
    {
        return 'حلل النص العربي/اليمني إلى JSON فقط حسب المخطط. تجاهل أسطر الإجمالي والمتبقي والناتج. لا تخمن مبلغًا غامضًا. كل المبالغ أعداد صحيحة بالريال اليمني. الأب يدفع دائمًا من أموال المشروع. المصروف الشخصي funding_source=personal.';
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'transactions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'kind' => ['type' => 'string', 'enum' => ['receipt', 'expense', 'reimbursement']],
                            'description' => ['type' => 'string'],
                            'amount' => ['type' => 'integer', 'minimum' => 1],
                            'paid_by' => ['type' => ['string', 'null'], 'enum' => ['user', 'father', null]],
                            'funding_source' => ['type' => ['string', 'null'], 'enum' => ['project', 'personal', null]],
                            'contract_id' => ['type' => ['integer', 'null']],
                            'occurred_at' => ['type' => ['string', 'null']],
                            'notes' => ['type' => ['string', 'null']],
                            'ai_confidence' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                            'review_reason' => ['type' => 'string'],
                            'amount_suggestions' => [
                                'type' => 'array',
                                'items' => ['type' => 'integer'],
                            ],
                        ],
                        'required' => [
                            'kind',
                            'description',
                            'amount',
                            'paid_by',
                            'funding_source',
                            'contract_id',
                            'occurred_at',
                            'notes',
                            'ai_confidence',
                            'review_reason',
                            'amount_suggestions',
                        ],
                    ],
                ],
            ],
            'required' => ['transactions'],
        ];
    }

    /**
     * @return array{ok: false, message: string, proposals: array<int, array<string, mixed>>}
     */
    private function failure(string $message = 'تعذر تحليل النص حاليًا. يمكنك المحاولة مرة أخرى أو إدخال العمليات يدويًا.'): array
    {
        return [
            'ok' => false,
            'message' => $message,
            'proposals' => [],
        ];
    }
}
