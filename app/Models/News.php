<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'description',
        'media_url',
        'tags',
        'likes_count',
        'views_count',
        'published_at',
    ];
    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
    ];
	
    public function setTagsAttribute($value)
    {
        if (is_string($value)) {
            $this->attributes['tags'] = json_encode(array_map('trim', explode(',', $value)));
        } else {
            $this->attributes['tags'] = json_encode($value);
        }
    }

    public function getTagsAttribute($value)
    {
        return is_array(json_decode($value, true)) ? implode(', ', json_decode($value, true)) : '';
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'news_likes')->withTimestamps();
    }

    public function scopePublished($query)
    {
        return $query->where('published_at', '<=', now());
    }
	
	public function incrementViews()
    {
        return static::where('id', $this->id)->update([
            'views_count' => $this->views_count + 1
        ]);
    }
}
