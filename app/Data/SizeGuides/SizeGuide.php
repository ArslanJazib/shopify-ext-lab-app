<?php

namespace App\Data\SizeGuides;

use App\Helpers\Gid;

final readonly class SizeGuide
{
    public function __construct(
        public string $id,
        public string $gid,
        public string $handle,
        public string $name,
        public string $unit,
        public string $chart,
    ) {}

    /**
     * Turns the metaobject's list of {key, value} fields into named properties.
     *
     * @param  array{id: string, handle: string, fields: list<array{key: string, value: ?string}>}  $node
     */
    public static function fromNode(array $node): self
    {
        $fields = array_column($node['fields'], 'value', 'key');

        return new self(
            id: Gid::id($node['id']),
            gid: $node['id'],
            handle: $node['handle'],
            name: (string) ($fields['name'] ?? ''),
            unit: (string) ($fields['unit'] ?? ''),
            chart: (string) ($fields['chart'] ?? ''),
        );
    }
}
