<?php

namespace App\MessageHandler;

use App\Message\OrderStatusChangedMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

#[AsMessageHandler]
class EmailNotificationHandler
{
    public function __construct(
        private MailerInterface $mailer,
        private LoggerInterface $logger
    ) {}

    public function __invoke(OrderStatusChangedMessage $message)
    {
        $order = $message->getOrder();
        $event = $message->getEvent();

        $email = new Email();
        $email->from('lalafo@gmail.com')
            ->to($order->getCustomerEmail());

        switch ($event) {
            case 'created':
                $email->subject('Замовлення створено')
                    ->text("Вітаю {$order->getCustomerName()},\n Ваше замовлення було створено #{$order->getId()}.");
                break;

            case 'shipped':
                $email->subject('Ваше замовлення відправлене')
                    ->text("Вітаю {$order->getCustomerName()},\n Ваше замовлення #{$order->getId()} було відпралено!");
                break;

            case 'delivered':
                $email->subject('Ваше замовлення доставлене')
                    ->text("Вітаю {$order->getCustomerName()},\n Ваше замовлення #{$order->getId()} було доставлене.");
                break;

            default:
                return;
        }

        $this->mailer->send($email);
        $this->logger->info('Email sent', [
            'order_id' => $order->getId(),
            'status' => $order->getStatus()->value,
            'event' => $event
        ]);
        try {
            $this->mailer->send($email);
            $this->logger->info('Email sent successfully', [
                'order_id' => $order->getId(),
                'status' => $order->getStatus()->value,
                'event' => $event,
                'email_to' => $order->getCustomerEmail()
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Email sending failed', [
                'order_id' => $order->getId(),
                'error' => $e->getMessage()
            ]);
        }
    }

}
