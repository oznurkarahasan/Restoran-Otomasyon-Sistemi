<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class DailyReportExport implements FromView
{
    private array $report;

    public function __construct(array $report)
    {
        $this->report = $report;
    }

    public function view(): View
    {
        return view('cashier.reports.excel', [
            'report' => $this->report,
        ]);
    }
}
