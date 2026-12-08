<?php
namespace MesajeComenzi\Notifications\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use MesajeComenzi\Notifications\Model\Config;

/**
 * Shows the token-protected server-cron URL for the default store view.
 */
class CronUrl extends Field
{
    /** @var Config */
    private $moduleConfig;

    public function __construct(Context $context, Config $moduleConfig, array $data = [])
    {
        $this->moduleConfig = $moduleConfig;
        parent::__construct($context, $data);
    }

    public function render(AbstractElement $element)
    {
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();
        return parent::render($element);
    }

    protected function _getElementHtml(AbstractElement $element)
    {
        $store = $this->_storeManager->getDefaultStoreView();
        $storeId = $store ? (int) $store->getId() : null;
        $token = $this->moduleConfig->getCronToken($storeId);
        if ($store === null || $token === '') {
            return '<span>' . $this->escapeHtml(__('Salvati Store ID si API Secret (si activati modulul) pentru a genera URL-ul.')) . '</span>';
        }
        $url = rtrim((string) $store->getBaseUrl(), '/') . '/mesajecomenzi/cron/poll?token=' . rawurlencode($token);
        return '<code style="word-break:break-all">' . $this->escapeHtml($url) . '</code>';
    }
}
