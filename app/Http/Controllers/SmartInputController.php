<?php

namespace App\Http\Controllers;

use App\Http\Requests\AiPreviewRequest;
use App\Models\Contract;
use App\Models\Transaction;
use App\Services\AiTransactionParserService;
use App\Services\TransactionWriteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SmartInputController extends Controller
{
    public function index(): View
    {
        return view('smart-input.index', [
            'contracts' => Contract::orderBy('name')->get(),
            'proposals' => session('ai_proposals', []),
            'sourceText' => old('source_text', session('ai_source_text', '')),
            'message' => session('ai_message'),
        ]);
    }

    public function preview(AiPreviewRequest $request, AiTransactionParserService $parser): RedirectResponse
    {
        $result = $parser->parse($request->validated('source_text'));

        session([
            'ai_source_text' => $request->validated('source_text'),
            'ai_proposals' => $result['proposals'],
            'ai_message' => $result['message'],
        ]);

        return redirect()->route('smart-input.index');
    }

    public function confirm(Request $request, TransactionWriteService $writeService): RedirectResponse
    {
        $proposals = collect(session('ai_proposals', []));
        $selected = collect($request->input('selected', []))
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->values();

        if ($selected->isEmpty()) {
            throw ValidationException::withMessages([
                'selected' => 'اختر عملية واحدة على الأقل للحفظ.',
            ]);
        }

        $editedProposals = $request->input('proposals', []);
        $items = $selected
            ->map(function (int $index) use ($proposals, $editedProposals): ?array {
                $proposal = $proposals->get($index);

                if (! is_array($proposal)) {
                    return null;
                }

                $edited = is_array($editedProposals[$index] ?? null) ? $editedProposals[$index] : [];

                $hasEdited = fn (string $key): bool => array_key_exists($key, $edited);

                return array_merge($proposal, [
                    'kind' => $edited['kind'] ?? $proposal['kind'] ?? null,
                    'description' => $edited['description'] ?? $proposal['description'] ?? null,
                    'amount' => $edited['amount'] ?? $proposal['amount'] ?? null,
                    'paid_by' => $hasEdited('paid_by')
                        ? (blank($edited['paid_by']) ? null : $edited['paid_by'])
                        : ($proposal['paid_by'] ?? null),
                    'funding_source' => $hasEdited('funding_source')
                        ? (blank($edited['funding_source']) ? null : $edited['funding_source'])
                        : ($proposal['funding_source'] ?? null),
                    'contract_id' => $hasEdited('contract_id')
                        ? (blank($edited['contract_id']) ? null : $edited['contract_id'])
                        : ($proposal['contract_id'] ?? null),
                    'occurred_at' => $edited['occurred_at'] ?? $proposal['occurred_at'] ?? null,
                    'notes' => $edited['notes'] ?? $proposal['notes'] ?? null,
                    'created_via' => Transaction::VIA_AI,
                ]);
            })
            ->filter()
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'selected' => 'لا توجد عمليات صالحة للحفظ.',
            ]);
        }

        DB::transaction(function () use ($items, $writeService): void {
            foreach ($items as $item) {
                $this->validateProposal($item);
                $writeService->create($item);
            }
        });

        session()->forget(['ai_proposals', 'ai_source_text', 'ai_message']);

        return redirect()->route('transactions.index')->with('status', 'تم حفظ العمليات المختارة بعد المراجعة.');
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function validateProposal(array $item): void
    {
        Validator::make($item, [
            'kind' => ['required', Rule::in([
                Transaction::KIND_RECEIPT,
                Transaction::KIND_EXPENSE,
                Transaction::KIND_REIMBURSEMENT,
            ])],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'paid_by' => ['nullable', Rule::in([Transaction::PAID_BY_USER, Transaction::PAID_BY_FATHER])],
            'funding_source' => ['nullable', Rule::in([Transaction::FUNDING_PROJECT, Transaction::FUNDING_PERSONAL])],
            'contract_id' => ['nullable', Rule::exists('contracts', 'id')->whereNull('deleted_at')],
            'occurred_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'created_via' => ['required', Rule::in([Transaction::VIA_AI])],
        ])->validate();
    }
}
