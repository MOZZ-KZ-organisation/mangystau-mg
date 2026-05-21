<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Smalot\PdfParser\Parser;

class Newspaper extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'pdf_file',
        'cover_image'
    ];

    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    // protected static function boot()
    // {
    //     parent::boot();
    //     static::saved(function ($model) {
    //         $model->generateCoverFromPdf();
    //     });
    // }

    // public function generateCoverFromPdf()
    // {
    //     try {
    //         $arr = json_decode($this->pdf_file, true);
    //         $file = $arr[0]['download_link'] ?? null;
    //         if (!$file) return;
    //         $pdfPath = storage_path('app/public/' . ltrim($file, '/'));
    //         $coverPath = 'newspaper_covers/' . pathinfo($file, PATHINFO_FILENAME) . '.jpg';
    //         $coverFullPath = storage_path('app/public/' . $coverPath);
    //         $parser = new Parser();
    //         $pdf = $parser->parseFile($pdfPath);
    //         $objects = $pdf->getObjects();
    //         foreach ($objects as $object) {
    //             $details = $object->getDetails();
    //             if (isset($details['Subtype']) && $details['Subtype'] == 'Image') {
    //                 $stream = $object->getContent();
    //                 if (!file_exists(dirname($coverFullPath))) {
    //                     mkdir(dirname($coverFullPath), 0755, true);
    //                 }
    //                 file_put_contents($coverFullPath, $stream);
    //                 $this->cover_image = $coverPath;
    //                 $this->saveQuietly();
    //                 return;
    //             }
    //         }
    //     } catch (\Throwable $e) {
    //         \Log::error('Ошибка cover PDF: ' . $e->getMessage());
    //     }
    // }
}