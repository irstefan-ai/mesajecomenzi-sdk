<?php
namespace MesajeComenzi\Notifications\Cron;

use MesajeComenzi\Notifications\Model\CodPoller;
use Psr\Log\LoggerInterface;

class PollCod
{
    /** @var CodPoller */
    private $poller;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(CodPoller $poller, LoggerInterface $logger)
    {
        $this->poller = $poller;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        try {
            $this->poller->pollAll();
        } catch (\Throwable $e) {
            $this->logger->warning('mesajeComenzi: COD poll failed: ' . $e->getMessage());
        }
    }
}
