<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Throwable;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnError;

class ProductSyncImport implements ToModel, WithHeadingRow, SkipsEmptyRows, SkipsOnError
{
    public function model(array $row)
    {
        try {
            $sku = trim($row['product_id'] ?? null);
            if (!$sku) return null;

            $excelStatus = (int)($row['product_status'] ?? 0);
            $name = trim($row['en_name'] ?? 'no-name');
            $price = $row['product_price'] ?? 0;
            $discountedPrice = $row['product_discount'] ?? 0;

            /* ======================
             | حساب الخصم والأوفر
             ====================== */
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

            /* ======================
             | CATEGORY SYNC
             ====================== */
            $categoryName = trim($row['product_category_name'] ?? 'Uncategorized');
            $category = ProductCategory::where('name', $categoryName)->first();

            if (!$category && $excelStatus === 1) {
                $category = ProductCategory::create([
                    'name'   => $categoryName,
                    'slug'   => Str::slug($categoryName),
                    'status' => 1,
                ]);
            }

            if ($category) {
                $category->update([
                    'status' => $excelStatus === 1 ? 1 : 0
                ]);
            }

            /* ======================
             | PRODUCT SYNC
             ====================== */
            $product = Product::where('sku', $sku)->first();

            // المنتج موجود
            if ($product) {
                $product->update([
                    'status' => $excelStatus === 1 ? 5 : 0,
                    'name'   => $name,
                    'description' => trim(($row['en_desc'] ?? '') . "\n" . ($row['img'] ?? '')),
                    'buying_price'  => $price,
                    'selling_price' => $price,
                    'product_category_id' => $category?->id,
                    'discount' => $discountPercentage,
                    'is_offer' => $hasDiscount ? 5 : 10,
                    'offer_start_date' => $offerStartDate,
                    'offer_end_date' => $offerEndDate,
                ]);

                return null;
            }

            // المنتج غير موجود → أضف فقط إذا status = 1
            if ($excelStatus !== 1) return null;

            return Product::create([
                'name'        => $name,
                'slug'        => $this->generateUniqueSlug($name),
                'sku'         => $sku,
                'description' => trim(($row['en_desc'] ?? '')),
                'product_category_id' => $category?->id,
                'barcode_id' => \App\Models\Barcode::first()?->id,
                'buying_price'  => $price,
                'selling_price' => $price,
                'discount' => $discountPercentage,
                'is_offer' => $hasDiscount ? 5 : 10,
                'offer_start_date' => $offerStartDate,
                'offer_end_date' => $offerEndDate,
                'status' => 5,
                'can_purchasable' => 5,
                'show_stock_out' => 5,
                'refundable' => 5,
                'maximum_purchase_quantity' => 1,
                'low_stock_quantity_warning' => 1,
            ]);

        } catch (Throwable $e) {
            Log::error('Sync failed', ['row' => $row, 'error' => $e->getMessage()]);
            return null;
        }
    }

    private function generateUniqueSlug($name)
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function onError(Throwable $e)
    {
        Log::warning('Row skipped: ' . $e->getMessage());
    }
}