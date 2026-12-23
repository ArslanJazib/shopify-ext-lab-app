<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use App\Http\Requests\Concerns\ValidatesCollectionRules;
use Illuminate\Foundation\Http\FormRequest;

class CollectionStoreRequest extends FormRequest
{
    use RedirectsWithSessionToken, ValidatesCollectionRules;

    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareRuleRows();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:manual,smart'],
            ...$this->ruleRowRules('required_if:type,smart'),
        ];
    }

    public function isSmart(): bool
    {
        return $this->input('type') === 'smart';
    }

    /**
     * CollectionCreateInput. In API 2027-01 a smart collection's rules live in a conditions
     * source; a manual collection starts without one and gets it when products are added.
     *
     * @return array<string, mixed>
     */
    public function toShopifyInput(string $currencyCode): array
    {
        $input = ['title' => $this->string('title')->toString()];

        if ($this->isSmart()) {
            $input['sources'] = [[
                'source' => [
                    'title' => 'Rules',
                    'inclusion' => [
                        'matchType' => $this->matchType(),
                        'conditions' => $this->conditionInputs($currencyCode),
                    ],
                ],
            ]];
        }

        return $input;
    }
}
