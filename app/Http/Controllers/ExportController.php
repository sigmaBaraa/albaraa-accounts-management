<?php

namespace App\Http\Controllers;

use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request, ExcelExportService $exportService): StreamedResponse
    {
        return $exportService->download($request->only([
            'search',
            'kind',
            'paid_by',
            'funding_source',
            'contract_id',
            'date_from',
            'date_to',
            'amount_min',
            'amount_max',
        ]));
    }
}
