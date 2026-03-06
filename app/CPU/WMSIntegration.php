<?php

namespace App\CPU;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\CPU\Helpers;

class WMSIntegration
{
    /**
     * Send a GET or POST request using Laravel Http Client
     */
    private static function sendRequest(string $url, string $method = 'GET', array $payload = [], array $headers = [])
    {
        try {
            $request = Http::withHeaders($headers);

            $response = $method === 'POST'
                ? $request->post($url, $payload)
                : $request->get($url);

            if (!$response->successful()) {
                Log::error('WMS API Error', [
                    'url' => $url,
                    'payload' => $payload,
                    'response' => $response->body(),
                ]);
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('WMS API Exception: ' . $e->getMessage());
            return null;
        }
    }


    /**
     * Check subscription expiry date
     */
    public static function checkSubscriptionExpiryDate()
    {
        $subscriptionId = Helpers::get_business_settings('subscription_id');

        $url = "https://pranacommerceapi.azurewebsites.net/api/Admin/checkExpiryDate?siteURL={$subscriptionId}";

        return self::sendRequest($url);
    }


    /**
     * Sync Invoice to Prana
     */
    public static function getPranaBillNos(string $tenantId, string $orderIds)
    {
        $url = "https://pranacommerceapi.azurewebsites.net/api/ACK/BillInvoiceSyncToPranago";

        return self::sendRequest($url, 'POST', [
            'tenantId' => $tenantId,
            'orderIds' => $orderIds
        ], [
            'accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);
    }


    /**
     * Update BigBasket Inventory
     */
    public static function bb_inventory_update(string $orderId, string $locCode)
    {
        $subscriptionId = Helpers::get_business_settings('subscription_id');

        $url = "https://pranacommerceapi.azurewebsites.net/api/UniversalAPI/OrderReceive?OrderId={$orderId}&LocCode={$locCode}";

        return self::sendRequest($url, 'POST', [], [
            'accept' => 'application/json',
            'Merchant_Key' => $subscriptionId,
        ]);
    }


    /**
     * Update Inventory on new order
     */
    public static function Inventory_Update(string $tenantId, string $orderId, string $loc)
    {
        $url = "https://pranawms.pranapos.com/api/SmartPrana/SmartPranaOrder?TenantID={$tenantId}&OrderId={$orderId}&LocCode={$loc}";

        return self::sendRequest($url, 'POST');
    }


    /**
     * Update Inventory on cancel order
     */
    public static function Inventory_Update_on_cancel_order(string $tenantId, string $orderId, string $loc)
    {
        $url = "https://pranawms.pranapos.com/api/SmartPrana/SmartPranaCancelOrder?TenantID={$tenantId}&OrderId={$orderId}&LocCode={$loc}";

        return self::sendRequest($url, 'POST');
    }


    /**
     * Customer creation in WMS
     */
    public static function Customer_Creation(string $tenantId, string $loc, string $id)
    {
        $url = "https://pranacommerceapi.azurewebsites.net/api/Customer/CustomerData?TenantId={$tenantId}&LocCode={$loc}&id={$id}";

        return self::sendRequest($url);
    }
}
