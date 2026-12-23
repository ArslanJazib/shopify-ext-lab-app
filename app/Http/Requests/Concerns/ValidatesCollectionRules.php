<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Collections\RuleColumn;
use App\Enums\Collections\RuleRelation;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * the up-to-3 rule rows of a smart collection form, shared by create and update.
 */
trait ValidatesCollectionRules
{
    /**
     * Drop rule rows left completely empty.
     */
    protected function prepareRuleRows(): void
    {
        $rows = array_values(array_filter(
            (array) $this->input('rules', []),
            fn (mixed $row): bool => is_array($row) && filled($row['condition'] ?? null),
        ));

        $this->merge(['rules' => $rows]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function ruleRowRules(string $requiredIf): array
    {
        return [
            'matchAny' => ['boolean'],
            'rules' => [$requiredIf, 'array', 'max:3'],
            'rules.*.column' => ['required', Rule::enum(RuleColumn::class)],
            'rules.*.relation' => ['required', Rule::enum(RuleRelation::class)],
            'rules.*.condition' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Pairs the rule enums can't express: a relation must suit its column, and prices must be numbers.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('rules', []) as $index => $row) {
                    $column = RuleColumn::tryFrom($row['column'] ?? '');
                    $relation = RuleRelation::tryFrom($row['relation'] ?? '');

                    if ($column === null || $relation === null) {
                        continue;
                    }

                    if (! in_array($relation, $column->relations(), true)) {
                        $validator->errors()->add("rules.{$index}.relation", "\"{$column->label()}\" can't use \"{$relation->label()}\".");
                    }

                    if ($column->isNumeric() && ! is_numeric($row['condition'] ?? null)) {
                        $validator->errors()->add("rules.{$index}.condition", 'The price must be a number.');
                    }
                }
            },
        ];
    }

    /**
     * @return list<array<string, array<string, mixed>>>
     */
    public function conditionInputs(string $currencyCode): array
    {
        return array_map(fn (array $row): array => RuleColumn::from($row['column'])->toConditionInput(
            RuleRelation::from($row['relation']),
            $row['condition'],
            $currencyCode,
        ), $this->validated('rules', []));
    }

    public function matchType(): string
    {
        return $this->boolean('matchAny') ? 'ANY' : 'ALL';
    }
}
