<?php

namespace App\Enums\Concerns;

trait HasOptions
{
    /**
     * @return array<array-key, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
