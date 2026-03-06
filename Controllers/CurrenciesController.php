<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Entities\CurrenciesEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class CurrenciesController
{
    const ENDPOINT = "/api/currencies";

    public function index(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT, 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        /** @var CurrenciesEntity $currenciesEntity */
        $currenciesEntity = $entityFactory->get(CurrenciesEntity::class);

        $currencies = $currenciesEntity->find();

        $isFirst = true;
        $result  = [];
        foreach ($currencies as $c) {
            $rateFrom = (float)($c->rate_from ?? 1);
            $rateTo   = (float)($c->rate_to   ?? 1);
            $result[] = [
                'id'       => (int)$c->id,
                'code'     => $c->code,
                'name'     => $c->name,
                'sign'     => $c->sign,
                'rate'     => $rateFrom > 0 ? round($rateTo / $rateFrom, 6) : 1.0,
                'rate_from'=> $rateFrom,
                'rate_to'  => $rateTo,
                'cents'    => (int)($c->cents ?? 2),
                'enabled'  => (bool)$c->enabled,
                'default'  => $isFirst,
                'position' => (int)($c->position ?? 0),
            ];
            $isFirst = false;
        }

        $response = $apiHelper->returnSuccess($response, $result);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }
}
