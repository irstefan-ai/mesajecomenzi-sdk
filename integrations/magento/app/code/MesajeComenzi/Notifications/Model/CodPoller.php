<?php
namespace MesajeComenzi\Notifications\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Config as OrderConfig;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Fetches the customers' cash-on-delivery decisions and applies them to orders.
 */
class CodPoller
{
    const MARKER_PREFIX = 'mesajeComenzi:';
    const COMMENT = 'Decizie client prin WhatsApp (mesajeComenzi).';

    /** @var Config */
    private $config;

    /** @var Client */
    private $client;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var OrderRepositoryInterface */
    private $orderRepository;

    /** @var OrderConfig */
    private $orderConfig;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        Client $client,
        StoreManagerInterface $storeManager,
        OrderRepositoryInterface $orderRepository,
        OrderConfig $orderConfig,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->client = $client;
        $this->storeManager = $storeManager;
        $this->orderRepository = $orderRepository;
        $this->orderConfig = $orderConfig;
        $this->logger = $logger;
    }

    /**
     * Polls once per distinct mesajeComenzi account configured on the store views.
     *
     * @return int number of acknowledged replies
     */
    public function pollAll(): int
    {
        $handled = 0;
        $seen = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int) $store->getId();
            if (!$this->config->isActive($storeId)) {
                continue;
            }
            $key = $this->config->getBaseUrl($storeId) . '|' . $this->config->getStoreId($storeId);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $handled += $this->pollStore($storeId);
        }
        return $handled;
    }

    public function pollStore(int $storeId): int
    {
        $response = $this->client->send(['event' => 'cod.results'], $storeId);
        if (!is_array($response) || empty($response['replies']) || !is_array($response['replies'])) {
            return 0;
        }
        $ack = [];
        foreach ($response['replies'] as $reply) {
            if (!is_array($reply) || !isset($reply['id'], $reply['order_id'])) {
                continue;
            }
            $replyId = trim((string) $reply['id']);
            $orderId = trim((string) $reply['order_id']);
            if ($replyId === '' || !ctype_digit($orderId)) {
                continue;
            }
            $decision = isset($reply['decision']) ? (string) $reply['decision'] : '';
            try {
                if ($this->applyReply((int) $orderId, $replyId, $decision)) {
                    $ack[] = $replyId;
                }
            } catch (\Throwable $e) {
                // Not acknowledged: it will be retried on the next poll.
                $this->logger->warning('mesajeComenzi: COD reply ' . $replyId . ' failed: ' . $e->getMessage());
            }
        }
        if ($ack) {
            $this->client->send(['event' => 'cod.acknowledged', 'ids' => array_values($ack)], $storeId);
        }
        return count($ack);
    }

    /**
     * @return bool true when the reply can be acknowledged
     */
    private function applyReply(int $orderId, string $replyId, string $decision): bool
    {
        try {
            $order = $this->orderRepository->get($orderId);
        } catch (NoSuchEntityException $e) {
            return true;
        }
        if (!$order instanceof Order || !OrderNotifier::isCod($order)) {
            return true;
        }
        if ($decision !== 'confirmed' && $decision !== 'cancelled') {
            return true;
        }
        if ($this->isHandled($order, $replyId)) {
            return true;
        }

        $marker = ' [' . self::MARKER_PREFIX . $replyId . ']';
        $storeId = (int) $order->getStoreId();

        if (!$this->isAwaiting($order) || ($decision === 'cancelled' && !$order->canCancel())) {
            $note = $decision === 'confirmed'
                ? 'Clientul a confirmat comanda pe WhatsApp, dar comanda nu mai era in asteptare. Statusul nu a fost schimbat.'
                : 'Clientul a cerut anularea pe WhatsApp, dar comanda nu mai era in asteptare. Verificati expedierea sau plata.';
            $this->addComment($order, $note . $marker, false);
            $this->orderRepository->save($order);
            return true;
        }

        if ($decision === 'cancelled') {
            $status = $this->config->getCodCancelledStatus($storeId);
            if ($status === Order::STATE_CANCELED) {
                $order->cancel();
                $this->addComment($order, self::COMMENT . $marker, false);
            } else {
                $this->applyStatus($order, $status, $marker);
            }
        } else {
            $this->applyStatus($order, $this->config->getCodConfirmedStatus($storeId), $marker);
        }
        $this->orderRepository->save($order);
        return true;
    }

    private function isAwaiting(Order $order): bool
    {
        return in_array($order->getState(), [Order::STATE_NEW, Order::STATE_PENDING_PAYMENT], true);
    }

    private function isHandled(Order $order, string $replyId): bool
    {
        $needle = self::MARKER_PREFIX . $replyId;
        foreach ($order->getStatusHistoryCollection() as $history) {
            if (strpos((string) $history->getComment(), $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    private function applyStatus(Order $order, string $status, string $marker): void
    {
        $state = $this->findStateForStatus($status, (string) $order->getState());
        if ($state !== null && $state !== $order->getState()) {
            $order->setState($state);
        }
        $order->setStatus($status);
        $this->addComment($order, self::COMMENT . $marker, $status);
    }

    /**
     * @param string|false $status false keeps the order's current status
     */
    private function addComment(Order $order, string $comment, $status): void
    {
        $history = $order->addCommentToStatusHistory($comment, $status, false);
        $history->setIsCustomerNotified(false);
    }

    /**
     * Returns the state the status is assigned to, preferring the current state.
     */
    private function findStateForStatus(string $status, string $currentState): ?string
    {
        if ($currentState !== '' && in_array($status, $this->orderConfig->getStateStatuses($currentState, false), true)) {
            return $currentState;
        }
        foreach (array_keys($this->orderConfig->getStates()) as $state) {
            if (in_array($status, $this->orderConfig->getStateStatuses((string) $state, false), true)) {
                return (string) $state;
            }
        }
        return null;
    }
}
