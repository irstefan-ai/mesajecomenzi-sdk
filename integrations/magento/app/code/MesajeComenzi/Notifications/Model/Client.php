<?php
namespace MesajeComenzi\Notifications\Model;

use Magento\Framework\HTTP\Client\CurlFactory;
use Psr\Log\LoggerInterface;

/**
 * Signed JSON client for the mesajeComenzi store webhook. Never throws.
 */
class Client
{
    const SIGNATURE_HEADER = 'X-MesajeComenzi-Signature';
    const TIMEOUT = 8;

    /** @var Config */
    private $config;

    /** @var CurlFactory */
    private $curlFactory;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Config $config, CurlFactory $curlFactory, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->curlFactory = $curlFactory;
        $this->logger = $logger;
    }

    /**
     * @param array $payload
     * @param int|string|null $storeId Magento store view whose settings are used
     * @return array|null Decoded response, or null on any failure
     */
    public function send(array $payload, $storeId = null): ?array
    {
        try {
            if (!$this->config->isActive($storeId)) {
                return null;
            }
            $body = json_encode($payload);
            if ($body === false) {
                return null;
            }
            $url = $this->config->getBaseUrl($storeId) . '/api/webhooks/store/'
                . rawurlencode($this->config->getStoreId($storeId));

            // New instance per call: a shared Curl client would keep headers/options between requests.
            $curl = $this->curlFactory->create();
            $curl->setTimeout(self::TIMEOUT);
            $curl->setOption(CURLOPT_CONNECTTIMEOUT, self::TIMEOUT);
            $curl->setOption(CURLOPT_FOLLOWLOCATION, false);
            $curl->setHeaders([
                'Content-Type' => 'application/json',
                self::SIGNATURE_HEADER => hash_hmac('sha256', $body, $this->config->getApiSecret($storeId)),
            ]);
            $curl->post($url, $body);

            $status = (int) $curl->getStatus();
            if ($status !== 200) {
                $this->logger->warning('mesajeComenzi: webhook returned HTTP ' . $status, [
                    'event' => isset($payload['event']) ? $payload['event'] : '',
                ]);
                return null;
            }
            $decoded = json_decode((string) $curl->getBody(), true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            $this->logger->warning('mesajeComenzi: webhook call failed: ' . $e->getMessage());
            return null;
        }
    }
}
