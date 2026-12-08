<?php
namespace MesajeComenzi\Notifications\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment\Track;
use MesajeComenzi\Notifications\Model\OrderNotifier;
use Psr\Log\LoggerInterface;

/**
 * Runs on sales_order_shipment_track_save_commit_after: sends order.status_changed with the AWB.
 */
class SendTrackingUpdate implements ObserverInterface
{
    /** @var OrderNotifier */
    private $notifier;

    /** @var OrderRepositoryInterface */
    private $orderRepository;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        OrderNotifier $notifier,
        OrderRepositoryInterface $orderRepository,
        LoggerInterface $logger
    ) {
        $this->notifier = $notifier;
        $this->orderRepository = $orderRepository;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        try {
            $track = $observer->getEvent()->getTrack();
            if (!$track instanceof Track) {
                return;
            }
            // Only tracks inserted in this request (flagged by MarkTrackNew), once.
            if (!$track->getData(MarkTrackNew::FLAG)) {
                return;
            }
            $track->unsetData(MarkTrackNew::FLAG);
            $awb = trim((string) $track->getTrackNumber());
            if ($awb === '' || !$track->getOrderId()) {
                return;
            }

            $order = $this->orderRepository->get((int) $track->getOrderId());
            if (!$order instanceof Order) {
                return;
            }
            $this->notifier->notify(
                $order,
                OrderNotifier::EVENT_STATUS_CHANGED,
                $awb,
                trim((string) $track->getTitle()),
                ''
            );
        } catch (\Throwable $e) {
            $this->logger->warning('mesajeComenzi: tracking update failed: ' . $e->getMessage());
        }
    }
}
