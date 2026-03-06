<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Entities\BlogEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class BlogsController
{
    const ENDPOINT = "/api/blogs";

    // ============================================================
    // GET /api/blogs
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

        /** @var BlogEntity $blogEntity */
        $blogEntity = $entityFactory->get(BlogEntity::class);

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));

        $filter = ['visible' => 1, 'page' => $page, 'limit' => $limit];
        if (!empty($_GET['keyword']))     $filter['keyword']     = trim($_GET['keyword']);
        if (!empty($_GET['category_id'])) $filter['category_id'] = (int)$_GET['category_id'];

        $posts = $blogEntity->find($filter);
        $total = $blogEntity->count($filter);

        $result = array_map(fn($p) => $this->formatPost($p, false), $posts);

        $response = $apiHelper->returnPaginated($response, $result, $total, $page, $limit);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/blogs/{id}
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
            return $apiHelper->returnError($response, 400, "Post ID is required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var BlogEntity $blogEntity */
        $blogEntity = $entityFactory->get(BlogEntity::class);

        $post = $blogEntity->get((int)$id);
        if (!$post) {
            return $apiHelper->returnError($response, 404, "Post not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatPost($post, true),
            "Post retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    private function formatPost($post, bool $detailed): array
    {
        $data = [
            'id'               => (int)$post->id,
            'name'             => $post->name ?? '',
            'url'              => $post->url ?? '',
            'visible'          => (bool)$post->visible,
            'date'             => $post->date ?? null,
            'image'            => $post->image ?? null,
            'main_category_id' => (int)($post->main_category_id ?? 0),
            'read_time'        => (int)($post->read_time ?? 0),
            'rating'           => (float)($post->rating ?? 0),
            'votes'            => (int)($post->votes ?? 0),
            'annotation'       => $post->annotation ?? '',
        ];

        if ($detailed) {
            $data['description']        = $post->description ?? '';
            $data['meta_title']         = $post->meta_title ?? '';
            $data['meta_keywords']      = $post->meta_keywords ?? '';
            $data['meta_description']   = $post->meta_description ?? '';
            $data['show_table_content'] = (bool)($post->show_table_content ?? false);
            $data['author_id']          = (int)($post->author_id ?? 0);
            $data['updated_date']       = $post->updated_date ?? null;
            $data['last_modify']        = $post->last_modify ?? null;
        }

        return $data;
    }
}
