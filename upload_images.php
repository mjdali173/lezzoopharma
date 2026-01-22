<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use App\Http\Requests\ChangeImageRequest;

class UploadProductImages extends Command
{
    protected $signature = 'products:upload-images {folder}';
    protected $description = 'Upload all product images from a folder based on SKU';

    public function handle()
    {
        $folder = $this->argument('folder'); // المسار الكامل للمجلد S
        $this->info("Starting upload from folder: $folder");

        $files = glob($folder . '/*.png');

        foreach ($files as $filePath) {
            $fileName = pathinfo($filePath, PATHINFO_FILENAME); // اسم الملف بدون الامتداد = SKU
            $this->info("Processing SKU: $fileName");

            $product = Product::where('sku', $fileName)->first();

            if (!$product) {
                $this->warn("Product not found for SKU: $fileName, skipping...");
                continue;
            }

            try {
                // تحويل الملف العادي لـ UploadedFile ليقبل بالـ Request
                $uploadedFile = new UploadedFile(
                    $filePath,
                    basename($filePath),
                    'image/png',
                    null,
                    true
                );

                // إنشاء Request وهمي لتشغيل نفس الكود عندك
                $request = ChangeImageRequest::create('/', 'POST', [], [], ['image' => $uploadedFile]);

                app()->call([$product->service ?? \App\Services\ProductService::class, 'uploadImage'], [
                    'request' => $request,
                    'product' => $product
                ]);

                $this->info("Uploaded image for SKU: $fileName");
            } catch (\Exception $e) {
                $this->error("Failed to upload SKU $fileName: " . $e->getMessage());
            }
        }

        $this->info("All images processed!");
    }
}
