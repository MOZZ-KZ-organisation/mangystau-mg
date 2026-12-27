<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/** Вид средства индивидуальной защиты и срок его службы */
class PpeType extends Model
{
    protected $guarded = [];
    protected $casts = ['months' => 'integer', 'is_active' => 'boolean'];

    /** null — носят до износа */
    public function replaceDate(string $issuedAt): ?string
    {
        // 31 августа плюс 6 месяцев — это 28 февраля, а не 3 марта
        return $this->months ? CarbonImmutable::parse($issuedAt)->addMonthsNoOverflow($this->months)->toDateString() : null;
    }
}
