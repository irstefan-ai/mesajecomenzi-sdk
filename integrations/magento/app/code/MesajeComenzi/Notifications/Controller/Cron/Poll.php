<?php
namespace MesajeComenzi\Notifications\Controller\Cron;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use MesajeComenzi\Notifications\Model\CodPoller;
use MesajeComenzi\Notifications\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Server-cron fallback: GET /mesajecomenzi/cron/poll?token=<cron token of the current store view>
 */
class Poll implements HttpGetActionInterface
{
    /** @var RequestInterface */
    private $request;

    /** @var JsonFactory */
    private $jsonFactory;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var Config */
    private $config;

    /** @var CodPoller */
    private $poller;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        RequestInterface $request,
        JsonFactory $jsonFactory,
        StoreManagerInterface $storeManager,
        Config $config,
        CodPoller $poller,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->storeManager = $storeManager;
        $this->config = $config;
        $this->poller = $poller;
        $this->logger = $logger;
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);

        $storeId = (int) $this->storeManager->getStore()->getId();
        $expected = $this->config->getCronToken($storeId);
        $token = (string) $this->request->getParam('token', '');
        if (!$this->config->isActive($storeId) || $expected === '' || !hash_equals($expected, $token)) {
            $result->setHttpResponseCode(403);
            return $result->setData(['ok' => false]);
        }

        try {
            $handled = $this->poller->pollAll();
        } catch (\Throwable $e) {
            $this->logger->warning('mesajeComenzi: COD poll failed: ' . $e->getMessage());
            $result->setHttpResponseCode(500);
            return $result->setData(['ok' => false]);
        }
        return $result->setData(['ok' => true, 'handled' => $handled]);
    }
}
