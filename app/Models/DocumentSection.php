<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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
            $existingIds = [];
            foreach (request()->input('items', []) as $index => $item) {
                $filePath = null;
                if (request()->hasFile("items.$index.file")) {
                    $filePath = request()
                        ->file("items.$index.file")
                        ->store('documentitems', 'public');
                }
                if (!empty($item['id'])) {
                    $document = DocumentItem::find($item['id']);
                    if ($document) {
                        if ($filePath && $document->file) {
                            Storage::disk('public')->delete($document->file);
                        }
                        if (!$filePath) {
                            $filePath = $document->file;
                        }
                        $document->update([
                            'title' => $item['title'] ?? $document->title,
                            'file' => $filePath,
                        ]);
                        $existingIds[] = $document->id;
                        continue;
                    }
                }
                $new = $section->items()->create([
                    'title' => $item['title'] ?? '',
                    'file' => $filePath,
                ]);
                $existingIds[] = $new->id;
            }
            $toDelete = $section->items()
                ->whereNotIn('id', $existingIds)->get();
            foreach ($toDelete as $doc) {
                if ($doc->file) {
                    Storage::disk('public')->delete($doc->file);
                }
                $doc->delete();
            }
        });
    }

    public function items()
    {
        return $this->hasMany(DocumentItem::class);
    }
}
