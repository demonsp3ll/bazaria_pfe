<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function show(Request $req)
    {
        $vendor = $req->user()->vendor;
        if (!$vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json($this->serializeVendor($vendor));
    }

    public function update(Request $req)
    {
        $vendor = $req->user()->vendor;
        if (!$vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $req->validate([
            'shop_name'        => 'sometimes|string|max:255',
            'shop_description' => 'sometimes|nullable|string',
            'business_email'   => 'sometimes|email|max:255',
            'business_phone'   => 'sometimes|string|max:50',
            'business_address' => 'sometimes|nullable|string',
            'theme'            => 'sometimes|array',
            'theme.primary'    => 'nullable|string|max:16',
            'theme.text'       => 'nullable|string|max:16',
            'theme.bg'         => 'nullable|string|max:16',
            'social_links'     => 'sometimes|array',
            'social_links.instagram' => 'nullable|url|max:255',
            'social_links.facebook'  => 'nullable|url|max:255',
            'social_links.tiktok'    => 'nullable|url|max:255',
            'social_links.website'   => 'nullable|url|max:255',
            'is_vacation'      => 'sometimes|boolean',
            'vacation_message' => 'sometimes|nullable|string',
        ]);

        $vendor->update($data);

        return response()->json([
            'message' => 'Shop updated',
            'shop'    => $this->serializeVendor($vendor->fresh()),
        ]);
    }

    public function uploadLogo(Request $req)
    {
        $vendor = $req->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        if ($resp = $this->ensureUploadOk($req, 'logo')) return $resp;

        
        $req->validate([
            'logo' => 'required|file|mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif|max:8192'
        ], [
            'logo.required'  => "Missing 'logo' file field.",
            'logo.mimetypes' => "Unsupported image type. Use JPEG, PNG or WebP.",
            'logo.max'       => "File too large. Max 8 MB.",
        ]);

        $file = $req->file('logo');

        
        if (in_array($file->getMimeType(), ['image/heic','image/heif']) && class_exists(\Imagick::class)) {
            $converted = $this->imagickConvertToJpeg($file);
            if ($converted instanceof UploadedFile) {
                $file = $converted;
            } else {
                return response()->json(['message' => 'HEIC not supported on this server. Please upload PNG/JPEG/WebP.'], 422);
            }
        } elseif (in_array($file->getMimeType(), ['image/heic','image/heif'])) {
            return response()->json(['message' => 'HEIC not supported. Please upload PNG/JPEG/WebP.'], 422);
        }

        if ($vendor->shop_logo) Storage::disk('public')->delete($vendor->shop_logo);
        $path = $this->storeOptimized($file, 'shop-logos', 512, 512, 300);

        $vendor->update(['shop_logo' => $path]);

        return response()->json([
            'message'  => 'Logo updated',
            'logo_url' => Storage::disk('public')->url($path),
        ]);
    }

    public function uploadBanner(Request $req)
    {
        $vendor = $req->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        if ($resp = $this->ensureUploadOk($req, 'banner')) return $resp;

        $req->validate([
            'banner' => 'required|file|mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif|max:12288'
        ], [
            'banner.required'  => "Missing 'banner' file field.",
            'banner.mimetypes' => "Unsupported image type. Use JPEG, PNG or WebP.",
            'banner.max'       => "File too large. Max 12 MB.",
        ]);

        $file = $req->file('banner');

        if (in_array($file->getMimeType(), ['image/heic','image/heif']) && class_exists(\Imagick::class)) {
            $converted = $this->imagickConvertToJpeg($file);
            if ($converted instanceof UploadedFile) {
                $file = $converted;
            } else {
                return response()->json(['message' => 'HEIC not supported on this server. Please upload PNG/JPEG/WebP.'], 422);
            }
        } elseif (in_array($file->getMimeType(), ['image/heic','image/heif'])) {
            return response()->json(['message' => 'HEIC not supported. Please upload PNG/JPEG/WebP.'], 422);
        }

        if ($vendor->shop_banner) Storage::disk('public')->delete($vendor->shop_banner);
        $path = $this->storeOptimized($file, 'shop-banners', 1600, 800, 700);

        $vendor->update(['shop_banner' => $path]);

        return response()->json([
            'message'    => 'Banner updated',
            'banner_url' => Storage::disk('public')->url($path),
        ]);
    }

    public function policies(Request $req)
    {
        $vendor = $req->user()->vendor;
        $data = $req->validate([
            'shipping_policy' => 'sometimes|nullable|string',
            'return_policy'   => 'sometimes|nullable|string',
        ]);

        $vendor->update($data);

        return response()->json([
            'message' => 'Policies updated',
            'shop'    => $this->serializeVendor($vendor->fresh()),
        ]);
    }

    public function seo(Request $req)
    {
        $vendor = $req->user()->vendor;
        $data = $req->validate([
            'seo_title'       => 'sometimes|nullable|string|max:70',
            'seo_description' => 'sometimes|nullable|string|max:160',
        ]);
        $vendor->update($data);

        return response()->json([
            'message' => 'SEO updated',
            'shop'    => $this->serializeVendor($vendor->fresh()),
        ]);
    }

    private function serializeVendor($vendor): array
    {
        $base = $vendor->only([
            'id',
            'shop_name',
            'shop_slug',
            'shop_description',
            'business_email',
            'business_phone',
            'business_address',
            'shop_logo',
            'shop_banner',
            'theme',
            'social_links',
            'shipping_policy',
            'return_policy',
            'seo_title',
            'seo_description',
            'followers_count',
            'is_vacation',
            'vacation_message',
            'status',
            'approved_at',
        ]);

        return $base + [
            'logo_url'    => $vendor->logo_url,
            'banner_url'  => $vendor->banner_url,
            'is_approved' => strtolower((string) $vendor->status) === 'approved',
        ];
    }

    /**
     * Clear error when the upload didn't even reach Laravel due to php.ini.
     */
    private function ensureUploadOk(Request $req, string $field)
    {
        if (!$req->hasFile($field)) {
            $postMax = ini_get('post_max_size');
            $uploadMax = ini_get('upload_max_filesize');
            return response()->json([
                'message' => "No '{$field}' file received. If the file is large, increase server limits (upload_max_filesize={$uploadMax}, post_max_size={$postMax})."
            ], 422);
        }
        $file = $req->file($field);
        if (!$file->isValid()) {
            $code = $file->getError();
            $map = [
                UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the server limit (upload_max_filesize).',
                UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the HTML form MAX_FILE_SIZE.',
                UPLOAD_ERR_PARTIAL    => 'The file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
            ];
            return response()->json([
                'message' => $map[$code] ?? 'File upload error.',
            ], 422);
        }
        return null;
    }

    /**
     * Try to convert HEIC to JPEG with Imagick if available.
     */
    private function imagickConvertToJpeg(UploadedFile $file)
    {
        try {
            $img = new \Imagick();
            $img->readImage($file->getRealPath());
            $img->setImageFormat('jpeg');
            $img->setImageCompression(\Imagick::COMPRESSION_JPEG);
            $img->setImageCompressionQuality(82);
            $tmp = tempnam(sys_get_temp_dir(), 'heic');
            $img->writeImage($tmp);
            $img->clear();
            $img->destroy();

            return new UploadedFile(
                $tmp,
                pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.jpg',
                'image/jpeg',
                null,
                true
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resize + compress using GD. WebP if available, else JPEG. EXIF orientation fix.
     */
    private function storeOptimized(UploadedFile $file, string $dir, int $maxW, int $maxH, int $targetKB): string
    {
        $tmpPath = $file->getRealPath();
        [$w, $h, $type] = @getimagesize($tmpPath) ?: [null, null, null];
        if (!$w || !$h) {
            return Storage::disk('public')->putFile($dir, $file, 'public');
        }

        $src = $this->gdCreate($tmpPath, $type);
        if (!$src) {
            return Storage::disk('public')->putFile($dir, $file, 'public');
        }

        
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $src = $this->applyExifOrientation($src, $tmpPath);
        }

        $scale = min(1, min($maxW / $w, $maxH / $h));
        $nw = (int)max(1, round($w * $scale));
        $nh = (int)max(1, round($h * $scale));
        $dst = $this->resampleToBox($src, $nw, $nh, $type);
        imagedestroy($src);

        $canWebp = function_exists('imagewebp');
        $qualities = $canWebp ? [82, 75, 68, 60] : [82, 75, 68];
        $ext = $canWebp ? 'webp' : 'jpg';

        $encodedTmp = null;
        foreach ($qualities as $q) {
            $tmp = tempnam(sys_get_temp_dir(), 'img');
            $ok = $this->gdSave($dst, $tmp, $q, $canWebp, $type);
            if ($ok) {
                $kb = @filesize($tmp) / 1024;
                if ($kb <= $targetKB || $q === end($qualities)) {
                    $encodedTmp = $tmp;
                    break;
                }
            }
            @unlink($tmp);
        }
        imagedestroy($dst);

        if (!$encodedTmp) {
            return Storage::disk('public')->putFile($dir, $file, 'public');
        }

        $filename = Str::random(40) . '.' . $ext;
        $path = $dir . '/' . $filename;
        Storage::disk('public')->put($path, file_get_contents($encodedTmp));
        @unlink($encodedTmp);
        return $path;
    }

    private function gdCreate(string $path, int $type)
    {
        switch ($type) {
            case IMAGETYPE_JPEG: return @imagecreatefromjpeg($path);
            case IMAGETYPE_PNG:  return @imagecreatefrompng($path);
            case IMAGETYPE_WEBP: return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null;
            default: return null;
        }
    }

    private function applyExifOrientation($img, string $path)
    {
        try {
            $exif = @exif_read_data($path);
            $orientation = $exif['Orientation'] ?? 1;
            switch ($orientation) {
                case 3: $img = imagerotate($img, 180, 0); break;
                case 6: $img = imagerotate($img, -90, 0); break;
                case 8: $img = imagerotate($img, 90, 0); break;
            }
        } catch (\Throwable $e) {}
        return $img;
    }

    private function resampleToBox($src, int $nw, int $nh, int $type)
    {
        $dst = imagecreatetruecolor($nw, $nh);
        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
        } else {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
        }
        $sw = imagesx($src);
        $sh = imagesy($src);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
        return $dst;
    }

    private function gdSave($img, string $filename, int $quality, bool $asWebp, int $type): bool
    {
        if ($asWebp && function_exists('imagewebp')) {
            return @imagewebp($img, $filename, $quality);
        }
        return @imagejpeg($img, $filename, $quality);
    }
}
