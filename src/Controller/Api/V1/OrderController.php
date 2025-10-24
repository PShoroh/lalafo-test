<?php

namespace App\Controller\Api\V1;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Enum\OrderStatus;
use App\Message\OrderStatusChangedMessage;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class OrderController extends AbstractController
{
    #[Route('/api/v1/orders', name: 'app_api_v1_order_index', methods: ['GET'])]
    public function index(Request $request, OrderRepository $orderRepository): JsonResponse
    {
        $filters = [
            'status' => $request->query->get('status'),
            'date_from' => $request->query->get('date_from'),
            'date_to' => $request->query->get('date_to'),
            'email' => $request->query->get('email'),
            'sort' => $request->query->get('sort'),
            'order' => $request->query->get('order'),
        ];
        try {


        $page = max(1, (int)$request->query->get('page', 1));
        $limit = max(1, (int)$request->query->get('limit', 10));

        $orders = $orderRepository->findByFilters($filters, $page, $limit);

        $ordersArray = array_map(function(Order $order) {
            return [
                'id' => $order->getId(),
                'customer_name' => $order->getCustomerName(),
                'customer_email' => $order->getCustomerEmail(),
                'total_amount' => $order->getTotalAmount(),
                'status' => $order->getStatus()?->value,
                'created_at' => $order->getCreatedAt()?->format('Y-m-d H:i:s'),
                'updated_at' => $order->getUpdatedAt()?->format('Y-m-d H:i:s'),
                'items' => array_map(function($item) {
                    return [
                        'product_name' => $item->getProductName(),
                        'quantity' => $item->getQuantity(),
                        'price' => $item->getPrice(),
                    ];
                }, $order->getItems()->toArray())
            ];
        }, $orders);

        return $this->json($ordersArray);
        }
        catch (\Exception $e) {
            return $this->json([$e->getMessage()], 500);
        }
    }
    #[Route('/api/v1/orders/{id}', name: 'app_api_v1_order_show', methods: ['GET'])]
    public function show(Order $order): JsonResponse
    {
        try {

        $orderArray = [
            'id' => $order->getId(),
            'customer_name' => $order->getCustomerName(),
            'customer_email' => $order->getCustomerEmail(),
            'total_amount' => $order->getTotalAmount(),
            'status' => $order->getStatus()?->value,
            'created_at' => $order->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $order->getUpdatedAt()?->format('Y-m-d H:i:s'),
            'items' => array_map(function($item) {
                return [
                    'product_name' => $item->getProductName(),
                    'quantity' => $item->getQuantity(),
                    'price' => $item->getPrice(),
                ];
            }, $order->getItems()->toArray())
        ];

        return $this->json($orderArray);
        }
        catch (\Exception $e) {
            return $this->json([$e->getMessage()], 500);
        }

        }

    #[Route('/api/v1/orders', name: 'app_api_v1_order_store', methods: ['POST'])]
    public function store(Request $request, EntityManagerInterface $manager, ValidatorInterface $validator, MessageBusInterface $bus, SerializerInterface $serializer): JsonResponse
    {
        try {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(['error' => 'Invalid JSON'], 400);
        }


        $order = new Order();
        $order->setCustomerName($data['customer_name'] ?? '');
        $order->setCustomerEmail($data['customer_email'] ?? '');
        $order->setTotalAmount($data['total_amount'] ?? 0);


        if (empty($data['items']) || !is_array($data['items'])) {
            return $this->json(['error' => 'Order must have at least one item'], 422);
        }

        foreach ($data['items'] as $itemData) {
            $item = new OrderItem();
            $item->setProductName($itemData['product_name'] ?? '');
            $item->setQuantity($itemData['quantity'] ?? 0);
            $item->setPrice($itemData['price'] ?? 0);

            $order->addItem($item);
        }

        $errors = $validator->validate($order);

        if (count($errors) > 0) {
            $error_messages = [];
            foreach ($errors as $error) {
                $error_messages[$error->getPropertyPath()][] = $error->getMessage();
            }
            return $this->json(['errors' => $error_messages], 422);
        }

        $manager->persist($order);
        $manager->flush();


        $bus->dispatch(new OrderStatusChangedMessage($order, 'created'));

        $orderArray = [
            'id' => $order->getId(),
            'customer_name' => $order->getCustomerName(),
            'customer_email' => $order->getCustomerEmail(),
            'total_amount' => $order->getTotalAmount(),
            'status' => $order->getStatus()?->value,
            'created_at' => $order->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $order->getUpdatedAt()?->format('Y-m-d H:i:s'),
            'items' => array_map(fn($item) => [
                'product_name' => $item->getProductName(),
                'quantity' => $item->getQuantity(),
                'price' => $item->getPrice(),
            ], $order->getItems()->toArray()),
        ];

        return $this->json($orderArray, 201);
        }
        catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        }
    }
    #[Route('/api/v1/orders/{id}', name: 'app_api_v1_order_delete', methods: ['DELETE'])]
    public function delete(Order $order, EntityManagerInterface $manager): JsonResponse
    {
        try {

        $manager->remove($order);
        $manager->flush();
        $order->setUpdatedAt(new \DateTimeImmutable());
        }
        catch (\Exception $e) {
            return $this->json([$e->getMessage()], 500);
        }
        return new JsonResponse(null, 204);
    }

    #[Route('/api/v1/orders/{id}', name: 'app_api_v1_order_update', methods: ['PUT'])]
    public function update(Request $request, Order $order, EntityManagerInterface $manager, ValidatorInterface $validator, MessageBusInterface $bus): JsonResponse
    {
        try{

        $errors = $validator->validate($order);
        if (count($errors) > 0) {
            $error_messages = [];
            foreach ($errors as $error) {
                $error_messages[$error->getPropertyPath()][] = $error->getMessage();
            }
            return $this->json(['errors' => $error_messages], 422);
        }

        $data = json_decode($request->getContent(), true);
        if (isset($data['customer_name'])) {
            $order->setCustomerName($data['customer_name']);
        }
        if (isset($data['customer_email'])) {
            $order->setCustomerEmail($data['customer_email']);
        }
        if (isset($data['total_amount'])) {
            $order->setTotalAmount($data['total_amount']);
        }
        if (isset($data['status'])) {
            $order->setStatus(OrderStatus::from($data['status']));
            $bus->dispatch(new OrderStatusChangedMessage($order, 'created'));

        }

        $manager->flush();


        return $this->json([
            'message' => 'Order updated successfully',
        ], 200);


        }
        catch (\Exception $e) {
            return $this->json([$e->getMessage()], 500);
        }
    }

    #[Route('/api/v1/orders/{id}/status', name: 'app_api_v1_order_update_status', methods: ['PATCH'])]
    public function updateStatus(Request $request, Order $order, EntityManagerInterface $manager, MessageBusInterface $bus): JsonResponse
    {

        $data = json_decode($request->getContent(), true);

        if (!isset($data['status'])) {
            return $this->json(['error' => 'Status field is required'], 400);
        }

        try {
            $status = OrderStatus::from($data['status']);
        } catch (\ValueError $e) {
            return $this->json(['error' => 'Invalid status value'], 400);
        }
        try {
            $order->setStatus($status);
            $manager->flush();

            $bus->dispatch(new OrderStatusChangedMessage($order, 'created'));

            $order->setUpdatedAt(new \DateTimeImmutable());

            return $this->json([
                'id' => $order->getId(),
                'status' => $order->getStatus()->value
            ], 200);
        }
        catch (\Exception $e) {
            return $this->json([$e->getMessage()], 500);
        }


    }

}
