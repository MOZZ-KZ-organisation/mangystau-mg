<?php

namespace App\Rules;

use App\Models\User;
use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Находит тот же номер, даже если он записан в старом виде */
class UniquePhone implements ValidationRule
{
    public function __construct(private ?int $exceptUserId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isTaken = User::whereIn('phone', Phone::variants((string) $value))
            ->when($this->exceptUserId, fn ($q, $id) => $q->whereKeyNot($id))
            ->exists();
        if ($isTaken) {
            $fail('validation.unique')->translate();
        }
    }
}
