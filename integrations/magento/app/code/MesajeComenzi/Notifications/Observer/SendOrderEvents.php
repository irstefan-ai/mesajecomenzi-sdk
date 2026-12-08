<?php
namespace MesajeComenzi\Notifications\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use MesajeComenzi\Notifications\Model\OrderNotifier;

/**
 * Runs on sales_order_save_commit_after: sends flagged events once the order is committed.
 */
class SendOrderEvents implements ObserverInterface
{
    /** @var OrderNotifier */
    private $notifier;

    public function __construct(OrderNotifier $notifier)
    {
        $this->notifier = $notifier;
    }

    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order instanceof Order || !$order->getEntityId()) {
            return;
        }
        if ($order->getData(MarkOrderPlaced::FLAG)) {
            $order->unsetData(MarkOrderPlaced::FLAG);
            $this->notifier->notify($order, OrderNotifier::EVENT_CREATED);
        }
        if ($order->getData(DetectOrderCompleted::FLAG)) {
            $order->unsetData(DetectOrderCompleted::FLAG);
            $order->setData(DetectOrderCompleted::SENT_FLAG, true);
            $this->notifier->notify($order, OrderNotifier::EVENT_COMPLETED);
        }
    }
}
