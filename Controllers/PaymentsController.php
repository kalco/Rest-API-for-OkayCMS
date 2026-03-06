<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Entities\PaymentsEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class PaymentsController
{
    const ENDPOINT = "/api/payments";

    public function index(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT, 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var PaymentsEntity $paymentsEntity */
        $paymentsEntity = $entityFactory->get(PaymentsEntity::class);

        $payments = $paymentsEntity->find(['enabled' => 1]);

        $result = array_map(fn($p) => [
            'id'          => (int)$p->id,
            'name'        => $p->name,
            'description' => $p->description ?? '',
            'position'    => (int)($p->position ?? 0),
            'enabled'     => (bool)$p->enabled,
        ], $payments);

        $response = $apiHelper->returnSuccess($response, $result);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }
}
