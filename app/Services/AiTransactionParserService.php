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
        if (blank(config('services.gemini.key'))) {
            return [
                'ok' => false,
                'message' => 'تعذر تحليل النص حاليًا. يمكنك المحاولة مرة أخرى أو إدخال العمليات يدويًا.',
                'proposals' => [],
            ];
        }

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
            return $this->failure();
        }

        if (! $response->successful()) {
            return $this->failure();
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
