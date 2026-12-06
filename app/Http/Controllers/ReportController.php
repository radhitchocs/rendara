<?php

namespace App\Http\Controllers;

use App\Filament\Reports\Report;
use App\Filament\Reports\ReportExcelWriter;
use App\Filament\Reports\ReportFilters;
use App\Filament\Reports\Reports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Data menu Laporan (panel admin). JSON dipakai pratinjau PDF & Excel di browser; Excel ditulis
 * dari hasil {@see Report::build()} yang sama sehingga isinya identik dengan pratinjau.
 */
class ReportController extends Controller
{
    public function data(Request $request, string $report): JsonResponse
    {
        return response()->json($this->resolve($report)->build(ReportFilters::fromRequest($request, $request->user())));
    }

    public function excel(Request $request, string $report, ReportExcelWriter $writer): StreamedResponse
    {
        $result = $this->resolve($report)->build(ReportFilters::fromRequest($request, $request->user()));

        return response()->streamDownload(
            fn () => $writer->write($result, 'php://output'),
            $result['filename'].'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store'],
        );
    }

    private function resolve(string $key): Report
    {
        return Reports::find($key) ?? abort(404);
    }
}
