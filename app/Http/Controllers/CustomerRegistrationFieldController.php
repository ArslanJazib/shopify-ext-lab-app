<?php

namespace App\Http\Controllers;

use App\Helpers\Gid;
use App\Http\Requests\CustomerRegistrationFieldRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the customer's "registration field" metafield (app-owned namespace), or removes it.
 */
class CustomerRegistrationFieldController extends Controller
{
    public function update(CustomerRegistrationFieldRequest $request, string $customer, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $customer, $shopify): RedirectResponse {
            $customerGid = Gid::make('Customer', $customer);

            if ($request->isClearing()) {
                $shopify->mutate($this->shop(), 'metafields/Delete', ['metafields' => [$request->identifier($customerGid)]], 'metafieldsDelete');

                return $this->redirectWithToast('customers.show', ['customer' => $customer], config('shopify.registration_field.name').' removed');
            }

            $shopify->mutate($this->shop(), 'metafields/Set', ['metafields' => $request->toMetafields($customerGid)], 'metafieldsSet');

            return $this->redirectWithToast('customers.show', ['customer' => $customer], config('shopify.registration_field.name').' saved');
        }, ['value' => 'registrationField']);
    }
}
