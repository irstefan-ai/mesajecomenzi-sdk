<?php
namespace MesajeComenzi\Notifications\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;

/**
 * Flags the order when its state has just become "complete"; sent after commit by SendOrderEvents.
 */
class DetectOrderCompleted implements ObserverInterface
{
    const FLAG = 'mesajecomenzi_send_completed';
    const SENT_FLAG = 'mesajecomenzi_completed_sent';

    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order instanceof Order) {
            return;
        }
        // origData is not refreshed between saves of the same instance, so SENT_FLAG prevents duplicates.
        if ($order->getState() === Order::STATE_COMPLETE
            && $order->getOrigData('state') !== Order::STATE_COMPLETE
            && !$order->getData(self::SENT_FLAG)
        ) {
            $order->setData(self::FLAG, true);
        }
    }
}
