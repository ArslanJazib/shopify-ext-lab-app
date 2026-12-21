<?php

namespace App\Enums\Orders;

use App\Enums\Concerns\HasOptions;

enum FinancialStatus: string
{
    use HasOptions;

    case Paid = 'PAID';
    case Pending = 'PENDING';
    case Authorized = 'AUTHORIZED';
    case PartiallyPaid = 'PARTIALLY_PAID';
    case Refunded = 'REFUNDED';
    case PartiallyRefunded = 'PARTIALLY_REFUNDED';
    case Voided = 'VOIDED';
    case Expired = 'EXPIRED';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Paid',
            self::Pending => 'Pending',
            self::Authorized => 'Authorized',
            self::PartiallyPaid => 'Partially paid',
            self::Refunded => 'Refunded',
            self::PartiallyRefunded => 'Partially refunded',
            self::Voided => 'Voided',
            self::Expired => 'Expired',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Pending, self::Authorized, self::PartiallyPaid => 'warning',
            default => 'neutral',
        };
    }

    public function searchValue(): string
    {
        return strtolower($this->value);
    }
}
