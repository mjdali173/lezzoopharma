<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Support\Facades\File;

class UploadProductImages extends Command
{
    protected $signature = 'products:upload-images {folder}';
    protected $description = 'Upload product images from public_html folder by SKU';

    public ProductService $productService;

    public function __construct(ProductService $productService)
    {
        parent::__construct();
        $this->productService = $productService;
    }

    public function handle()
    {
      $folder = $this->argument('folder');
$basePath = base_path($folder);

if (!File::exists($basePath)) {
    $this->error("Folder not found: {$basePath}");
    return;
}

        $files = File::files($basePath);

  foreach ($files as $file) {
    $sku = pathinfo($file->getFilename(), PATHINFO_FILENAME);

    $product = Product::where('sku', $sku)->first();

    if (!$product) {
        $this->warn("Product not found for SKU: {$sku}");

        \Log::warning('Image skipped - product not found', [
            'sku' => $sku,
        ]);

        continue;
    }

    $product->clearMediaCollection('product');

    $product
        ->addMedia($file->getPathname())
        ->preservingOriginal()
        ->toMediaCollection('product');

    // 👇👇 هون التتبع
    \Log::info('Product image uploaded', [
        'sku'  => $sku,
        'file' => $file->getFilename(),
    ]);

    $this->info("Uploaded image for SKU: {$sku}");
}

        $this->info("✅ Done uploading images");
    }
}
