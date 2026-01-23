<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Barcode;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CsvStreamProductImport
{
    private $categoryCache = [];
    private $categoryStatusCache = [];
    private $usedSlugs = []; // Track slugs used in this import session
    private $rowCount = 0;
    private $chunkSize = 500;
    private $defaultBarcodeId = null;
    private $categoryProductsStatus = []; // لتخزين حالة كل منتج لكل كاتيغوري

    public function importFromFile(string $filePath)
    {
        // زيادة وقت التنفيذ للملفات الكبيرة
        set_time_limit(3600); // ساعة واحدة
        ini_set('memory_limit', '512M');
        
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

        // بعد الانتهاء من جميع الصفوف، تحديث حالة الكاتيغوري
        $this->finalizeCategoryStatus();
    }

    private function processRows(array $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $this->processSingleRow($row);
            }
        });
    }

    private function processSingleRow(array $row)
    {
        try {
            $sku = trim($row['product_id'] ?? '');
            if (!$sku) {
                return;
            }

            /*
            |----------------------------------------------------------------------
            | CATEGORY
            |----------------------------------------------------------------------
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
            }

            /*
            |----------------------------------------------------------------------
            | BRAND
            |----------------------------------------------------------------------
            |
            | لا نقوم بإنشاء أو تحديث البراند أثناء الاستيراد
            */
            $existingProduct = Product::where('sku', $sku)->first();
            $productBrandId = $existingProduct ? $existingProduct->product_brand_id : null;

            /*
            |----------------------------------------------------------------------
            | BARCODE
            |----------------------------------------------------------------------
            */
            $barcodeValue = trim($row['barcode'] ?? '');
            $barcodeId = null;

            if ($barcodeValue !== '') {
                $barcode = Barcode::find($barcodeValue);
                $barcodeId = $barcode ? $barcode->id : null;
            }

            if (!$barcodeId) {
                if ($this->defaultBarcodeId === null) {
                    $this->defaultBarcodeId = Barcode::value('id');
                }
                $barcodeId = $this->defaultBarcodeId;
            }

            if (!$barcodeId) {
                Log::warning("SKU {$sku} skipped — no valid barcode");
                return;
            }

            /*
            |----------------------------------------------------------------------
            | PRODUCT STATUS
            |----------------------------------------------------------------------
            */
            $productStatus = (int)($row['product_status'] ?? 0);
            $status = $productStatus === 1 ? 5 : 10;

            // سجل حالة المنتج لكل كاتيغوري
            $this->categoryProductsStatus[$catKey][] = $status;

            /*
            |----------------------------------------------------------------------
            | DISCOUNT & FLASH SALE (OFFER)
            |----------------------------------------------------------------------
            */
            $originalPrice = (float)($row['product_price'] ?? 0);
            $discountPrice = (float)($row['product_discount'] ?? 0);
            
            $discountPercentage = 0;
            $addToFlashSale = 10; // NO
            $offerStartDate = null;
            $offerEndDate = null;
            
            if ($discountPrice > 0 && $discountPrice < $originalPrice && $originalPrice > 0) {
                $difference = $originalPrice - $discountPrice;
                $discountPercentage = round(($difference / $originalPrice) * 100, 4);
                
                $addToFlashSale = 5; // YES
                $offerStartDate = now();
                $offerEndDate = now()->addMonth();
            }

            /*
            |----------------------------------------------------------------------
            | UPSERT PRODUCT
            |----------------------------------------------------------------------
            */
            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => trim($row['en_name'] ?? 'no-name'),
                    'slug' => $this->uniqueProductSlug($row['en_name'] ?? $sku),
                    'description' => trim(($row['en_desc'] ?? '') ),
                    'product_category_id' => $this->categoryCache[$catKey],
                    'product_brand_id' => $productBrandId,
                    'barcode_id' => $barcodeId,
                    'buying_price' => $originalPrice,
                    'selling_price' => $originalPrice,
                    'discount' => $discountPercentage,
                    'add_to_flash_sale' => $addToFlashSale,
                    'offer_start_date' => $offerStartDate,
                    'offer_end_date' => $offerEndDate,
                    'status' => $status,
                    'unit_id' => 1,
                    'can_purchasable' => 5,
                    'show_stock_out' => 10,
                    'refundable' => 5,
                    'maximum_purchase_quantity' => 1,
                    'low_stock_quantity_warning' => 1,
                    'shipping_and_return' => 'We deliver orders promptly to ensure product quality and safety. Returns are accepted only if items are unopened, unused, and in their original sealed packaging, and must be requested within the approved return period.',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning("SKU {$sku} failed: {$e->getMessage()}");
        }
    }

    private function finalizeCategoryStatus()
    {
        foreach ($this->categoryProductsStatus as $catKey => $statuses) {
            // إذا أي منتج ON => الكاتيغوري ON، وإلا OFF
            $finalStatus = in_array(5, $statuses) ? 5 : 10;

            ProductCategory::where('id', $this->categoryCache[$catKey])
                ->update(['status' => $finalStatus]);

            $this->categoryStatusCache[$catKey] = $finalStatus;
        }
    }

    private function uniqueProductSlug(string $name): string
    {
        $base = Str::slug($name);
        
        if (strlen($base) > 180) {
            $base = substr($base, 0, 180);
        }
        
        $slug = $base;
        $i = 1;
        
        while (Product::where('slug', $slug)->exists() || in_array($slug, $this->usedSlugs)) {
            $slug = $base . '-' . $i++;
            if (strlen($slug) > 250) {
                $base = substr($base, 0, 180 - strlen((string)$i));
                $slug = $base . '-' . $i;
            }
        }
        
        $this->usedSlugs[] = $slug;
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