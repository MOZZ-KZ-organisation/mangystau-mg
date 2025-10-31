<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Imagick;

class Newspaper extends Model
{
    use HasFactory;

    protected $fillable = [
        'pdf_file',
        'cover_image',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::saved(function ($model) {
            $model->generateCoverFromPdf();
        });
    }

    public function generateCoverFromPdf(): void
    {
        $pdfPath = storage_path('app/public/' . ltrim($this->pdf_file, '/'));
        $coverPath = 'newspaper_covers/' . pathinfo($this->pdf_file, PATHINFO_FILENAME) . '.jpg';
        $coverFullPath = storage_path('app/public/' . $coverPath);
        try {
            if (!file_exists(dirname($coverFullPath))) {
                mkdir(dirname($coverFullPath), 0755, true);
            }
            $imagick = new Imagick();
            $imagick->setResolution(150, 150);
            $imagick->readImage($pdfPath . '[0]');
            $imagick->setImageFormat('jpeg');
            $imagick->writeImage($coverFullPath);
            $imagick->clear();
            $imagick->destroy();
            $this->cover_image = $coverPath;
            $this->saveQuietly();
        } catch (\Throwable $e) {
            \Log::error('Ошибка генерации обложки PDF: ' . $e->getMessage());
        }
    }
}