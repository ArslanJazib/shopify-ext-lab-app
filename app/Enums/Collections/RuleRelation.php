<?php

namespace App\Enums\Collections;

use App\Enums\Concerns\HasOptions;

/**
 * how a smart collection rule compares the column with the condition.
 * Which relations a column accepts comes from RuleColumn::relations().
 */
enum RuleRelation: string
{
    use HasOptions;

    case Equals = 'EQUALS';
    case NotEquals = 'NOT_EQUALS';
    case Contains = 'CONTAINS';
    case DoesNotContain = 'DOES_NOT_CONTAIN';
    case StartsWith = 'STARTS_WITH';
    case EndsWith = 'ENDS_WITH';
    case GreaterThan = 'GREATER_THAN';
    case LessThan = 'LESS_THAN';
    case TaggedWith = 'TAGGED_WITH';
    case NotTaggedWith = 'NOT_TAGGED_WITH';

    public function label(): string
    {
        return match ($this) {
            self::Equals => 'is equal to',
            self::NotEquals => 'is not equal to',
            self::Contains => 'contains',
            self::DoesNotContain => 'does not contain',
            self::StartsWith => 'starts with',
            self::EndsWith => 'ends with',
            self::GreaterThan => 'is greater than',
            self::LessThan => 'is less than',
            self::TaggedWith => 'is tagged with',
            self::NotTaggedWith => 'is not tagged with',
        };
    }
}
