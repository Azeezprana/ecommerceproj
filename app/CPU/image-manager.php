<?php

namespace App\CPU;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class ImageManager
{
    // public static function upload(string $dir, string $format, $image = null)
    // {
    //     if ($image != null) {
    //         $imageName = Carbon::now()->toDateString() . "-" . uniqid() . "." . $format;
    //         if (!Storage::disk('public')->exists($dir)) {
    //             Storage::disk('public')->makeDirectory($dir);
    //         }
    //         Storage::disk('public')->put($dir . $imageName, file_get_contents($image));
    //     } else {
    //         $imageName = 'def.png';
    //     }

    //     return $imageName;
    // }
    
    public static function upload(string $dir, string $format = 'avif', $image = null)
    {
        if ($image === null) {
            return 'def.png';
        }
    
        $mime = $image->getMimeType();
    
        if (!Storage::disk('public')->exists($dir)) {
            Storage::disk('public')->makeDirectory($dir);
        }
        if ($mime === 'image/avif') {
            $imageName = Carbon::now()->toDateString() . '-' . uniqid() . '.avif';
    
            Storage::disk('public')->putFileAs(
                $dir,
                $image,
                $imageName
            );
    
            return $imageName;
        }
    
        $imageName = Carbon::now()->toDateString() . '-' . uniqid() . '.' . $format;
    
        $quality = 50;
        $img = Image::make($image)->encode($format, $quality);
    
        while (strlen((string) $img) > (30 * 1024) && $quality > 10) {
            $quality -= 5;
            $img = Image::make($image)->encode($format, $quality);
        }
    
        Storage::disk('public')->put($dir . $imageName, (string) $img);
    
        return $imageName;
    }

    public static function update(string $dir, $old_image, string $format, $image = null)
    {
        if (Storage::disk('public')->exists($dir . $old_image)) {
            Storage::disk('public')->delete($dir . $old_image);
        }
        $imageName = ImageManager::upload($dir, $format, $image);
        return $imageName;
    }

    public static function delete($full_path)
    {
        if (Storage::disk('public')->exists($full_path)) {
            Storage::disk('public')->delete($full_path);
        }

        return [
            'success' => 1,
            'message' => 'Removed successfully !'
        ];

    }
}
