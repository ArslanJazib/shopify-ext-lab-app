<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use App\Http\Requests\Concerns\ValidatesCollectionRules;
use Illuminate\Foundation\Http\FormRequest;

class CollectionUpdateRequest extends FormRequest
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
     * Smart collections send their rule rows too (isSmart is a hidden field).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'isSmart' => ['boolean'],
            ...$this->ruleRowRules('required_if_accepted:isSmart'),
        ];
    }

    /**
     * @return array{id: string, title: string}
     */
    public function toShopifyInput(string $collectionGid): array
    {
        return [
            'id' => $collectionGid,
            'title' => $this->string('title')->toString(),
        ];
    }

    public function isSmart(): bool
    {
        return $this->boolean('isSmart');
    }
}
