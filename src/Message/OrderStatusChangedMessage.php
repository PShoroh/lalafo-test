<?php

namespace App\Message;

use App\Entity\Order;

class OrderStatusChangedMessage
{
    private Order $order;
    private ?string $event;

    public function __construct(Order $order, ?string $event = null)
    {
        $this->order = $order;
        $this->event = $event;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getEvent(): ?string
    {
        return $this->event;
    }
}
