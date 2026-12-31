<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Briefing extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'valid_days' => 'integer'];

    public function completions()
    {
        return $this->hasMany(BriefingCompletion::class);
    }

    /** Отметки, срок которых ещё не истёк. Те же правила, что в statusFor(), но для выборки */
    public function validCompletions()
    {
        return $this->completions()
            ->when($this->valid_days, fn ($q, $days) => $q->where('completed_at', '>=', now()->subDays($days)));
    }

    public function expiresAt(?BriefingCompletion $last): ?CarbonInterface
    {
        return $last && $this->valid_days ? $last->completed_at->copy()->addDays($this->valid_days) : null;
    }

    /** pending — не проходил, expired — срок истёк, done — действует */
    public function statusFor(?BriefingCompletion $last): string
    {
        if (! $last) {
            return 'pending';
        }

        return $this->expiresAt($last)?->isPast() ? 'expired' : 'done';
    }
}
