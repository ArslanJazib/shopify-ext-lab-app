<?php

namespace App\Http\Requests;

use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class ProductSizeGuideRequest extends FormRequest
{
    use RedirectsWithSessionToken;

    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An empty sizeGuideId means "None": unlink the size guide.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'sizeGuideId' => ['nullable', 'integer'],
        ];
    }

    public function sizeGuideGid(): ?string
    {
        return $this->filled('sizeGuideId') ? Gid::make('Metaobject', $this->integer('sizeGuideId')) : null;
    }
}
