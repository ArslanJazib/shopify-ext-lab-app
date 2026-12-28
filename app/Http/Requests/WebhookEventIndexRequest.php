<?php

namespace App\Http\Requests;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebhookEventIndexRequest extends FormRequest
{
    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'topic' => ['nullable', Rule::enum(WebhookTopic::class)],
            'status' => ['nullable', Rule::enum(WebhookStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Drop invalid fields instead of failing, so bad values fall back to "all".
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->replace($validator->valid());
    }

    public function topic(): ?WebhookTopic
    {
        return WebhookTopic::tryFrom((string) $this->input('topic'));
    }

    public function status(): ?WebhookStatus
    {
        return WebhookStatus::tryFrom((string) $this->input('status'));
    }

    public function isFiltered(): bool
    {
        return $this->topic() !== null || $this->status() !== null;
    }

    /**
     * The filters as URL parameters, for the pagination links.
     *
     * @return array<string, string>
     */
    public function filterQuery(): array
    {
        return array_filter([
            'topic' => $this->topic()?->value,
            'status' => $this->status()?->value,
        ]);
    }
}
