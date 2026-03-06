<?php

namespace App\CPU;

class TelyportService
{
    public static function createOrder($data)
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => env('TELYPORT_BASE_URL') . '/m/orders/create_order',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'X-API-KEY: ' . env('TELYPORT_API_KEY')
            ),
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            return ['status' => 'error', 'message' => curl_error($curl)];
        }

        curl_close($curl);
        return json_decode($response, true);
    }
    
    
    public static function getOrderData($orderID)
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => env('TELYPORT_BASE_URL') . '/m/orders?orderID=' . $orderID,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'X-API-KEY: ' . env('TELYPORT_API_KEY')
            ),
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            return ['status' => 'error', 'message' => curl_error($curl)];
        }

        curl_close($curl);
        return json_decode($response, true);
    }
}
