<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use App\Http\Requests\ChangeImageRequest;

class UploadProductImages extends Command
{
    protected $signature = 'products:upload-images {--url=https://script.ib-design.online/storage/images/}';
    protected $description = 'Upload product images from URL based on SKU';

    private array $extensions = [
        'webp',
        'png',
        'jpg',
        'jpeg',
        'avif',
        'gif',
        'bmp',
        'tiff',
        'tif',
        'heic',
        'heif',
        'svg',
        'ico',
    ];

    public function handle()
    {
        $baseUrl = $this->normalizeBaseUrl((string) $this->option('url'));
        $this->info("Starting upload from URL: $baseUrl");

        $products = Product::whereNotNull('sku')->where('sku', '!=', '')->get();
        $productsBySku = $products->keyBy(function ($product) {
            return mb_strtolower(trim((string) $product->sku));
        });
        $this->info("Loaded " . $productsBySku->count() . " products from database");

        $discoveredEntries = $this->discoverSkuEntries($baseUrl);
        $this->info("Discovered " . count($discoveredEntries) . " SKU entries from source");

        if (count($discoveredEntries) === 0) {
            $this->warn("No SKU/image entries found at source URL.");
            return Command::SUCCESS;
        }

        $successCount = 0;
        $failedCount = 0;
        $notFoundCount = 0;
        $skuNotFoundCount = 0;

        foreach ($discoveredEntries as $entry) {
            $sku = $entry['sku'] ?? '';
            $imageUrl = $entry['image_url'] ?? null;

            if ($sku === '') {
                $this->warn("Skipped entry without SKU.");
                continue;
            }

            $this->info("Processing image SKU: $sku");

            $product = $productsBySku->get(mb_strtolower($sku));

            if (!$product) {
                $this->warn("No product found for SKU: $sku");
                $skuNotFoundCount++;
                continue;
            }

            try {
                if (!$imageUrl) {
                    [$imageContent, $imageUrl] = $this->downloadImageBySku($baseUrl, $sku);
                } else {
                    $imageContent = $this->fetchUrlContents($imageUrl);
                }

                if ($imageContent === false || strlen($imageContent) === 0) {
                    $this->warn("Image not reachable for SKU: $sku");
                    $notFoundCount++;
                    continue;
                }

                $detectedMime = $this->detectMimeType($imageContent);
                $detectedExtension = $this->extensionFromMime($detectedMime);
                $fileName = $sku . '.' . $detectedExtension;

                // حفظ الصورة مؤقتاً مع الامتداد الحقيقي.
                $tempPath = sys_get_temp_dir() . '/' . uniqid('product_img_', true) . '_' . $fileName;
                file_put_contents($tempPath, $imageContent);

                // تحويل الملف إلى UploadedFile ليمر بنفس مسار رفع الصور في النظام.
                $uploadedFile = new UploadedFile(
                    $tempPath,
                    $fileName,
                    $detectedMime,
                    null,
                    true
                );

                // إنشاء Request وهمي لتشغيل نفس كود uploadImage المستخدم في الـ admin.
                $request = ChangeImageRequest::create('/', 'POST', [], [], ['image' => $uploadedFile]);

                app()->call([$product->service ?? \App\Services\ProductService::class, 'uploadImage'], [
                    'request' => $request,
                    'product' => $product
                ]);

                // حذف الملف المؤقت
                @unlink($tempPath);

                $this->info("✓ Uploaded image for SKU: $sku from: $imageUrl");
                $successCount++;
            } catch (\Exception $e) {
                $this->error("Failed to upload SKU $sku: " . $e->getMessage());
                $failedCount++;
            }
        }

        $this->newLine();
        $this->info("=== Summary ===");
        $this->info("Total discovered entries: " . count($discoveredEntries));
        $this->info("Successfully uploaded: $successCount");
        $this->info("Images not reachable: $notFoundCount");
        $this->info("SKU not found in DB: $skuNotFoundCount");
        $this->info("Failed: $failedCount");

        return Command::SUCCESS;
    }

    private function discoverSkuEntries(string $baseUrl): array
    {
        $html = $this->fetchUrlContents($baseUrl);

        if ($html === false || trim($html) === '') {
            return [];
        }

        $pattern = '/(?:href|src)\s*=\s*["\']([^"\']+\.(?:webp|png|jpe?g|avif|gif|bmp|tiff?|heic|heif|svg|ico))(?:\?[^"\']*)?["\']/i';
        preg_match_all($pattern, $html, $matches);

        $entries = [];

        if (!empty($matches[1])) {
            foreach ($matches[1] as $candidate) {
                $url = $this->normalizeImageUrl($baseUrl, $candidate);
                $sku = $this->extractSkuFromImageUrl($url);
                if ($sku !== '') {
                    $entries[$sku] = ['sku' => $sku, 'image_url' => $url];
                }
            }
        }

        if (empty($entries)) {
            // بعض السيرفرات ترجع listing نصي: كل سطر يحتوي اسم ملف.
            $linePattern = '/([^\s"\']+\.(?:webp|png|jpe?g|avif|gif|bmp|tiff?|heic|heif|svg|ico))/i';
            preg_match_all($linePattern, $html, $lineMatches);
            if (!empty($lineMatches[1])) {
                foreach ($lineMatches[1] as $candidate) {
                    $url = $this->normalizeImageUrl($baseUrl, $candidate);
                    $sku = $this->extractSkuFromImageUrl($url);
                    if ($sku !== '') {
                        $entries[$sku] = ['sku' => $sku, 'image_url' => $url];
                    }
                }
            }
        }

        // fallback: إذا الرابط يعطي لستة SKU بدون امتداد صورة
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

    private function fetchUrlContents(string $url): string|false
    {
        return @file_get_contents($url, false, stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "User-Agent: lezzoo-product-image-uploader\r\n"
            ]
        ]));
    }

    private function downloadImageBySku(string $baseUrl, string $sku): array
    {
        $candidates = [];
        foreach ($this->extensions as $extension) {
            $candidates[] = $baseUrl . '/' . $sku . '.' . $extension;
            $candidates[] = $baseUrl . '/' . $sku . '.' . strtoupper($extension);
        }

        foreach ($candidates as $url) {
            $content = $this->fetchUrlContents($url);
            if ($content !== false && strlen($content) > 0) {
                return [$content, $url];
            }
        }

        return [false, null];
    }

    private function normalizeBaseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return 'https://script.ib-design.online/storage/images';
        }

        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        return rtrim($url, '/');
    }

    private function normalizeImageUrl(string $baseUrl, string $candidate): string
    {
        $candidate = html_entity_decode(trim($candidate), ENT_QUOTES | ENT_HTML5);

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

    private function detectMimeType(string $content): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($content);

        return is_string($mime) && str_starts_with($mime, 'image/') ? $mime : 'image/jpeg';
    }

    private function extensionFromMime(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/bmp' => 'bmp',
            'image/svg+xml' => 'svg',
            'image/avif' => 'avif',
            'image/tiff' => 'tiff',
            'image/heic' => 'heic',
            'image/heif' => 'heif',
            'image/x-icon' => 'ico',
            default => 'jpg',
        };
    }
}
