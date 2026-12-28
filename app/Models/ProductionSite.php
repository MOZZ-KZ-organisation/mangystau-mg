<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Производственный объект, по которому вносят суточную добычу */
class ProductionSite extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function records()
    {
        return $this->hasMany(ProductionRecord::class);
    }
}
