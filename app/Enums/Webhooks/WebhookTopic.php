<?php

namespace App\Enums\Webhooks;

use App\Enums\Concerns\HasOptions;
use App\Jobs\Webhooks\AppUninstalledJob;
use App\Jobs\Webhooks\BulkOperationsFinishJob;
use App\Jobs\Webhooks\CustomersDataRequestJob;
use App\Jobs\Webhooks\CustomersRedactJob;
use App\Jobs\Webhooks\CustomersUpdateJob;
use App\Jobs\Webhooks\OrdersCreateJob;
use App\Jobs\Webhooks\OrdersUpdatedJob;
use App\Jobs\Webhooks\ShopRedactJob;

/**
 * Every webhook topic the app subscribes to, as sent in the X-Shopify-Topic header.
 *
 * The topic → job map lives here, so a new topic is one new case and one new job,
 * with no change to the webhook controller (Open/Closed).
 */
enum WebhookTopic: string
{
    use HasOptions;

    case OrdersCreate = 'orders/create';
    case OrdersUpdated = 'orders/updated';
    case CustomersUpdate = 'customers/update';
    case AppUninstalled = 'app/uninstalled';
    case BulkOperationsFinish = 'bulk_operations/finish';
    case CustomersDataRequest = 'customers/data_request';
    case CustomersRedact = 'customers/redact';
    case ShopRedact = 'shop/redact';

    public function label(): string
    {
        return match ($this) {
            self::OrdersCreate => 'Order created',
            self::OrdersUpdated => 'Order updated',
            self::CustomersUpdate => 'Customer updated',
            self::AppUninstalled => 'App uninstalled',
            self::BulkOperationsFinish => 'Bulk operation finished',
            self::CustomersDataRequest => 'Customer data request',
            self::CustomersRedact => 'Customer redact',
            self::ShopRedact => 'Shop redact',
        };
    }

    /**
     * The queued job that processes this topic. Each job takes the WebhookEvent id.
     *
     * @return class-string
     */
    public function jobClass(): string
    {
        return match ($this) {
            self::OrdersCreate => OrdersCreateJob::class,
            self::OrdersUpdated => OrdersUpdatedJob::class,
            self::CustomersUpdate => CustomersUpdateJob::class,
            self::AppUninstalled => AppUninstalledJob::class,
            self::BulkOperationsFinish => BulkOperationsFinishJob::class,
            self::CustomersDataRequest => CustomersDataRequestJob::class,
            self::CustomersRedact => CustomersRedactJob::class,
            self::ShopRedact => ShopRedactJob::class,
        };
    }

    /**
     * The mandatory privacy (GDPR) topics, declared under compliance_topics in the TOML.
     */
    public function isCompliance(): bool
    {
        return in_array($this, [self::CustomersDataRequest, self::CustomersRedact, self::ShopRedact], true);
    }
}
