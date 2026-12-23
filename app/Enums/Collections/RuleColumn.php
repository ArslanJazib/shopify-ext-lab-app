<?php

namespace App\Enums\Collections;

use App\Enums\Concerns\HasOptions;

/**
 * the columns a smart collection rule can test.
 *
 * In API 2027-01 each column is its own condition input (productTitle, productVendor, …)
 * with its own set of relations, so the column decides which relations are valid.
 */
enum RuleColumn: string
{
    use HasOptions;

    case Title = 'TITLE';
    case Vendor = 'VENDOR';
    case Type = 'TYPE';
    case Tag = 'TAG';
    case VariantPrice = 'VARIANT_PRICE';

    public function label(): string
    {
        return match ($this) {
            self::Title => 'Product title',
            self::Vendor => 'Product vendor',
            self::Type => 'Product type',
            self::Tag => 'Product tag',
            self::VariantPrice => 'Price',
        };
    }

    /**
     * The key of this column's condition input and of its typename in query results.
     */
    public function conditionKey(): string
    {
        return match ($this) {
            self::Title => 'productTitle',
            self::Vendor => 'productVendor',
            self::Type => 'productType',
            self::Tag => 'productTag',
            self::VariantPrice => 'variantPrice',
        };
    }

    /**
     * @return list<RuleRelation>
     */
    public function relations(): array
    {
        $text = [RuleRelation::Equals, RuleRelation::NotEquals, RuleRelation::Contains, RuleRelation::DoesNotContain, RuleRelation::StartsWith, RuleRelation::EndsWith];

        return match ($this) {
            self::Title, self::Vendor, self::Type => $text,
            self::Tag => [RuleRelation::TaggedWith, RuleRelation::NotTaggedWith],
            self::VariantPrice => [RuleRelation::Equals, RuleRelation::NotEquals, RuleRelation::GreaterThan, RuleRelation::LessThan],
        };
    }

    /**
     * One CollectionSourceInclusionConditionInput, e.g. ['productVendor' => ['relation' => 'EQUALS', 'values' => ['Acme'], 'matchType' => 'ANY']].
     *
     * @return array<string, array<string, mixed>>
     */
    public function toConditionInput(RuleRelation $relation, string $condition, string $currencyCode): array
    {
        $input = $this->isNumeric()
            ? ['relation' => $relation->value, 'value' => ['amount' => number_format((float) $condition, 2, '.', ''), 'currencyCode' => $currencyCode]]
            : ['relation' => $relation->value, 'values' => [trim($condition)], 'matchType' => 'ANY'];

        return [$this->conditionKey() => $input];
    }

    public function isNumeric(): bool
    {
        return $this === self::VariantPrice;
    }

    /**
     * Find the column from a condition's GraphQL typename, e.g. CollectionSourceInclusionConditionProductVendor.
     */
    public static function fromTypename(string $typename): ?self
    {
        foreach (self::cases() as $column) {
            if (str_ends_with($typename, ucfirst($column->conditionKey()))) {
                return $column;
            }
        }

        return null;
    }
}
