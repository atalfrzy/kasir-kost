<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ProductImageStore
{
    /**
     * Store a product image on Vercel Blob when configured, otherwise locally.
     */
    public function store(UploadedFile $file): string
    {
        $token = (string) config('services.vercel_blob.token', '');

        if ($token === '') {
            return $file->store('products', 'public');
        }

        $storeId = $this->storeIdFromToken($token);
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $pathname = 'products/'.Str::uuid()->toString().'.'.$extension;
        $contents = file_get_contents($file->getRealPath());

        $response = Http::withToken($token)
            ->withHeaders([
                'x-api-blob-request-id' => $storeId.':'.now()->getTimestampMs().':'.bin2hex(random_bytes(6)),
                'x-vercel-blob-store-id' => $storeId,
                'x-api-blob-request-attempt' => '0',
                'x-api-version' => '13',
                'x-vercel-blob-access' => 'public',
                'x-content-type' => $mime,
                'x-add-random-suffix' => '1',
                'x-content-length' => (string) strlen($contents),
            ])
            ->withBody($contents, 'application/octet-stream')
            ->timeout(15)
            ->put(rtrim((string) config('services.vercel_blob.api_url'), '/').'/?pathname='.rawurlencode($pathname));

        $url = $response->json('url');

        if (! $response->successful() || ! is_string($url) || $url === '') {
            throw new RuntimeException('Gagal mengunggah gambar produk ke Vercel Blob.');
        }

        return $url;
    }

    private function storeIdFromToken(string $token): string
    {
        $storeId = explode('_', $token)[3] ?? '';

        if ($storeId === '') {
            throw new RuntimeException('BLOB_READ_WRITE_TOKEN tidak valid.');
        }

        return str_starts_with($storeId, 'store_') ? substr($storeId, 6) : $storeId;
    }
}
