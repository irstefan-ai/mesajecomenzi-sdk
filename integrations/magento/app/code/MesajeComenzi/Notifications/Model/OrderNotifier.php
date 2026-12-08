<?php
namespace MesajeComenzi\Notifications\Model;

use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;

/**
 * Builds the order payload and sends order events. Never throws into the caller.
 */
class OrderNotifier
{
    const COD_METHOD = 'cashondelivery';

    const EVENT_CREATED = 'order.created';
    const EVENT_STATUS_CHANGED = 'order.status_changed';
    const EVENT_COMPLETED = 'order.completed';

    /** @var Client */
    private $client;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Client $client, LoggerInterface $logger)
    {
        $this->client = $client;
        $this->logger = $logger;
    }

    public function notify(Order $order, string $event, string $awb = '', string $carrier = '', string $trackingUrl = ''): void
    {
        try {
            if (!$order->getEntityId()) {
                return;
            }
            $this->client->send($this->buildPayload($order, $event, $awb, $carrier, $trackingUrl), $order->getStoreId());
        } catch (\Throwable $e) {
            $this->logger->warning('mesajeComenzi: could not send ' . $event . ': ' . $e->getMessage());
        }
    }

    public static function isCod(Order $order): bool
    {
        $payment = $order->getPayment();
        return $payment && $payment->getMethod() === self::COD_METHOD;
    }

    public function buildPayload(Order $order, string $event, string $awb = '', string $carrier = '', string $trackingUrl = ''): array
    {
        $billing = $order->getBillingAddress();
        $shipping = $order->getShippingAddress();

        $phone = $billing ? trim((string) $billing->getTelephone()) : '';
        if ($phone === '' && $shipping) {
            $phone = trim((string) $shipping->getTelephone());
        }
        $firstName = $billing ? (string) $billing->getFirstname() : (string) $order->getCustomerFirstname();
        $lastName = $billing ? (string) $billing->getLastname() : (string) $order->getCustomerLastname();
        $email = (string) $order->getCustomerEmail();
        if ($email === '' && $billing) {
            $email = (string) $billing->getEmail();
        }

        $payment = $order->getPayment();
        $method = $payment ? (string) $payment->getMethod() : '';

        return [
            'event' => $event,
            'awb' => $awb,
            'tracking_url' => $trackingUrl,
            'carrier' => $carrier,
            'order' => [
                'id' => (int) $order->getEntityId(),
                'number' => (string) $order->getIncrementId(),
                'status' => (string) $order->getStatus(),
                'total' => (float) $order->getGrandTotal(),
                'currency' => (string) ($order->getOrderCurrencyCode() ?: 'RON'),
                'payment_method' => $method === self::COD_METHOD ? 'cod' : $method,
                'billing' => [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => $phone,
                    'email' => $email,
                ],
            ],
        ];
    }
}
