<?php
namespace MesajeComenzi\Notifications\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;

/**
 * sales_order_place_after fires before the order is saved (no entity_id yet),
 * so only flag it here; SendOrderEvents sends order.created after the commit.
 */
class MarkOrderPlaced implements ObserverInterface
{
    const FLAG = 'mesajecomenzi_send_created';

    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        if ($order instanceof Order) {
            $order->setData(self::FLAG, true);
        }
    }
}
