<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\JsonResponse;

class FileStatusController extends Controller
{
    /**
     * the status the "Processing image…" poller asks for every 2 seconds.
     */
    public function __invoke(string $file, ShopifyGraphQL $shopify): JsonResponse
    {
        try {
            $node = $shopify->run($this->shop(), 'files/FileStatus', ['id' => Gid::make('MediaImage', $file)])['node'];
        } catch (ShopifyApiException $exception) {
            report($exception);

            return response()->json(['status' => 'ERROR'], 502);
        }

        abort_if($node === null, 404);

        return response()->json([
            'status' => $node['fileStatus'],
            'url' => $node['image']['url'] ?? null,
        ]);
    }
}
