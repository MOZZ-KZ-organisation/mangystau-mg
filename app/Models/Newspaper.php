<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Smalot\PdfParser\Parser;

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

    public function generateCoverFromPdf()
    {
        $pdfPath = storage_path('app/public/' . ltrim($this->pdf_file, '/'));
        $coverPath = 'newspaper_covers/' . pathinfo($this->pdf_file, PATHINFO_FILENAME) . '.jpg';
        $coverFullPath = storage_path('app/public/' . $coverPath);
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($pdfPath);
            $objects = $pdf->getObjects();
            foreach ($objects as $object) {
                $stream = $object->getContentStream();
                if ($stream && isset($stream['Filter']) && str_contains($stream['Filter'], 'DCTDecode')) {
                    file_put_contents($coverFullPath, $stream['FilteredStream'] ?? $stream['Stream']);
                    $this->cover_image = $coverPath;
                    $this->saveQuietly();
                    return;
                }
            }
        } catch (\Throwable $e) {
            \Log::error('Ошибка cover PDF: ' . $e->getMessage());
        }
    }
}