<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'digits:4'],
        ]);

        $query = Transaction::with('items')->latest();
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->input('date'));
        }
        if ($request->filled('month')) {
            $query->whereMonth('created_at', $request->integer('month'));
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->integer('year'));
        }

        return view('admin.transactions.index', ['transactions' => $query->paginate(15)->withQueryString()]);
    }
    public function show(Transaction $transaction) { return view('admin.transactions.show', ['transaction' => $transaction->load('items')]); }
}
