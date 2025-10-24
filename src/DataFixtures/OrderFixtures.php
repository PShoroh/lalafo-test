<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Enum\OrderStatus;
class OrderFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $order = new Order();
            $order->setCustomerName("Customer $i")
                ->setCustomerEmail("customer$i@example.com")
                ->setTotalAmount("100.00")
                ->setStatus(OrderStatus::PENDING);

            $item = new OrderItem();
            $item->setProductName("Product $i")
                ->setQuantity(1)
                ->setPrice("100.00")
                ->setOrder($order);

            $order->addItem($item);

            $manager->persist($item);
            $manager->persist($order);
        }

        $manager->flush();
    }
}
