<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentSection extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'slug',
        'description',
    ];

    protected static function booted()
    {
        static::saved(function ($section) {
            if (!request()->has('items')) {
                return;
            }
            $section->items()->delete();
            foreach (request()->input('items', []) as $index => $item) {
                $filePath = null;
                if (request()->hasFile("items.$index.file")) {
                    $filePath = request()
                        ->file("items.$index.file")
                        ->store('documentitems', 'public');
                }
                $section->items()->create([
                    'title' => $item['title'] ?? '',
                    'file' => $filePath,
                ]);
            }
        });
    }

    public function items()
    {
        return $this->hasMany(DocumentItem::class);
    }
}
