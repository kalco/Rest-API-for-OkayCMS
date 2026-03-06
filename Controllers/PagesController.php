<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Entities\PagesEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class PagesController
{
    const ENDPOINT = "/api/pages";

    // ============================================================
    // GET /api/pages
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

        /** @var PagesEntity $pagesEntity */
        $pagesEntity = $entityFactory->get(PagesEntity::class);

        $filter = ['visible' => 1];
        if (!empty($_GET['keyword'])) $filter['keyword'] = trim($_GET['keyword']);

        $pages = $pagesEntity->find($filter);
        $total = $pagesEntity->count($filter);

        $result = array_map(fn($p) => $this->formatPage($p, false), $pages);

        $response = $apiHelper->returnSuccess($response, [
            'total' => $total,
            'data'  => $result,
        ]);

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/pages/{id}
    // ============================================================
    public function show(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/{$id}", 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Page ID is required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var PagesEntity $pagesEntity */
        $pagesEntity = $entityFactory->get(PagesEntity::class);

        $page = $pagesEntity->get((int)$id);
        if (!$page) {
            return $apiHelper->returnError($response, 404, "Page not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatPage($page, true),
            "Page retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    private function formatPage($page, bool $detailed): array
    {
        $data = [
            'id'       => (int)$page->id,
            'name'     => $page->name,
            'url'      => $page->url,
            'visible'  => (bool)$page->visible,
            'position' => (int)($page->position ?? 0),
        ];

        if ($detailed) {
            $data['name_h1']          = $page->name_h1 ?? $page->name;
            $data['description']      = $page->description ?? '';
            $data['meta_title']       = $page->meta_title ?? '';
            $data['meta_keywords']    = $page->meta_keywords ?? '';
            $data['meta_description'] = $page->meta_description ?? '';
            $data['last_modify']      = $page->last_modify ?? null;
        }

        return $data;
    }
}
