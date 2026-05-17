<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Services\ProductService;

class UploadProductImages extends Command
{
    protected $signature = 'products:upload-images {--url=https://script.ib-design.online/storage/images/} {--chunk=100}';
    protected $description = 'Upload product images from URL based on SKU';

    public ProductService $productService;

    public function __construct(ProductService $productService)
    {
        parent::__construct();
        $this->productService = $productService;
    }

    public function handle()
    {
        $baseUrl = $this->normalizeBaseUrl((string) $this->option('url'));
        $chunkSize = max((int) $this->option('chunk'), 1);
        $this->info("Starting upload from URL: $baseUrl");
        $this->info("Using chunk size: $chunkSize");

        $products = Product::whereNotNull('sku')->where('sku', '!=', '')->select(['id', 'sku'])->get();
        $productsBySku = $products->keyBy(function ($product) {
            return mb_strtolower(trim((string) $product->sku));
        });
        $this->info("Loaded " . $productsBySku->count() . " products with SKU from database");

        $entries = $this->discoverSkuEntries($baseUrl);
        $totalEntries = count($entries);
        $this->info("Discovered " . $totalEntries . " SKU entries from URL source");

        if ($totalEntries === 0) {
            $this->warn("No SKU/image entries discovered from link.");
            return Command::SUCCESS;
        }

        $successCount = 0;
        $failedCount = 0;
        $notFoundImageCount = 0;
        $skuNotFoundCount = 0;
        $invalidImageCount = 0;

        $extensions = ['webp', 'png', 'jpg', 'jpeg', 'avif', 'gif', 'bmp', 'tiff', 'tif', 'heic', 'heif', 'svg', 'ico'];

        collect($entries)
            ->chunk($chunkSize)
            ->each(function ($entryChunk) use (
                $baseUrl,
                $extensions,
                $productsBySku,
                &$successCount,
                &$failedCount,
                &$notFoundImageCount,
                &$skuNotFoundCount,
                &$invalidImageCount
            ) {
                foreach ($entryChunk as $entry) {
                    $sku = trim((string) ($entry['sku'] ?? ''));
                    $imageUrl = $entry['image_url'] ?? null;
                    $tempPath = null;

                    if ($sku === '') {
                        continue;
                    }

                    $this->info("Processing SKU from link: $sku");

                    $product = $productsBySku->get(mb_strtolower($sku));
                    if (!$product) {
                        $this->warn("SKU not found in DB: $sku");
                        $skuNotFoundCount++;
                        continue;
                    }

                    try {
                        if ($imageUrl) {
                            [$tempPath] = $this->downloadDirectImageToTemp($imageUrl, $sku);
                        } else {
                            [$tempPath] = $this->downloadToTempFile($baseUrl, $sku, $extensions);
                        }

                        if (!$tempPath) {
                            $this->warn("Image not found for SKU: $sku");

                            \Log::warning('Image skipped - not found on URL', [
                                'sku' => $sku,
                            ]);

                            $notFoundImageCount++;
                            continue;
                        }

                        // التحقق من صحة الصورة من الملف مباشرة لتقليل استهلاك الذاكرة
                        $imageInfo = @getimagesize($tempPath);
                        if (!$imageInfo) {
                            $this->error("Invalid image data for SKU: $sku");

                            \Log::error('Image skipped - invalid image data', [
                                'sku' => $sku,
                            ]);

                            $invalidImageCount++;
                            continue;
                        }

                        // حذف الصور القديمة
                        $product->clearMediaCollection('product');

                        // رفع الصورة الجديدة
                        $product
                            ->addMedia($tempPath)
                            ->preservingOriginal()
                            ->toMediaCollection('product');

                        \Log::info('Product image uploaded from URL', [
                            'sku'  => $sku,
                            'source' => $imageUrl ?: 'sku-extension-fallback',
                        ]);

                        $this->info("✓ Uploaded image for SKU: $sku");
                        $successCount++;
                    } catch (\Throwable $e) {
                        $this->error("Failed to upload SKU $sku: " . $e->getMessage());

                        \Log::error('Failed to upload image', [
                            'sku' => $sku,
                            'error' => $e->getMessage(),
                        ]);

                        $failedCount++;
                    } finally {
                        if ($tempPath && file_exists($tempPath)) {
                            @unlink($tempPath);
                        }

                        gc_collect_cycles();
                    }
                }
            });

        $this->newLine();
        $this->info("=== Summary ===");
        $this->info("Total discovered entries: " . $totalEntries);
        $this->info("Successfully uploaded: $successCount");
        $this->info("Images not found: $notFoundImageCount");
        $this->info("SKU not found in DB: $skuNotFoundCount");
        $this->info("Invalid images: $invalidImageCount");
        $this->info("Failed: $failedCount");
        $this->info("✅ Done uploading images");

        return Command::SUCCESS;
    }

    private function discoverSkuEntries(string $baseUrl): array
    {
        $html = $this->fetchUrlContents($baseUrl);
        if ($html === false || trim($html) === '') {
            return [];
        }

        $entries = [];

        // يدعم response من نوع JSON array مثل: ["http:\/\/...\/1303969.webp", ...]
        $decodedJson = json_decode($html, true);
        if (is_array($decodedJson)) {
            $this->collectEntriesFromJson($decodedJson, $entries, $baseUrl);
            if (!empty($entries)) {
                return array_values($entries);
            }
        }

        $imagePattern = '/(?:href|src)\s*=\s*["\']([^"\']+\.(?:webp|png|jpe?g|avif|gif|bmp|tiff?|heic|heif|svg|ico))(?:\?[^"\']*)?["\']/i';
        preg_match_all($imagePattern, $html, $matches);

        if (!empty($matches[1])) {
            foreach ($matches[1] as $candidate) {
                $imageUrl = $this->normalizeImageUrl($baseUrl, $candidate);
                $sku = $this->extractSkuFromImageUrl($imageUrl);
                if ($sku !== '') {
                    $entries[$sku] = ['sku' => $sku, 'image_url' => $imageUrl];
                }
            }
        }

        if (empty($entries)) {
            $linePattern = '/([^\s"\']+\.(?:webp|png|jpe?g|avif|gif|bmp|tiff?|heic|heif|svg|ico))/i';
            preg_match_all($linePattern, $html, $lineMatches);
            if (!empty($lineMatches[1])) {
                foreach ($lineMatches[1] as $candidate) {
                    $imageUrl = $this->normalizeImageUrl($baseUrl, $candidate);
                    $sku = $this->extractSkuFromImageUrl($imageUrl);
                    if ($sku !== '') {
                        $entries[$sku] = ['sku' => $sku, 'image_url' => $imageUrl];
                    }
                }
            }
        }

        // fallback: list contains raw SKUs only.
        $skuLinePattern = '/^\s*([A-Za-z0-9_\-]+)\s*$/m';
        preg_match_all($skuLinePattern, $html, $skuMatches);
        if (!empty($skuMatches[1])) {
            foreach ($skuMatches[1] as $candidateSku) {
                $sku = trim($candidateSku);
                if ($sku !== '' && !isset($entries[$sku])) {
                    $entries[$sku] = ['sku' => $sku, 'image_url' => null];
                }
            }
        }

        return array_values($entries);
    }

    private function collectEntriesFromJson(array $data, array &$entries, string $baseUrl): void
    {
        foreach ($data as $item) {
            if (is_string($item)) {
                $imageUrl = $this->normalizeImageUrl($baseUrl, $item);
                $sku = $this->extractSkuFromImageUrl($imageUrl);
                if ($sku !== '') {
                    $entries[$sku] = ['sku' => $sku, 'image_url' => $imageUrl];
                }
                continue;
            }

            if (is_array($item)) {
                $this->collectEntriesFromJson($item, $entries, $baseUrl);
            }
        }
    }

    private function downloadDirectImageToTemp(string $imageUrl, string $sku): array
    {
        $path = (string) parse_url($imageUrl, PHP_URL_PATH);
        $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $ext = $ext !== '' ? $ext : 'jpg';
        $tempPath = sys_get_temp_dir() . '/product_img_' . uniqid($sku . '_', true) . '.' . $ext;

        $fileHandle = @fopen($tempPath, 'w');
        if (!$fileHandle) {
            return [null, null];
        }

        $ch = curl_init($imageUrl);
        curl_setopt($ch, CURLOPT_FILE, $fileHandle);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $result = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

        curl_close($ch);
        fclose($fileHandle);

        $isImage = str_contains(strtolower($contentType), 'image');
        $isSuccessful = $result && $httpCode === 200 && $isImage && file_exists($tempPath) && filesize($tempPath) > 0;

        if ($isSuccessful) {
            return [$tempPath, $ext];
        }

        @unlink($tempPath);
        return [null, null];
    }

    private function downloadToTempFile(string $baseUrl, string $sku, array $extensions): array
    {
        foreach ($extensions as $ext) {
            $imageUrl = $baseUrl . '/' . $sku . '.' . $ext;
            $tempPath = sys_get_temp_dir() . '/product_img_' . uniqid($sku . '_', true) . '.' . $ext;

            $fileHandle = @fopen($tempPath, 'w');
            if (!$fileHandle) {
                continue;
            }

            $ch = curl_init($imageUrl);
            curl_setopt($ch, CURLOPT_FILE, $fileHandle);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            $result = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

            curl_close($ch);
            fclose($fileHandle);

            $isImage = str_contains(strtolower($contentType), 'image');
            $isSuccessful = $result && $httpCode === 200 && $isImage && file_exists($tempPath) && filesize($tempPath) > 0;

            if ($isSuccessful) {
                $this->info("Found image at: $imageUrl");
                return [$tempPath, $ext];
            }

            @unlink($tempPath);
        }

        return [null, null];
    }

    private function fetchUrlContents(string $url): string|false
    {
        $content = @file_get_contents($url, false, stream_context_create([
            'http' => [
                'timeout' => 15,
                'ignore_errors' => true,
                'header' => "User-Agent: lezzoo-product-image-uploader\r\n"
            ]
        ]));

        if ($content !== false && trim((string) $content) !== '') {
            return $content;
        }

        // fallback بين http و https إذا أحدهما فشل.
        if (str_starts_with($url, 'https://')) {
            $fallbackUrl = 'http://' . substr($url, 8);
            $fallback = @file_get_contents($fallbackUrl, false, stream_context_create([
                'http' => [
                    'timeout' => 15,
                    'ignore_errors' => true,
                    'header' => "User-Agent: lezzoo-product-image-uploader\r\n"
                ]
            ]));

            if ($fallback !== false && trim((string) $fallback) !== '') {
                return $fallback;
            }
        }

        if (str_starts_with($url, 'http://')) {
            $fallbackUrl = 'https://' . substr($url, 7);
            $fallback = @file_get_contents($fallbackUrl, false, stream_context_create([
                'http' => [
                    'timeout' => 15,
                    'ignore_errors' => true,
                    'header' => "User-Agent: lezzoo-product-image-uploader\r\n"
                ]
            ]));

            if ($fallback !== false && trim((string) $fallback) !== '') {
                return $fallback;
            }
        }

        return false;
    }

    private function normalizeBaseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return 'http://script.ib-design.online/storage/images';
        }

        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'http://' . ltrim($url, '/');
        }

        return rtrim($url, '/');
    }

    private function normalizeImageUrl(string $baseUrl, string $candidate): string
    {
        $candidate = html_entity_decode(trim($candidate), ENT_QUOTES | ENT_HTML5);
        $candidate = str_replace('\\/', '/', $candidate);

        if ($candidate === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $candidate)) {
            return $candidate;
        }

        if (str_starts_with($candidate, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
            return $scheme . ':' . $candidate;
        }

        if (str_starts_with($candidate, '/')) {
            $parts = parse_url($baseUrl);
            $scheme = $parts['scheme'] ?? 'https';
            $host = $parts['host'] ?? '';
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';
            return $scheme . '://' . $host . $port . $candidate;
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($candidate, '/');
    }

    private function extractSkuFromImageUrl(string $imageUrl): string
    {
        $path = (string) parse_url($imageUrl, PHP_URL_PATH);
        $fileName = urldecode(basename($path));

        if ($fileName === '' || !str_contains($fileName, '.')) {
            return '';
        }

        return trim((string) pathinfo($fileName, PATHINFO_FILENAME));
    }
}
