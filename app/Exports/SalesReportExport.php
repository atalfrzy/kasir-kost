<?php

namespace App\Exports;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesReportExport implements Export, WithMultipleSheets
{
    public function __construct(private ?string $from = null, private ?string $to = null) {}

    public function sheets(): array
    {
        $transactions = Transaction::with('items')->when($this->from, fn ($q) => $q->whereDate('created_at', '>=', $this->from))->when($this->to, fn ($q) => $q->whereDate('created_at', '<=', $this->to))->latest()->get();
        $items = $transactions->flatMap->items;
        return [
            new ReportSheet('Ringkasan', [['LAPORAN KANTIN NAV'], ['Periode', ($this->from ?: 'Awal').' s/d '.($this->to ?: 'Sekarang')], [], ['Metrik', 'Nilai'], ['Omzet', $transactions->sum('total')], ['Modal', $transactions->sum('total_cost')], ['Laba', $transactions->sum('profit')], ['Jumlah transaksi', $transactions->count()]]),
            new ReportSheet('Transaksi', array_merge([['Invoice', 'Tanggal', 'Nama', 'Kamar', 'Total', 'Modal', 'Laba', 'Bayar', 'Kembalian']], $transactions->map(fn ($t) => [$t->invoice_no, $t->created_at->format('Y-m-d H:i'), $t->customer_name, $t->room_number ?: '-', $t->total, $t->total_cost, $t->profit, $t->paid_amount, $t->change_amount])->all())),
            new ReportSheet('Detail produk', array_merge([['Invoice', 'Produk', 'Harga jual', 'Qty', 'Subtotal', 'Laba', 'Sisa stok']], $transactions->flatMap(fn ($t) => $t->items->map(fn ($i) => [$t->invoice_no, $i->product_name, $i->selling_price, $i->quantity, $i->subtotal, $i->profit, $i->stock_remaining]))->all())),
            new ReportSheet('Produk terlaris', array_merge([['Produk', 'Qty terjual', 'Omzet']], $items->groupBy('product_name')->map(fn (Collection $group, $name) => [$name, $group->sum('quantity'), $group->sum('subtotal')])->sortByDesc(fn ($row) => $row[1])->values()->all())),
        ];
    }
}

class ReportSheet implements FromArray, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private string $title, private array $rows) {}
    public function array(): array { return $this->rows; }
    public function title(): string { return $this->title; }
    public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'color' => ['rgb' => '35594B']]], 4 => ['font' => ['bold' => true]], 'A1:Z1' => ['alignment' => ['horizontal' => 'left']]]; }
}
