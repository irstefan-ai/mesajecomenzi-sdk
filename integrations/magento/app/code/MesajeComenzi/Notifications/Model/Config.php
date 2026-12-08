<?php
namespace MesajeComenzi\Notifications\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    const XML_PATH_ENABLED = 'mesajecomenzi/general/enabled';
    const XML_PATH_STORE_ID = 'mesajecomenzi/general/store_id';
    const XML_PATH_API_SECRET = 'mesajecomenzi/general/api_secret';
    const XML_PATH_BASE_URL = 'mesajecomenzi/general/base_url';
    const XML_PATH_COD_CONFIRMED_STATUS = 'mesajecomenzi/general/cod_confirmed_status';
    const XML_PATH_COD_CANCELLED_STATUS = 'mesajecomenzi/general/cod_cancelled_status';

    const DEFAULT_BASE_URL = 'https://mesajecomenzi.ro';
    const DEFAULT_CONFIRMED_STATUS = 'processing';
    const DEFAULT_CANCELLED_STATUS = 'canceled';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    /** @var EncryptorInterface */
    private $encryptor;

    public function __construct(ScopeConfigInterface $scopeConfig, EncryptorInterface $encryptor)
    {
        $this->scopeConfig = $scopeConfig;
        $this->encryptor = $encryptor;
    }

    /**
     * @param int|string|null $storeId
     */
    public function isEnabled($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|string|null $storeId
     */
    public function getStoreId($storeId = null): string
    {
        return trim((string) $this->getValue(self::XML_PATH_STORE_ID, $storeId));
    }

    /**
     * @param int|string|null $storeId
     */
    public function getApiSecret($storeId = null): string
    {
        $value = trim((string) $this->getValue(self::XML_PATH_API_SECRET, $storeId));
        if ($value === '') {
            return '';
        }
        return trim((string) $this->encryptor->decrypt($value));
    }

    /**
     * @param int|string|null $storeId
     */
    public function getBaseUrl($storeId = null): string
    {
        $value = trim((string) $this->getValue(self::XML_PATH_BASE_URL, $storeId));
        return rtrim($value === '' ? self::DEFAULT_BASE_URL : $value, '/');
    }

    /**
     * @param int|string|null $storeId
     */
    public function getCodConfirmedStatus($storeId = null): string
    {
        $value = trim((string) $this->getValue(self::XML_PATH_COD_CONFIRMED_STATUS, $storeId));
        return $value === '' ? self::DEFAULT_CONFIRMED_STATUS : $value;
    }

    /**
     * @param int|string|null $storeId
     */
    public function getCodCancelledStatus($storeId = null): string
    {
        $value = trim((string) $this->getValue(self::XML_PATH_COD_CANCELLED_STATUS, $storeId));
        return $value === '' ? self::DEFAULT_CANCELLED_STATUS : $value;
    }

    /**
     * Enabled and all credentials present.
     *
     * @param int|string|null $storeId
     */
    public function isActive($storeId = null): bool
    {
        return $this->isEnabled($storeId)
            && $this->getStoreId($storeId) !== ''
            && $this->getApiSecret($storeId) !== '';
    }

    /**
     * Token for the server-cron URL: first 16 hex chars of HMAC-SHA256("cron", API Secret).
     *
     * @param int|string|null $storeId
     */
    public function getCronToken($storeId = null): string
    {
        $secret = $this->getApiSecret($storeId);
        if ($secret === '') {
            return '';
        }
        return substr(hash_hmac('sha256', 'cron', $secret), 0, 16);
    }

    /**
     * @param int|string|null $storeId
     * @return mixed
     */
    private function getValue(string $path, $storeId)
    {
        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
