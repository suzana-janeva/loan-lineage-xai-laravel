<?php

namespace App\Traits;

trait HasEmploymentStatus
{
    const EMPLOYMENT_MAP = [
        0 => 'employed',
        1 => 'self-employed',
        2 => 'unemployed',
        3 => 'retired',
    ];

    const EMPLOYMENT_REVERSE = [
        'employed'      => 0,
        'self-employed' => 1,
        'unemployed'    => 2,
        'retired'       => 3,
    ];

    public static function encodeEmployment(string $label): int
    {
        return self::EMPLOYMENT_REVERSE[strtolower($label)] ?? 0;
    }

    public function getEmploymentLabelAttribute(): string
    {
        return self::EMPLOYMENT_MAP[$this->employment_status] ?? 'unknown';
    }
}
