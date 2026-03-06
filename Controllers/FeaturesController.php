<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Entities\FeaturesEntity;
use Okay\Entities\FeaturesValuesEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class FeaturesController
{
    const ENDPOINT = "/api/features";

    // ============================================================
    // GET /api/features  — list features, optionally with values
    // ============================================================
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

        /** @var FeaturesEntity $featuresEntity */
        $featuresEntity = $entityFactory->get(FeaturesEntity::class);

        /** @var FeaturesValuesEntity $valuesEntity */
        $valuesEntity = $entityFactory->get(FeaturesValuesEntity::class);

        $filter = [];
        if (!empty($_GET['category_id'])) $filter['category_id'] = (int)$_GET['category_id'];

        $features    = $featuresEntity->find($filter);
        $withValues  = !empty($_GET['with_values']);

        $result = [];
        foreach ($features as $f) {
            $item = [
                'id'       => (int)$f->id,
                'name'     => $f->name,
                'url'      => $f->url ?? '',
                'position' => (int)($f->position ?? 0),
                'in_filter'=> (bool)($f->in_filter ?? false),
            ];

            if ($withValues) {
                $values = $valuesEntity->find(['feature_id' => $f->id]);
                $item['values'] = array_map(fn($v) => [
                    'id'       => (int)$v->id,
                    'value'    => $v->value,
                    'position' => (int)($v->position ?? 0),
                ], $values);
            }

            $result[] = $item;
        }

        $response = $apiHelper->returnSuccess($response, $result);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }
}
