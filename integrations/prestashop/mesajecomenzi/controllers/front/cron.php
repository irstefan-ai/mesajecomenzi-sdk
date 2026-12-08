<?php
/**
 * Token-protected endpoint for server cron:
 * index.php?fc=module&module=mesajecomenzi&controller=cron&token=...
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class MesajecomenziCronModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $auth = false;

    /** @var bool */
    public $guestAllowed = true;

    /** @var bool */
    public $ajax = true;

    public function postProcess()
    {
        /** @var Mesajecomenzi $module */
        $module = $this->module;

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Robots-Tag: noindex');

        $expected = $module->getCronToken();
        $token = (string) Tools::getValue('token');
        if ($expected === '' || !hash_equals($expected, $token)) {
            http_response_code(403);
            echo json_encode(array('ok' => false));
            exit;
        }

        try {
            $result = $module->runCodPoll();
            echo json_encode(array_merge(array('ok' => true), $result));
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(array('ok' => false));
        }
        exit;
    }
}
