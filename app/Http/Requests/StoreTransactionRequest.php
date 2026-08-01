<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseRules();
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(): array
    {
        return [
            'kind' => ['required', Rule::in([
                Transaction::KIND_RECEIPT,
                Transaction::KIND_EXPENSE,
                Transaction::KIND_REIMBURSEMENT,
            ])],
            'description' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn () => $this->input('kind') === Transaction::KIND_EXPENSE),
            ],
            'amount' => ['required', 'integer', 'min:1'],
            'paid_by' => [
                'nullable',
                Rule::requiredIf(fn () => $this->input('kind') === Transaction::KIND_EXPENSE),
                Rule::in([Transaction::PAID_BY_USER, Transaction::PAID_BY_FATHER]),
            ],
            'funding_source' => [
                'nullable',
                Rule::requiredIf(fn () => $this->input('kind') === Transaction::KIND_EXPENSE
                    && $this->input('paid_by') !== Transaction::PAID_BY_FATHER),
                Rule::in([Transaction::FUNDING_PROJECT, Transaction::FUNDING_PERSONAL]),
            ],
            'contract_id' => [
                'nullable',
                Rule::exists('contracts', 'id')->whereNull('deleted_at'),
            ],
            'occurred_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $kind = $this->input('kind');

            if ($kind !== Transaction::KIND_EXPENSE) {
                foreach (['paid_by', 'funding_source', 'contract_id'] as $field) {
                    if ($this->filled($field)) {
                        $validator->errors()->add($field, 'هذا الحقل مخصص للمصروف فقط.');
                    }
                }
            }

            if ($kind === Transaction::KIND_EXPENSE && $this->input('paid_by') === Transaction::PAID_BY_FATHER
                && $this->input('funding_source') === Transaction::FUNDING_PERSONAL) {
                $validator->errors()->add('funding_source', 'مصروف الأب يكون دائمًا من أموال المشروع.');
            }
        });
    }
}
