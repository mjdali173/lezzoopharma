<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Barcode;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CsvStreamProductImport
{
    private $categoryCache = [];
    private $categoryStatusCache = [];
    private $rowCount = 0;
    private $chunkSize = 500;

    public function importFromFile(string $filePath)
    {
        if (!file_exists($filePath)) {
            Log::error("CSV file not found at {$filePath}");
            return;
        }

        if (($handle = fopen($filePath, 'r')) === false) {
            Log::error("Cannot open CSV file at {$filePath}");
            return;
        }

        $header = [];
        $buffer = [];

        while (($row = fgetcsv($handle, 0, ",")) !== false) {
            if (!$header) {
                $header = array_map(fn ($h) => trim($h), $row);
                continue;
            }

            $rowAssoc = array_combine($header, $row);
            $buffer[] = $rowAssoc;
            $this->rowCount++;

            if (count($buffer) >= $this->chunkSize) {
                $this->processRows($buffer);
                $buffer = [];
                Log::info("Processed {$this->rowCount} rows so far.");
            }
        }

        if (!empty($buffer)) {
            $this->processRows($buffer);
            Log::info("Processed {$this->rowCount} rows so far.");
        }

        fclose($handle);
    }

    private function processRows(array $rows)
    {
        foreach ($rows as $row) {
            $this->processSingleRow($row);
        }
    }

    private function processSingleRow(array $row)
    {
        try {
            $sku = trim($row['product_id'] ?? '');
            if (!$sku) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | CATEGORY
            |--------------------------------------------------------------------------
            */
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
                    $category->status = 10; // default Inactive
                    $category->save();
                }

                $this->categoryCache[$catKey] = $category->id;
                $this->categoryStatusCache[$catKey] = $category->status;
            } else {
                $category = ProductCategory::find($this->categoryCache[$catKey]);
            }

            // حالة الكاتيغوري مطابقة للملف
            $incomingStatus   = (int)($row['product_category_status'] ?? 0);
            $incomingDbStatus = $incomingStatus === 1 ? 5 : 10;

            if ($this->categoryStatusCache[$catKey] !== $incomingDbStatus) {
                $category->status = $incomingDbStatus;
                $category->save();

                $this->categoryStatusCache[$catKey] = $incomingDbStatus;
            }

            /*
            |--------------------------------------------------------------------------
            | BARCODE
            |--------------------------------------------------------------------------
            */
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
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | DISCOUNT & OFFER
            |--------------------------------------------------------------------------
            */
            $price = $row['product_price'] ?? 0;
            $discountedPrice = $row['product_discount'] ?? 0;
            
            $hasDiscount = $discountedPrice > 0 && $discountedPrice < $price;
            $discountPercentage = 0;
            $offerStartDate = null;
            $offerEndDate = null;
            
            if ($hasDiscount) {
                // حساب نسبة الخصم: ((السعر الأصلي - السعر بعد الخصم) / السعر الأصلي) × 100
                $discountPercentage = (($price - $discountedPrice) / $price) * 100;
                $offerStartDate = now();
                $offerEndDate = now()->addMonth(); // شهر من تاريخ الرفع
            }

            /*
            |--------------------------------------------------------------------------
            | PRODUCT STATUS
            |--------------------------------------------------------------------------
            */
            $productStatus = (int)($row['product_status'] ?? 0);
            $status = $productStatus === 1 ? 5 : 10;

            /*
            |--------------------------------------------------------------------------
            | UPSERT PRODUCT
            |--------------------------------------------------------------------------
            */
            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => trim($row['en_name'] ?? 'no-name'),
                    'slug' => $this->uniqueProductSlug($row['en_name'] ?? $sku),
                    'description' => trim($row['en_desc'] ?? ''),
                    'product_category_id' => $this->categoryCache[$catKey],
                    'barcode_id' => $barcodeId,
                    'buying_price' => $price,
                    'selling_price' => $price,
                    'discount' => $discountPercentage,
                    'is_offer' => $hasDiscount ? 5 : 10,
                    'offer_start_date' => $offerStartDate,
                    'offer_end_date' => $offerEndDate,
                    'status' => $status,
                    'unit_id' => 1,
                    'can_purchasable' => 5,
                    'show_stock_out' => 10,
                    'refundable' => 5,
                    'maximum_purchase_quantity' => 20,
                    'low_stock_quantity_warning' => 1,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning("SKU {$sku} failed: {$e->getMessage()}");
        }
    }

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
