<?php
namespace MesajeComenzi\Notifications\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Shipment\Track;

/**
 * sales_order_shipment_track_save_before: remember that this track is being inserted (not updated).
 */
class MarkTrackNew implements ObserverInterface
{
    const FLAG = 'mesajecomenzi_track_new';

    public function execute(Observer $observer)
    {
        $track = $observer->getEvent()->getTrack();
        if ($track instanceof Track && !$track->getId()) {
            $track->setData(self::FLAG, true);
        }
    }
}
