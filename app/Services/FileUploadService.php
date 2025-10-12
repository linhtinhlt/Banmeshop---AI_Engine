<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\File;

class FileUploadService
{
    public function storeFile(File $file, string $folder = null  )
    {
        $name = $filename ?? Str::random(25);
        $name = $name . '_' . Str::random(5);
        $s3Path = $folder?? "invoices";
        // return $file->storeAs($folder, $name . '.' . $file->getClientOriginalExtension(), 's3');
        $s3Path = Storage::disk('s3')->putFile($s3Path, $file, 'public');
        $s3Path = Storage::disk('s3')->url( $s3Path);
        return  $s3Path;
    }
    public function storeUploadFile(UploadedFile $file, string $folder = null)
    {
        $name = Str::random(25) . '_' . Str::random(5);
        $extension = $file->getClientOriginalExtension();
        $path = $folder ?? 'invoices';

        // Tạo đường dẫn đầy đủ (có tên file)
        $fullPath = $file->storeAs($path, $name . '.' . $extension, 's3');

        return Storage::disk('s3')->url($fullPath);
    }
    public function getFileUrl(string $path): string
    {
        return Storage::disk('s3')->url($path);
    }

    public function uploadFromUrl(string $url, string $folder = 'blogs'): ?string
    {
        $url = str_replace(" ", "%20", $url);
        $tempImagePath = tempnam(sys_get_temp_dir(), 'image');
        $imageData = file_get_contents($url);

        if (!$imageData) {
            return null;
        }

        file_put_contents($tempImagePath, $imageData);
        $imageInfo = @getimagesize($tempImagePath);

        if (!$imageInfo) {
            unlink($tempImagePath);
            return null;
        }

        $s3Path = Storage::disk('s3')->putFile($folder, new File($tempImagePath), 'public');
        unlink($tempImagePath);

        return $this->getFileUrl($s3Path);
    }

    public function compressImage(string $imagePath, string $mimeType): void
    {
        switch ($mimeType) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($imagePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($imagePath);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($imagePath);
                break;
            default:
                return;
        }

        imagejpeg($image, $imagePath, 70);
        imagedestroy($image);
    }
}
