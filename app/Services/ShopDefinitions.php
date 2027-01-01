<?php

namespace App\Services;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use Closure;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * The metafield and metaobject definitions the app needs, moved out of SettingsController
 * so both the install job and the Settings status page use the same code.
 *
 * Every ensure method checks first and treats TAKEN as already done, so it is safe to repeat.
 */
class ShopDefinitions
{
    private const string STOREFRONT_READ = 'PUBLIC_READ';

    public function __construct(private ShopifyGraphQL $shopify) {}

    /**
     * Creates everything in dependency order (the size guide link needs the size guide type).
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function ensureAll(ShopModel $shop): void
    {
        $this->ensureSwatchField($shop);
        $this->ensureSizeGuideDefinition($shop);
        $this->ensureSizeGuideField($shop);
        $this->ensureRegistrationField($shop);
        $this->ensureStorefrontAccess($shop);
    }

    /**
     * @return array{swatchField: bool, sizeGuideDefinition: bool, sizeGuideField: bool, registrationField: bool}
     *
     * @throws ShopifyApiException
     */
    public function status(ShopModel $shop): array
    {
        $data = $this->shopify->run($shop, 'settings/Status', [
            'swatchNamespace' => config('shopify.swatch.namespace'),
            'swatchKey' => config('shopify.swatch.key'),
            'sizeGuideType' => config('shopify.size_guide.type'),
            'linkNamespace' => config('shopify.size_guide.link_namespace'),
            'linkKey' => config('shopify.size_guide.link_key'),
            'registrationNamespace' => config('shopify.registration_field.namespace'),
            'registrationKey' => config('shopify.registration_field.key'),
        ]);

        return [
            'swatchField' => $data['swatchField']['nodes'] !== [],
            'sizeGuideDefinition' => $data['sizeGuideDefinition'] !== null,
            'sizeGuideField' => $data['sizeGuideField']['nodes'] !== [],
            'registrationField' => $data['registrationField']['nodes'] !== [],
        ];
    }

    /**
     * "Swatch colour" metafield on variants.
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function ensureSwatchField(ShopModel $shop): void
    {
        $config = config('shopify.swatch');

        $this->ensureMetafieldDefinition($shop, [
            'name' => 'Swatch colour',
            'namespace' => $config['namespace'],
            'key' => $config['key'],
            'type' => $config['type'],
            'ownerType' => $config['owner_type'],
        ]);
    }

    /**
     * The size guide metaobject definition (name, unit cm/inch, chart).
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function ensureSizeGuideDefinition(ShopModel $shop): void
    {
        $this->ensureOnce(
            exists: fn (): bool => $this->sizeGuideDefinitionId($shop) !== null,
            create: fn () => $this->shopify->mutate($shop, 'metaobjects/DefinitionCreate', ['definition' => [
                'name' => 'Size guide',
                'type' => config('shopify.size_guide.type'),
                'displayNameKey' => 'name',
                'fieldDefinitions' => [
                    ['key' => 'name', 'name' => 'Name', 'type' => 'single_line_text_field', 'required' => true],
                    ['key' => 'unit', 'name' => 'Unit', 'type' => 'single_line_text_field', 'required' => true, 'validations' => [
                        ['name' => 'choices', 'value' => json_encode(['cm', 'inch'])],
                    ]],
                    ['key' => 'chart', 'name' => 'Chart', 'type' => 'multi_line_text_field', 'required' => true],
                ],
            ]], 'metaobjectDefinitionCreate'),
        );
    }

    /**
     * The product metafield that points at one size guide. Needs the size guide definition first.
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function ensureSizeGuideField(ShopModel $shop): void
    {
        $config = config('shopify.size_guide');
        $definitionId = $this->sizeGuideDefinitionId($shop)
            ?? throw new ShopifyUserErrorException('metafields/DefinitionCreate', [['message' => 'Set up size guides first.']]);

        $this->ensureMetafieldDefinition($shop, [
            'name' => 'Size guide',
            'namespace' => $config['link_namespace'],
            'key' => $config['link_key'],
            'type' => 'metaobject_reference',
            'ownerType' => 'PRODUCT',
            'validations' => [['name' => 'metaobject_definition_id', 'value' => $definitionId]],
        ]);
    }

    /**
     * The customer "registration field" metafield.
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function ensureRegistrationField(ShopModel $shop): void
    {
        $config = config('shopify.registration_field');

        $this->ensureMetafieldDefinition($shop, [
            'name' => $config['name'],
            'namespace' => $config['namespace'],
            'key' => $config['key'],
            'type' => $config['type'],
            'ownerType' => $config['owner_type'],
        ]);
    }

    /**
     * Let the storefront read the swatch, size guide and size guide link definitions
     * (access.storefront = PUBLIC_READ). Liquid reads metafields without it, but the size guide
     * metaobject and the Storefront API need it. Only definitions without the access are changed.
     *
     * The registration field is left out on purpose: it is customer data.
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function ensureStorefrontAccess(ShopModel $shop): void
    {
        $swatch = config('shopify.swatch');
        $sizeGuide = config('shopify.size_guide');

        $this->allowStorefrontRead($shop, $swatch['owner_type'], $swatch['namespace'], $swatch['key']);
        $this->allowStorefrontRead($shop, 'PRODUCT', $sizeGuide['link_namespace'], $sizeGuide['link_key']);

        $definition = $this->shopify->run($shop, 'metaobjects/DefinitionFind', ['type' => $sizeGuide['type']])['metaobjectDefinitionByType'];

        if ($definition !== null && $definition['access']['storefront'] !== self::STOREFRONT_READ) {
            $this->shopify->mutate($shop, 'metaobjects/DefinitionUpdate', [
                'id' => $definition['id'],
                'definition' => ['access' => ['storefront' => self::STOREFRONT_READ]],
            ], 'metaobjectDefinitionUpdate');
        }
    }

    /**
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    private function allowStorefrontRead(ShopModel $shop, string $ownerType, string $namespace, string $key): void
    {
        $identifier = ['ownerType' => $ownerType, 'namespace' => $namespace, 'key' => $key];
        $definition = $this->shopify->run($shop, 'metafields/DefinitionFind', $identifier)['metafieldDefinitions']['nodes'][0] ?? null;

        if ($definition !== null && $definition['access']['storefront'] !== self::STOREFRONT_READ) {
            $this->shopify->mutate($shop, 'metafields/DefinitionUpdate', [
                'definition' => $identifier + ['access' => ['storefront' => self::STOREFRONT_READ]],
            ], 'metafieldDefinitionUpdate');
        }
    }

    /**
     * @param  array{name: string, namespace: string, key: string, type: string, ownerType: string, validations?: list<array{name: string, value: string}>}  $definition
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    private function ensureMetafieldDefinition(ShopModel $shop, array $definition): void
    {
        $this->ensureOnce(
            exists: fn (): bool => $this->shopify->run($shop, 'metafields/DefinitionFind', [
                'ownerType' => $definition['ownerType'],
                'namespace' => $definition['namespace'],
                'key' => $definition['key'],
            ])['metafieldDefinitions']['nodes'] !== [],
            create: fn () => $this->shopify->mutate($shop, 'metafields/DefinitionCreate', ['definition' => $definition], 'metafieldDefinitionCreate'),
        );
    }

    /**
     * Check, create, and treat TAKEN (a parallel run got there first) as done.
     *
     * @param  Closure(): bool  $exists
     * @param  Closure(): mixed  $create
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    private function ensureOnce(Closure $exists, Closure $create): void
    {
        if ($exists()) {
            return;
        }

        try {
            $create();
        } catch (ShopifyUserErrorException $exception) {
            if (! $exception->hasCode('TAKEN')) {
                throw $exception;
            }
        }
    }

    /**
     * @throws ShopifyApiException
     */
    private function sizeGuideDefinitionId(ShopModel $shop): ?string
    {
        return $this->shopify->run($shop, 'metaobjects/DefinitionFind', ['type' => config('shopify.size_guide.type')])['metaobjectDefinitionByType']['id'] ?? null;
    }
}
