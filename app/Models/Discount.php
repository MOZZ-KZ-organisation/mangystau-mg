<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Discount extends Model
{
    use HasFactory;
    protected $fillable = [
        'file_path'
    ];
    public function getFormattedDateAttribute()
    {
        Carbon::setLocale('ru');
        return $this->created_at->translatedFormat('F, Y');
    }
    
    public function getFileSize()
    {
        $files = json_decode($this->file_path, true);
        if (!is_array($files) || empty($files)) {
            return "Unknown size";
        }
        $filePath = $files[0]['download_link'] ?? null;
        if (!$filePath) {
            return "Invalid file data";
        }
        if (!Storage::disk('public')->exists($filePath)) {
            return "File not found";
        }
        $sizeInBytes = Storage::disk('public')->size($filePath);
        return number_format($sizeInBytes / 1024, 2) . ' KB';
    }
}