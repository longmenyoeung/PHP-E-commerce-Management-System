<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\IncomeReportService;

class IncomeController extends Controller
{
    private $incomeService;

    public function __construct()
    {
        $this->incomeService = new IncomeReportService();
    }

    public function index(Request $request): Response
    {
        $filters = $this->incomeService->resolveFilters($request->all());
        $report = $this->incomeService->generate($filters);

        return $this->view('admin/income/index', [
            'title' => __('income.title'),
            'report' => $report,
        ], 'layouts/admin');
    }

    public function export(Request $request): Response
    {
        $filters = $this->incomeService->resolveFilters($request->all());
        $report = $this->incomeService->generate($filters);
        $csv = $this->incomeService->toCsv($report);
        $filename = 'income-report-' . $filters['from'] . '-to-' . $filters['to'] . '.csv';

        return (new Response())->download($csv, $filename);
    }
}
