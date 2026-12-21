<?php

namespace App\Enums\Orders;

use App\Enums\Concerns\HasOptions;

enum FulfillmentStatus: string
{
    use HasOptions;

    case Unfulfilled = 'UNFULFILLED';
    case PartiallyFulfilled = 'PARTIALLY_FULFILLED';
    case Fulfilled = 'FULFILLED';
    case Restocked = 'RESTOCKED';
    case PendingFulfillment = 'PENDING_FULFILLMENT';
    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case OnHold = 'ON_HOLD';
    case Scheduled = 'SCHEDULED';

    public function label(): string
    {
        return match ($this) {
            self::Unfulfilled => 'Unfulfilled',
            self::PartiallyFulfilled => 'Partially fulfilled',
            self::Fulfilled => 'Fulfilled',
            self::Restocked => 'Restocked',
            self::PendingFulfillment => 'Pending fulfillment',
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::OnHold => 'On hold',
            self::Scheduled => 'Scheduled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Fulfilled => 'success',
            self::Unfulfilled, self::PartiallyFulfilled => 'warning',
            default => 'neutral',
        };
    }

    public function searchValue(): string
    {
        return strtolower($this->value);
    }
}
