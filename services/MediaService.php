<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\UploadedFile;
use Bioz\Core\ValidationException;
use Bioz\Models\Media;

/**
 * Image uploads: validated by content, re-encoded (which drops metadata and
 * any embedded payload), resized, and stored under storage/uploads.
 */
final class MediaService extends Service
{
    const TYPES = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG => 'imagecreatefrompng',
        IMAGETYPE_GIF => 'imagecreatefromgif',
        IMAGETYPE_WEBP => 'imagecreatefromwebp',
    ];

    /**
     * @return string relative path "workspaceId/random.ext"
     * @throws ValidationException
     */
    public function store(UploadedFile $file, int $workspaceId, int $userId, string $field = 'image', bool $square = false): string
    {
        $config = $this->app->config()->get('uploads');
        if (in_array($file->error(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file->size() > $config['max_bytes']) {
            $this->fail($field, 'Ukuran gambar maksimal ' . round($config['max_bytes'] / 1048576, 1) . ' MB.');
        }
        if (!$file->isValid()) {
            $this->fail($field, 'Unggahan gagal. Coba pilih ulang gambarnya.');
        }
        $info = @getimagesize($file->path());
        if ($info === false || !isset(self::TYPES[$info[2]]) || !function_exists(self::TYPES[$info[2]])) {
            $this->fail($field, 'Hanya gambar JPG, PNG, GIF, atau WebP yang didukung.');
        }
        list($width, $height, $type) = $info;
        if ($width < 1 || $height < 1 || $width * $height > $config['max_pixels']) {
            $this->fail($field, 'Dimensi gambar terlalu besar (maksimal ' . round($config['max_pixels'] / 1000000) . ' megapiksel).');
        }
        $this->reserveMemory($width * $height * 5 + 32 * 1048576, $field);

        $loader = self::TYPES[$type];
        $source = @$loader($file->path());
        if (!$source) {
            $this->fail($field, 'Berkas gambar rusak atau tidak bisa dibaca.');
        }
        if ($type === IMAGETYPE_JPEG) {
            $source = $this->applyOrientation($source, $file->path());
        }
        $canvas = $this->resize($source, $square ? $config['avatar_dimension'] : $config['max_dimension'], $square);
        imagedestroy($source);

        if (function_exists('imagewebp') && !empty(gd_info()['WebP Support'])) {
            $extension = 'webp';
        } elseif ($type !== IMAGETYPE_JPEG && $this->hasTransparency($canvas)) {
            $extension = 'png';
        } else {
            $extension = 'jpg';
        }

        $directory = rtrim($config['path'], '/') . '/' . $workspaceId;
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Upload directory is not writable: ' . $directory);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $directory . '/' . $name;

        if ($extension === 'webp') {
            imagepalettetotruecolor($canvas);
            $written = imagewebp($canvas, $target, $config['quality']);
        } elseif ($extension === 'png') {
            $written = imagepng($canvas, $target, 9);
        } else {
            $flat = imagecreatetruecolor(imagesx($canvas), imagesy($canvas));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $canvas, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas));
            imageinterlace($flat, 1);
            $written = imagejpeg($flat, $target, $config['quality']);
            imagedestroy($flat);
        }
        $finalWidth = imagesx($canvas);
        $finalHeight = imagesy($canvas);
        imagedestroy($canvas);
        if (!$written) {
            throw new \RuntimeException('Could not write image ' . $target);
        }

        $path = $workspaceId . '/' . $name;
        $this->model(Media::class)->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'path' => $path,
            'mime' => $extension === 'jpg' ? 'image/jpeg' : 'image/' . $extension,
            'width' => $finalWidth,
            'height' => $finalHeight,
            'size_bytes' => (int) filesize($target),
            'created_at' => now_utc(),
        ]);
        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path === null || !self::isMediaPath($path)) {
            return;
        }
        $this->db()->delete('media', 'path = ?', [$path]);
        $file = $this->filePath($path);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function isMediaPath(string $path): bool
    {
        return (bool) preg_match('#^\d+/[a-f0-9]{32}\.(webp|jpg|png)$#D', $path);
    }

    public function filePath(string $path): string
    {
        return rtrim($this->app->config()->get('uploads.path'), '/') . '/' . $path;
    }

    private function fail(string $field, string $message): void
    {
        throw ValidationException::single($field, $message);
    }

    private function reserveMemory(int $needed, string $field): void
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '-1' || $limit === '') {
            return;
        }
        $bytes = (int) $limit;
        $unit = strtoupper(substr($limit, -1));
        $bytes *= $unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1));
        $required = memory_get_usage() + $needed;
        if ($required > $bytes && @ini_set('memory_limit', (string) min($required, 512 * 1048576)) === false) {
            $this->fail($field, 'Gambar terlalu besar untuk diproses server. Perkecil dimensinya lalu unggah lagi.');
        }
    }

    private function applyOrientation($image, string $path)
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $angles = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90];
        if (isset($angles[$orientation])) {
            $rotated = imagerotate($image, $angles[$orientation], 0);
            if ($rotated) {
                imagedestroy($image);
                return $rotated;
            }
        }
        return $image;
    }

    private function resize($source, int $maximum, bool $square)
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $sourceX = $sourceY = 0;
        if ($square) {
            $side = min($width, $height);
            $sourceX = intdiv($width - $side, 2);
            $sourceY = intdiv($height - $side, 2);
            $width = $height = $side;
        }
        $scale = min(1, $maximum / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, $sourceX, $sourceY, $newWidth, $newHeight, $width, $height);
        return $canvas;
    }

    private function hasTransparency($image): bool
    {
        for ($x = 0, $width = imagesx($image); $x < $width; $x += 2) {
            for ($y = 0, $height = imagesy($image); $y < $height; $y += 2) {
                if ((imagecolorat($image, $x, $y) & 0x7F000000) !== 0) {
                    return true;
                }
            }
        }
        return false;
    }
}
