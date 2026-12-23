<?php

namespace App\Data\Collections;

use App\Enums\Collections\RuleColumn;
use App\Helpers\AdminUrl;
use App\Helpers\Gid;

/**
 * The collection edit page: its conditions source (rules or picked products) and its products.
 */
final readonly class CollectionDetail
{
    /**
     * @param  list<array{id: string, column: string, relation: string, condition: string}>  $rules
     * @param  list<array{id: string, title: string}>  $selections
     * @param  list<array{id: string, title: string, status: string}>  $products
     */
    public function __construct(
        public string $id,
        public string $gid,
        public string $title,
        public bool $isSmart,
        public ?string $sourceId,
        public bool $matchAny,
        public array $rules,
        public array $selections,
        public array $products,
        public int $productCount,
        public string $adminUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $source = collect($node['sources'])->first(fn (array $source): bool => isset($source['id']));
        $inclusion = $source['inclusion'] ?? [];

        $rules = [];
        foreach ($inclusion['conditions'] ?? [] as $condition) {
            $column = RuleColumn::fromTypename($condition['__typename'] ?? '');

            if ($column === null) {
                continue;
            }

            $rules[] = [
                'id' => $condition['id'],
                'column' => $column->value,
                'relation' => $condition['relation'],
                'condition' => $column->isNumeric() ? (string) $condition['value']['amount'] : implode(', ', $condition['values']),
            ];
        }

        $id = Gid::id($node['id']);

        return new self(
            id: $id,
            gid: $node['id'],
            title: $node['title'],
            isSmart: $rules !== [],
            sourceId: $source['id'] ?? null,
            matchAny: ($inclusion['matchType'] ?? 'ALL') === 'ANY',
            rules: $rules,
            selections: array_map(fn (array $selection): array => [
                'id' => Gid::id($selection['product']['id']),
                'title' => $selection['product']['title'],
            ], $inclusion['selections']['nodes'] ?? []),
            products: array_map(fn (array $product): array => [
                'id' => Gid::id($product['id']),
                'title' => $product['title'],
                'status' => $product['status'],
            ], $node['products']['nodes']),
            productCount: (int) ($node['productsCount']['count'] ?? 0),
            adminUrl: AdminUrl::collection($id),
        );
    }
}
