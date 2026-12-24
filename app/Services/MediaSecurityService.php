<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaSecurityService
{
    /**
     * Sanitize, strip EXIF metadata, re-encode, and store profile photo in private storage.
     * Optionally crops and rotates image if $cropData is provided.
     * Returns relative path on success, or null on failure (FAIL-CLOSED).
     */
    public function sanitizeAndStorePhoto(UploadedFile $file, int $userId, ?array $cropData = null): ?string
    {
        $allowedMimes = [
            'image/jpeg', 'image/jpg', 'image/pjpeg',
            'image/png', 'image/x-png',
            'image/webp', 'image/gif',
            'image/heic', 'image/heif', 'image/bmp'
        ];

        // 1. Validate real image content (fail closed: never trust client extension when MIME/image header is invalid)
        $imageInfo = @getimagesize($file->getRealPath());
        $detectedMime = strtolower((string) ($file->getMimeType() ?? ''));
        $mime = strtolower((string) ($imageInfo['mime'] ?? $detectedMime));

        if (!in_array($mime, $allowedMimes, true)) {
            return null;
        }

        $isHeic = in_array($mime, ['image/heic', 'image/heif'], true);
        if (!$isHeic && ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1]))) {
            return null;
        }

        $ext = match ($mime) {
            'image/png', 'image/x-png'   => 'png',
            'image/webp'                 => 'webp',
            'image/gif'                  => 'gif',
            'image/heic'                 => 'heic',
            'image/heif'                 => 'heif',
            'image/bmp'                  => 'bmp',
            default                      => 'jpg',
        };

        $filename = Str::random(40) . '.' . $ext;
        $relativeDir = 'profile-photos/' . $userId;
        $relativePath = $relativeDir . '/' . $filename;
        $privateFullPath = storage_path('app/private/' . $relativePath);
        $publicFullPath  = storage_path('app/public/' . $relativePath);

        if (!file_exists(dirname($privateFullPath))) {
            @mkdir(dirname($privateFullPath), 0755, true);
        }
        if (!file_exists(dirname($publicFullPath))) {
            @mkdir(dirname($publicFullPath), 0755, true);
        }

        // 2. Decode raw image via GD & auto-resize if high-res
        $saved = false;
        $rawContents = @file_get_contents($file->getRealPath());

        if ($rawContents && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($rawContents);
            if ($img) {
                // 2.1 Apply User Crop Data if provided (Zoom, Rotation, Pan, Box Size)
                $cropBoxSize = floatval($cropData['cropBoxSize'] ?? $cropData['cropSize'] ?? 0);
                if (!empty($cropData) && $cropBoxSize > 0) {
                    $zoom = max(1.0, floatval($cropData['zoom'] ?? 1.0));
                    $rotation = intval($cropData['rotation'] ?? 0);
                    $panX = floatval($cropData['pan']['x'] ?? 0);
                    $panY = floatval($cropData['pan']['y'] ?? 0);
                    $cropSize = $cropBoxSize;
                    $viewportSize = floatval($cropData['viewportSize'] ?? $cropSize);

                    // Rotation (imagerotate: angle in degrees, counter-clockwise)
                    if ($rotation % 360 !== 0 && function_exists('imagerotate')) {
                        $rotated = @imagerotate($img, -$rotation, 0);
                        if ($rotated) {
                            imagedestroy($img);
                            $img = $rotated;
                        }
                    }

                    $currentW = imagesx($img);
                    $currentH = imagesy($img);

                    // Compute crop boundaries relative to original image dimensions
                    $coverScale = max($viewportSize / $currentW, $viewportSize / $currentH);
                    $totalScale = $coverScale * $zoom;

                    $displayedW = $currentW * $totalScale;
                    $displayedH = $currentH * $totalScale;

                    $frameLeftInDisplayed = ($displayedW - $cropSize) / 2 - $panX;
                    $frameTopInDisplayed  = ($displayedH - $cropSize) / 2 - $panY;

                    $srcX = max(0, (int) round($frameLeftInDisplayed / $totalScale));
                    $srcY = max(0, (int) round($frameTopInDisplayed / $totalScale));
                    $srcW = min($currentW - $srcX, (int) round($cropSize / $totalScale));
                    $srcH = min($currentH - $srcY, (int) round($cropSize / $totalScale));

                    $squareSize = min($srcW, $srcH);
                    if ($squareSize > 20 && function_exists('imagecrop')) {
                        $cropped = @imagecrop($img, [
                            'x'      => $srcX,
                            'y'      => $srcY,
                            'width'  => $squareSize,
                            'height' => $squareSize,
                        ]);
                        if ($cropped) {
                            imagedestroy($img);
                            $img = $cropped;
                        }
                    }
                }

                // Downscale large camera photos to optimal high-resolution profile dimensions
                $origWidth  = imagesx($img);
                $origHeight = imagesy($img);
                $maxDim = 1200;
                if ($origWidth > $maxDim || $origHeight > $maxDim) {
                    $ratio = min($maxDim / $origWidth, $maxDim / $origHeight);
                    $newWidth  = max(1, (int) round($origWidth * $ratio));
                    $newHeight = max(1, (int) round($origHeight * $ratio));
                    if (function_exists('imagescale')) {
                        $resized = @imagescale($img, $newWidth, $newHeight);
                        if ($resized) {
                            imagedestroy($img);
                            $img = $resized;
                        }
                    }
                }

                try {
                    switch ($ext) {
                        case 'jpg':
                            $saved = imagejpeg($img, $privateFullPath, 90);
                            break;
                        case 'png':
                            imagealphablending($img, true);
                            imagesavealpha($img, true);
                            $saved = imagepng($img, $privateFullPath, 6);
                            break;
                        case 'webp':
                            if (function_exists('imagewebp')) {
                                $saved = imagewebp($img, $privateFullPath, 85);
                            } else {
                                $saved = imagejpeg($img, $privateFullPath, 90);
                            }
                            break;
                        default:
                            $saved = imagejpeg($img, $privateFullPath, 90);
                            break;
                    }
                } catch (\Throwable $e) {
                    $saved = false;
                } finally {
                    if (is_resource($img) || $img instanceof \GdImage) {
                        imagedestroy($img);
                    }
                }
            }
        }

        // 3. Only allow raw passthrough for genuine HEIC/HEIF (which GD cannot decode); fail closed for corrupted/spoofed images
        if ((!$saved || !file_exists($privateFullPath) || filesize($privateFullPath) === 0) && $isHeic) {
            $file->storeAs($relativeDir, $filename, 'local');
            $saved = file_exists($privateFullPath) && filesize($privateFullPath) > 0;
        }

        if ($saved && file_exists($privateFullPath) && filesize($privateFullPath) > 0) {
            // Also mirror to public storage so both local server and direct storage access work
            @copy($privateFullPath, $publicFullPath);
            return $relativePath;
        }

        return null;
    }

    /**
     * Store photo from Base64 Data URL (Used by mobile camera plugins)
     */
    public function sanitizeAndStoreFromBase64(string $base64Data, int $userId): ?string
    {
        // Check if string contains data URI prefix
        if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $type)) {
            $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
            $ext = strtolower($type[1]);
        } else {
            $ext = 'jpg';
        }

        $decoded = base64_decode($base64Data, true);
        if (!$decoded) {
            return null;
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'bh_mobile_img_');
        file_put_contents($tempPath, $decoded);

        $uploadedFile = new UploadedFile($tempPath, 'camera_' . time() . '.' . $ext, 'image/' . $ext, null, true);
        $result = $this->sanitizeAndStorePhoto($uploadedFile, $userId);

        @unlink($tempPath);

        return $result;
    }

    /**
     * Sanitize and store chat attachment in private storage.
     */
    public function sanitizeAndStoreChatAttachment(UploadedFile $file, int $userId): ?string
    {
        $allowedMimes = [
            'image/jpeg',
            'image/jpg',
            'image/pjpeg',
            'image/png',
            'image/x-png',
            'image/gif',
            'image/webp',
            'image/heic',
            'image/heif',
            'image/bmp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        $mime = strtolower($file->getMimeType() ?: '');
        $clientExt = strtolower($file->getClientOriginalExtension() ?: '');

        // Fallback to real image MIME if client/PHP reported generic octet-stream
        if (!in_array($mime, $allowedMimes, true)) {
            $imageInfo = @getimagesize($file->getRealPath());
            if (!empty($imageInfo['mime'])) {
                $mime = strtolower($imageInfo['mime']);
            }
        }

        if (!in_array($mime, $allowedMimes, true)) {
            $extMimeMap = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
                'heic' => 'image/heic',
                'heif' => 'image/heif',
                'bmp'  => 'image/bmp',
                'pdf'  => 'application/pdf',
                'doc'  => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            if (isset($extMimeMap[$clientExt])) {
                $mime = $extMimeMap[$clientExt];
            } else {
                return null;
            }
        }

        $ext = match ($mime) {
            'image/jpeg', 'image/jpg', 'image/pjpeg' => 'jpg',
            'image/png', 'image/x-png'               => 'png',
            'image/gif'                              => 'gif',
            'image/webp'                             => 'webp',
            'image/heic'                             => 'heic',
            'image/heif'                             => 'heif',
            'image/bmp'                              => 'bmp',
            'application/pdf'                        => 'pdf',
            'application/msword'                     => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            default => null,
        };

        if (!$ext) {
            return null;
        }

        $filename = Str::random(40) . '.' . $ext;
        $relativeDir = 'chat-attachments/' . $userId;
        $relativePath = $relativeDir . '/' . $filename;
        $privateFullPath = storage_path('app/private/' . $relativePath);

        if (!file_exists(dirname($privateFullPath))) {
            mkdir(dirname($privateFullPath), 0755, true);
        }

        // If image, verify and re-encode via GD to strip EXIF metadata where supported
        if (str_starts_with($mime, 'image/')) {
            $rawPath = $file->getRealPath();
            $rawContents = $rawPath ? @file_get_contents($rawPath) : false;
            $img = ($rawContents && function_exists('imagecreatefromstring'))
                ? @imagecreatefromstring($rawContents)
                : false;

            if ($img) {
                try {
                    // Preserve visual orientation from EXIF before stripping metadata
                    if (in_array($ext, ['jpg', 'jpeg'], true) && $rawPath && function_exists('exif_read_data') && function_exists('imagerotate')) {
                        $exif = @exif_read_data($rawPath);
                        $orientation = (int) ($exif['Orientation'] ?? 0);
                        $angle = match ($orientation) {
                            3 => 180,
                            6 => -90,
                            8 => 90,
                            default => 0,
                        };
                        if ($angle !== 0) {
                            $rotated = @imagerotate($img, $angle, 0);
                            if ($rotated) {
                                imagedestroy($img);
                                $img = $rotated;
                            }
                        }
                    }

                    if ($ext === 'png') {
                        imagealphablending($img, true);
                        imagesavealpha($img, true);
                        imagepng($img, $privateFullPath, 8);
                    } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                        imagewebp($img, $privateFullPath, 85);
                    } elseif ($ext === 'gif' && function_exists('imagegif')) {
                        imagegif($img, $privateFullPath);
                    } else {
                        imagejpeg($img, $privateFullPath, 90);
                    }
                    imagedestroy($img);
                    if (file_exists($privateFullPath) && filesize($privateFullPath) > 0) {
                        return $relativePath;
                    }
                } catch (\Throwable $e) {
                    if (is_resource($img) || $img instanceof \GdImage) {
                        imagedestroy($img);
                    }
                }
            }

            // Fallback for formats GD cannot decode (e.g. HEIC/HEIF/WEBP) if extension is verified image
            if (in_array($ext, ['heic', 'heif', 'webp'], true)) {
                $stored = $file->storeAs($relativeDir, $filename, 'local');
                return $stored ?: null;
            }
            return null;
        }

        // Non-image document: copy to private storage
        $stored = $file->storeAs($relativeDir, $filename, 'local');
        return $stored ?: null;
    }
}
