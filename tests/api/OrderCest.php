<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\ApiTester;

final class OrderCest
{
    public function createOrder(ApiTester $I): void
    {
        $orderData = [
            'customer_name' => 'Test Name2',
            'customer_email' => 'test2@gmail.com',
            'total_amount' => '123.50',
            'items' => [
                ['product_name' => 'Product 12', 'quantity' => 23, 'price' => '235.00'],
                ['product_name' => 'Product 23', 'quantity' => 14, 'price' => '124.50']
            ]
        ];

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPOST('/api/v1/orders', $orderData);

        $I->seeResponseCodeIs(201);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'customer_name' => $orderData['customer_name'],
            'customer_email' => $orderData['customer_email']
        ]);

        $orderId = $I->grabDataFromResponseByJsonPath('$.id')[0];
        $I->comment("Created order ID: $orderId");
    }

    public function getOrderDetails(ApiTester $I): void
    {
        $orderData = [
            'customer_name' => 'Another Test',
            'customer_email' => 'another@gmail.com',
            'total_amount' => '200.00',
            'items' => [
                ['product_name' => 'Product A', 'quantity' => 1, 'price' => '200.00']
            ]
        ];

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPOST('/api/v1/orders', $orderData);

        $orderId = $I->grabDataFromResponseByJsonPath('$.id')[0];

        $I->sendGET("/api/v1/orders/{$orderId}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'customer_name' => $orderData['customer_name'],
            'customer_email' => $orderData['customer_email']
        ]);
    }
}
