<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Services\ShopifyGraphQL;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * one-time setup of the definitions the app's metafields and metaobjects need.
 *
 * Each setup checks first (normal use) and also treats a TAKEN error as "already set up"
 * (two very fast clicks), so clicking twice is harmless.
 */
class SettingsController extends Controller
{
    public function index(ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run($this->shop(), 'settings/Status', [
                'swatchNamespace' => config('shopify.swatch.namespace'),
                'swatchKey' => config('shopify.swatch.key'),
                'sizeGuideType' => config('shopify.size_guide.type'),
                'linkNamespace' => config('shopify.size_guide.link_namespace'),
                'linkKey' => config('shopify.size_guide.link_key'),
            ]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('settings.index', ['status' => null, 'error' => "Couldn't load the settings from Shopify. Please try again."]);
        }

        return view('settings.index', [
            'error' => null,
            'status' => [
                'swatchField' => $data['swatchField']['nodes'] !== [],
                'sizeGuideDefinition' => $data['sizeGuideDefinition'] !== null,
                'sizeGuideField' => $data['sizeGuideField']['nodes'] !== [],
            ],
        ]);
    }

    /**
     * "Swatch colour" metafield on variants.
     */
    public function createSwatchField(ShopifyGraphQL $shopify): RedirectResponse
    {
        $config = config('shopify.swatch');

        return $this->setUpOnce(
            exists: fn (): bool => $this->metafieldDefinitionExists($shopify, $config['owner_type'], $config['namespace'], $config['key']),
            create: fn () => $shopify->mutate($this->shop(), 'metafields/DefinitionCreate', ['definition' => [
                'name' => 'Swatch colour',
                'namespace' => $config['namespace'],
                'key' => $config['key'],
                'type' => $config['type'],
                'ownerType' => $config['owner_type'],
            ]], 'metafieldDefinitionCreate'),
            alreadyDone: 'Swatch field already set up',
            done: 'Swatch field ready',
        );
    }

    /**
     * the size guide metaobject definition (name, unit cm/inch, chart).
     */
    public function createSizeGuideDefinition(ShopifyGraphQL $shopify): RedirectResponse
    {
        $type = config('shopify.size_guide.type');

        return $this->setUpOnce(
            exists: fn (): bool => $this->sizeGuideDefinitionId($shopify) !== null,
            create: fn () => $shopify->mutate($this->shop(), 'metaobjects/DefinitionCreate', ['definition' => [
                'name' => 'Size guide',
                'type' => $type,
                'displayNameKey' => 'name',
                'fieldDefinitions' => [
                    ['key' => 'name', 'name' => 'Name', 'type' => 'single_line_text_field', 'required' => true],
                    ['key' => 'unit', 'name' => 'Unit', 'type' => 'single_line_text_field', 'required' => true, 'validations' => [
                        ['name' => 'choices', 'value' => json_encode(['cm', 'inch'])],
                    ]],
                    ['key' => 'chart', 'name' => 'Chart', 'type' => 'multi_line_text_field', 'required' => true],
                ],
            ]], 'metaobjectDefinitionCreate'),
            alreadyDone: 'Size guides already set up',
            done: 'Size guides ready',
        );
    }

    /**
     * the product metafield that points at one size guide.
     */
    public function createSizeGuideField(ShopifyGraphQL $shopify): RedirectResponse
    {
        $config = config('shopify.size_guide');

        return $this->setUpOnce(
            exists: fn (): bool => $this->metafieldDefinitionExists($shopify, 'PRODUCT', $config['link_namespace'], $config['link_key']),
            create: function () use ($shopify, $config): void {
                $definitionId = $this->sizeGuideDefinitionId($shopify)
                    ?? throw new ShopifyUserErrorException('metafields/DefinitionCreate', [['message' => 'Set up size guides first.']]);

                $shopify->mutate($this->shop(), 'metafields/DefinitionCreate', ['definition' => [
                    'name' => 'Size guide',
                    'namespace' => $config['link_namespace'],
                    'key' => $config['link_key'],
                    'type' => 'metaobject_reference',
                    'ownerType' => 'PRODUCT',
                    'validations' => [['name' => 'metaobject_definition_id', 'value' => $definitionId]],
                ]], 'metafieldDefinitionCreate');
            },
            alreadyDone: 'Size guide field already set up',
            done: 'Size guide field ready',
        );
    }

    /**
     * Check, create, and treat TAKEN as success.
     *
     * @param  Closure(): bool  $exists
     * @param  Closure(): mixed  $create
     */
    private function setUpOnce(Closure $exists, Closure $create, string $alreadyDone, string $done): RedirectResponse
    {
        return $this->attemptWrite(function () use ($exists, $create, $alreadyDone, $done): RedirectResponse {
            if ($exists()) {
                return $this->redirectWithToast('settings.index', [], $alreadyDone);
            }

            try {
                $create();
            } catch (ShopifyUserErrorException $exception) {
                if (! $exception->hasCode('TAKEN')) {
                    throw $exception;
                }

                return $this->redirectWithToast('settings.index', [], $alreadyDone);
            }

            return $this->redirectWithToast('settings.index', [], $done);
        }, failureMessage: "Couldn't finish the setup in Shopify. Please try again.");
    }

    /**
     * @throws ShopifyApiException
     */
    private function metafieldDefinitionExists(ShopifyGraphQL $shopify, string $ownerType, string $namespace, string $key): bool
    {
        $data = $shopify->run($this->shop(), 'metafields/DefinitionFind', ['ownerType' => $ownerType, 'namespace' => $namespace, 'key' => $key]);

        return $data['metafieldDefinitions']['nodes'] !== [];
    }

    /**
     * @throws ShopifyApiException
     */
    private function sizeGuideDefinitionId(ShopifyGraphQL $shopify): ?string
    {
        return $shopify->run($this->shop(), 'metaobjects/DefinitionFind', ['type' => config('shopify.size_guide.type')])['metaobjectDefinitionByType']['id'] ?? null;
    }
}
