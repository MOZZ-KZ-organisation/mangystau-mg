<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DocumentSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
        'slug',
        'description_ru',
        'description_kz',
        'image',
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function getDescriptionAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'description_' . $lang} ?: $this->description_ru;
    }

    public function items()
    {
        return $this->hasMany(DocumentItem::class);
    }

    protected static function booted()
    {
        static::saved(function ($section) {
            if (!request()->has('items')) return;
            $existingIds = [];
            foreach (request()->input('items', []) as $index => $item) {
                $fileRu = null;
                $fileKz = null;
                if (request()->hasFile("items.$index.file_ru")) {
                    $fileRu = request()->file("items.$index.file_ru")
                        ->store('documentitems', 'public');
                }
                if (request()->hasFile("items.$index.file_kz")) {
                    $fileKz = request()->file("items.$index.file_kz")
                        ->store('documentitems', 'public');
                }
                if (!empty($item['id'])) {
                    $doc = DocumentItem::find($item['id']);
                    if ($doc) {
                        if ($fileRu && $doc->file_ru) {
                            Storage::disk('public')->delete($doc->file_ru);
                        }
                        if ($fileKz && $doc->file_kz) {
                            Storage::disk('public')->delete($doc->file_kz);
                        }
                        $doc->update([
                            'title_ru' => $item['title_ru'] ?? $doc->title_ru,
                            'title_kz' => $item['title_kz'] ?? $doc->title_kz,
                            'file_ru' => $fileRu ?: $doc->file_ru,
                            'file_kz' => $fileKz ?: $doc->file_kz,
                        ]);
                        $existingIds[] = $doc->id;
                        continue;
                    }
                }
                $new = $section->items()->create([
                    'title_ru' => $item['title_ru'] ?? '',
                    'title_kz' => $item['title_kz'] ?? null,
                    'file_ru' => $fileRu,
                    'file_kz' => $fileKz,
                ]);
                $existingIds[] = $new->id;
            }

            $toDelete = $section->items()
                ->whereNotIn('id', $existingIds)->get();

            foreach ($toDelete as $doc) {
                if ($doc->file_ru) Storage::disk('public')->delete($doc->file_ru);
                if ($doc->file_kz) Storage::disk('public')->delete($doc->file_kz);
                $doc->delete();
            }
        });
    }
}