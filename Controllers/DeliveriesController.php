<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Entities\DeliveriesEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class DeliveriesController
{
    const ENDPOINT = "/api/deliveries";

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

        /** @var DeliveriesEntity $deliveriesEntity */
        $deliveriesEntity = $entityFactory->get(DeliveriesEntity::class);

        $deliveries = $deliveriesEntity->find(['enabled' => 1]);

        $result = array_map(fn($d) => [
            'id'          => (int)$d->id,
            'name'        => $d->name,
            'description' => $d->description ?? '',
            'price'       => (float)($d->price ?? 0),
            'free_from'   => isset($d->free_from) ? (float)$d->free_from : null,
            'position'    => (int)($d->position ?? 0),
            'enabled'     => (bool)$d->enabled,
        ], $deliveries);

        $response = $apiHelper->returnSuccess($response, $result);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }
}
