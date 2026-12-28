<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Добыча нефти на одном объекте за сутки, тонн. Дата — строка «2026-12-28» */
class ProductionRecord extends Model
{
    protected $guarded = [];
    protected $casts = ['oil_plan' => 'float', 'oil_fact' => 'float'];

    public function site()
    {
        return $this->belongsTo(ProductionSite::class, 'production_site_id');
    }
}
