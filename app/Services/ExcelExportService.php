<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Transaction;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function __construct(private readonly AccountingSummaryService $summaryService) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function download(array $filters): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Summary');
        $totals = $this->summaryService->totals();
        $summary->fromArray([
            ['البند', 'القيمة'],
            ['إجمالي المستلم', $totals['total_received']],
            ['إجمالي المصروفات', $totals['total_expenses']],
            ['المتبقي من الأموال المستلمة', $totals['available_project_funds']],
            ['المستحق للمستخدم', $totals['personal_due']],
            ['مصروفات الأب', $totals['father_expenses']],
            ['مصروفات المستخدم', $totals['user_expenses']],
            ['مصروفات اليوم', $totals['today_expenses']],
            ['مصروفات الشهر', $totals['month_expenses']],
        ]);

        $transactions = $spreadsheet->createSheet();
        $transactions->setTitle('Transactions');
        $transactions->fromArray([[
            'رقم العملية',
            'التاريخ',
            'الوقت',
            'النوع',
            'الوصف',
            'المبلغ',
            'من قام بالصرف',
            'مصدر المال',
            'العقد',
            'الملاحظات',
            'طريقة الإدخال',
        ]]);

        Transaction::query()
            ->with('contract')
            ->filtered($filters)
            ->latest('occurred_at')
            ->get()
            ->each(function (Transaction $transaction, int $index) use ($transactions): void {
                $transactions->fromArray([[
                    $transaction->id,
                    $transaction->occurred_at?->format('Y-m-d'),
                    $transaction->occurred_at?->format('H:i'),
                    $this->kindLabel($transaction->kind),
                    $transaction->description,
                    $transaction->amount,
                    $this->paidByLabel($transaction->paid_by),
                    $this->fundingLabel($transaction->funding_source),
                    $transaction->contract?->name,
                    $transaction->notes,
                    $transaction->created_via === Transaction::VIA_AI ? 'ذكاء اصطناعي' : 'يدوي',
                ]], null, 'A'.($index + 2));
            });

        $contracts = $spreadsheet->createSheet();
        $contracts->setTitle('Contracts');
        $contracts->fromArray([[
            'اسم العقد',
            'اسم المعلم',
            'قيمة العقد',
            'المدفوع',
            'المتبقي',
            'التجاوز',
            'تاريخ الاتفاق',
        ]]);

        Contract::query()
            ->latest()
            ->get()
            ->each(function (Contract $contract, int $index) use ($contracts): void {
                $totals = $this->summaryService->contractTotals($contract);
                $contracts->fromArray([[
                    $contract->name,
                    $contract->contractor_name,
                    $contract->total_amount,
                    $totals['paid'],
                    $totals['remaining'],
                    $totals['overrun'],
                    $contract->agreed_at?->format('Y-m-d'),
                ]], null, 'A'.($index + 2));
            });

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            foreach (range('A', 'K') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            $sheet->setRightToLeft(true);
        }

        $fileName = 'albaraa-accounts-'.now(config('app.timezone'))->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function kindLabel(string $kind): string
    {
        return [
            Transaction::KIND_RECEIPT => 'استلام',
            Transaction::KIND_EXPENSE => 'مصروف',
            Transaction::KIND_REIMBURSEMENT => 'تعويض',
        ][$kind] ?? $kind;
    }

    private function paidByLabel(?string $paidBy): ?string
    {
        return [
            Transaction::PAID_BY_USER => 'أنا',
            Transaction::PAID_BY_FATHER => 'أبي',
        ][$paidBy] ?? null;
    }

    private function fundingLabel(?string $source): ?string
    {
        return [
            Transaction::FUNDING_PROJECT => 'أموال المشروع',
            Transaction::FUNDING_PERSONAL => 'مالي الشخصي',
        ][$source] ?? null;
    }
}
