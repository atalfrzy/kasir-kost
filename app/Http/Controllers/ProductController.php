<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index() { return view('admin.products.index', ['products' => Product::with('category')->latest()->paginate(12), 'categories' => Category::orderBy('name')->get()]); }
    public function store(Request $request, ProductImageStore $images) {
        $data = $this->validated($request); $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        if ($request->hasFile('image')) $data['image'] = $images->store($request->file('image'));
        Product::create($data); return back()->with('success', 'Produk berhasil ditambahkan.');
    }
    public function update(Request $request, Product $product, ProductImageStore $images) {
        $data = $this->validated($request); if ($request->hasFile('image')) $data['image'] = $images->store($request->file('image'));
        $data['slug'] = $product->slug; $product->update($data); return back()->with('success', 'Produk berhasil diperbarui.');
    }
    public function destroy(Product $product) { $product->update(['is_active' => false]); return back()->with('success', 'Produk dinonaktifkan.'); }
    private function validated(Request $request): array { $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'category_id' => ['required', 'exists:categories,id'], 'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], 'cost_price' => ['required', 'integer', 'min:0'], 'selling_price' => ['required', 'integer', 'min:0', 'gte:cost_price'], 'stock' => ['required', 'integer', 'min:0'], 'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:9999'], 'is_active' => ['nullable', 'boolean']]); $data['is_active'] = $request->boolean('is_active'); return $data; }
}
