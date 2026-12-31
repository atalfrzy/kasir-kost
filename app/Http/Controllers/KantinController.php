<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KantinController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->where('is_active', true)->orderBy('category_id')->orderBy('id')->get();
        return view('buyer.index', ['products' => $products, 'categories' => Category::whereHas('products', fn ($query) => $query->where('is_active', true))->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request, WhatsAppService $whatsapp): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:80'], 'room_number' => ['nullable', 'string', 'max:30'],
            'paid_amount' => ['required', 'integer', 'min:0'], 'payment_method' => ['required', 'in:cash'],
            'idempotency_key' => ['required', 'string', 'max:100'], 'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'], 'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        if ($existing = Transaction::with('items')->where('idempotency_key', $validated['idempotency_key'])->first()) {
            return response()->json(['message' => 'Transaksi sudah tercatat.', 'transaction' => $this->publicTransaction($existing)]);
        }
        $transaction = DB::transaction(function () use ($validated) {
            $requested = collect($validated['items'])->groupBy('id')->map(fn ($rows) => $rows->sum('quantity'));
            $products = Product::whereIn('id', $requested->keys())->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== $requested->count()) throw ValidationException::withMessages(['items' => 'Ada produk yang sudah tidak tersedia.']);
            $subtotal = $totalCost = 0; $lines = [];
            foreach ($requested as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product->is_active || $product->stock < $quantity) throw ValidationException::withMessages(['items' => "Stok {$product->name} tidak mencukupi."]);
                $lineSubtotal = $product->selling_price * $quantity; $lineCost = $product->cost_price * $quantity;
                $subtotal += $lineSubtotal; $totalCost += $lineCost; $lines[] = compact('product', 'quantity', 'lineSubtotal', 'lineCost');
            }
            $paid = (int) $validated['paid_amount'];
            if ($paid < $subtotal) throw ValidationException::withMessages(['paid_amount' => 'Nominal pembayaran masih kurang dari total belanja.']);
            $transaction = Transaction::create([
                'invoice_no' => 'NAV-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3))), 'idempotency_key' => $validated['idempotency_key'],
                'customer_name' => $validated['customer_name'], 'room_number' => $validated['room_number'] ?? null, 'subtotal' => $subtotal, 'total' => $subtotal,
                'total_cost' => $totalCost, 'profit' => $subtotal - $totalCost, 'paid_amount' => $paid, 'change_amount' => $paid - $subtotal, 'payment_method' => 'cash',
            ]);
            foreach ($lines as $line) {
                $product = $line['product']; $newStock = $product->stock - $line['quantity']; $product->update(['stock' => $newStock]);
                $transaction->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'cost_price' => $product->cost_price, 'selling_price' => $product->selling_price, 'quantity' => $line['quantity'], 'subtotal' => $line['lineSubtotal'], 'profit' => $line['lineSubtotal'] - $line['lineCost'], 'stock_remaining' => $newStock]);
            }
            return $transaction->load('items');
        });
        $whatsapp->queueAndSend($transaction);
        return response()->json(['message' => 'Transaksi berhasil disimpan.', 'transaction' => $this->publicTransaction($transaction)], 201);
    }

    public function receipt(string $invoiceNo)
    {
        $transaction = Transaction::with('items')->where('invoice_no', $invoiceNo)->firstOrFail();
        return view('receipt', compact('transaction'));
    }

    private function publicTransaction(Transaction $transaction): array
    {
        $transaction->loadMissing('items');
        return [
            'invoice_no' => $transaction->invoice_no,
            'customer_name' => $transaction->customer_name,
            'room_number' => $transaction->room_number,
            'subtotal' => $transaction->subtotal,
            'total' => $transaction->total,
            'paid_amount' => $transaction->paid_amount,
            'change_amount' => $transaction->change_amount,
            'items' => $transaction->items->map(fn ($item) => [
                'product_name' => $item->product_name,
                'selling_price' => $item->selling_price,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
        ];
    }
}
