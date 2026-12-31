<?php

namespace App\Http\Controllers;

use App\Exports\SalesReportExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index() { return view('admin.reports.index'); }
    public function export(Request $request) { $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]); return Excel::download(new SalesReportExport($data['from'] ?? null, $data['to'] ?? null), 'laporan-kantin-nav-'.now()->format('Ymd-His').'.xlsx'); }
}
