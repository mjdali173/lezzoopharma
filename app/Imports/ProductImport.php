<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Barcode;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Throwable;

class ProductImport implements ToModel, WithHeadingRow, WithChunkReading, SkipsOnError
{
    private $categoryCache = [];
    private $rowCount = 0;

    public function model(array $row)
    {
        $this->rowCount++;

        // كتابة progress في log
        if ($this->rowCount % 100 === 0) { // كل 100 row
            Log::info("Processed {$this->rowCount} rows so far.");
            echo "Processed {$this->rowCount} rows\n"; // لو تشغل من CLI
        }

        try {
            $sku = trim($row['product_id'] ?? '');
            if (!$sku) {
                return null;
            }

            // ------------------------
            // CATEGORY
            // ------------------------
            $catName = trim($row['product_category_name'] ?? 'Uncategorized');
            $catKey  = mb_strtolower($catName);

            if (!isset($this->categoryCache[$catKey])) {
                $category = ProductCategory::whereRaw(
                    'LOWER(TRIM(name)) = ?',
                    [$catKey]
                )->first();

                if (!$category) {
                    $category = new ProductCategory();
                    $category->name = $catName;
                    $category->slug = $this->uniqueCategorySlug($catName);
                }

                $catStatus = (int)($row['product_category_status'] ?? 0);
                $category->status = $catStatus === 1 ? 5 : 10;
                $category->save();

                $this->categoryCache[$catKey] = $category->id;
            }

            // ------------------------
            // BARCODE
            // ------------------------
            $barcodeValue = trim($row['barcode'] ?? '');
            $barcodeId = null;

            if ($barcodeValue !== '') {
                $barcode = Barcode::find($barcodeValue);
                $barcodeId = $barcode ? $barcode->id : null;
            }

            if (!$barcodeId) {
                $barcodeId = Barcode::value('id');
            }

            if (!$barcodeId) {
                Log::warning("SKU {$sku} skipped — no valid barcode");
                return null;
            }

            // ------------------------
            // PRODUCT STATUS
            // ------------------------
            $productStatus = (int)($row['product_status'] ?? 0);
            $status = $productStatus === 1 ? 5 : 10;

            // ------------------------
            // UPSERT PRODUCT
            // ------------------------
            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => trim($row['en_name'] ?? 'no-name'),
                    'slug' => $this->uniqueProductSlug($row['en_name'] ?? $sku),
                    'description' => trim(($row['en_desc'] ?? '') . "\n" . ($row['img'] ?? '')),
                    'product_category_id' => $this->categoryCache[$catKey],
                    'barcode_id' => $barcodeId,
                    'buying_price' => $row['product_price'] ?? 0,
                    'selling_price' => $row['product_price'] ?? 0,
                    'status' => $status,
                    'can_purchasable' => 5,
                    'show_stock_out' => 5,
                    'refundable' => 5,
                    'maximum_purchase_quantity' => 1,
                    'low_stock_quantity_warning' => 1,
                ]
            );

        } catch (Throwable $e) {
            Log::warning("CSV SKU {$row['product_id']} failed: " . $e->getMessage());
        }

        return null;
    }

    public function chunkSize(): int
    {
        return 500; // يمكن تجرب زيادة أو تقليل حسب الاستضافة
    }

    public function onError(Throwable $e)
    {
        Log::error('CSV Row error: ' . $e->getMessage());
    }

    /** ------------------------
     * HELPERS
     * ------------------------ */
    private function uniqueProductSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function uniqueCategorySlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (ProductCategory::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
