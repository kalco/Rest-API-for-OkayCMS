<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Core\Config;
use Okay\Entities\CategoriesEntity;
use Okay\Entities\LanguagesEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class CategoriesController
{
    const ENDPOINT = "/api/categories";

    // ============================================================
    // GET /api/categories  — full tree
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

        /** @var CategoriesEntity $categoriesEntity */
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);

        $tree   = $categoriesEntity->getCategoriesTree();
        $result = $apiHelper->convertCategoriesTree($tree);

        $response = $apiHelper->returnSuccess($response, $result, "Categories tree");
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/categories/{id}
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
            return $apiHelper->returnError($response, 400, "Category ID is required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var CategoriesEntity $categoriesEntity */
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);

        $c = $categoriesEntity->findOne(['id' => $id]);
        if (!$c) {
            return $apiHelper->returnError($response, 404, "Category not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatCategory($c, $apiHelper),
            "Category retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // POST /api/categories/create
    // ============================================================
    public function create(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages,
        Config $config
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/create", 'POST');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("categories") &&
            !$apiHelper->authorizeManagerBasicAuth("categories")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        $data = $apiHelper->getPostData();

        if ($error = $apiHelper->validateRequired($data, ['name'])) {
            return $apiHelper->returnError($response, 400, $error);
        }

        /** @var CategoriesEntity $categoriesEntity */
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);

        /** @var LanguagesEntity $languagesEntity */
        $languagesEntity = $entityFactory->get(LanguagesEntity::class);

        $requestLangId  = $apiHelper->getLangId();
        $originalLangId = $languages->getLangId();
        $languages->setLangId($requestLangId);

        $category                  = new \stdClass();
        $category->name            = $data['name'];
        $category->name_h1         = $data['name_h1'] ?? $category->name;
        $category->annotation      = $data['annotation'] ?? '';
        $category->description     = $data['description'] ?? '';
        $category->meta_title      = $data['meta_title'] ?? $category->name;
        $category->meta_keywords   = $data['meta_keywords'] ?? '';
        $category->meta_description = $data['meta_description'] ?? '';
        $category->url             = trim($data['url'] ?? '');
        $category->parent_id       = !empty($data['parent_id']) ? (int)$data['parent_id'] : 0;
        $category->visible         = isset($data['visible']) ? (int)$data['visible'] : 1;
        $category->position        = isset($data['position']) ? (int)$data['position'] : 0;

        if ($filename = $apiHelper->uploadImage('image', $config->original_categories_dir)) {
            $category->image = $filename;
        } elseif (!empty($data['image_base64'])) {
            if ($filename = $apiHelper->uploadImageBase64($data['image_base64'], $config->original_categories_dir)) {
                $category->image = $filename;
            }
        }

        $categoryId = $categoriesEntity->add($category);
        if (!$categoryId) {
            $languages->setLangId($originalLangId);
            return $apiHelper->returnError($response, 500, "Failed to create category");
        }

        // Propagate translatable fields to all other languages
        $langFields = [
            'name'             => $category->name,
            'name_h1'          => $category->name_h1,
            'annotation'       => $category->annotation,
            'description'      => $category->description,
            'meta_title'       => $category->meta_title,
            'meta_keywords'    => $category->meta_keywords,
            'meta_description' => $category->meta_description,
        ];

        foreach ($languagesEntity->find() as $language) {
            if ((int)$language->id === (int)$requestLangId) {
                continue;
            }
            $languages->setLangId((int)$language->id);
            $categoriesEntity->update($categoryId, $langFields);
        }

        $languages->setLangId($requestLangId);
        $created = $categoriesEntity->findOne(['id' => $categoryId]);
        $languages->setLangId($originalLangId);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatCategory($created, $apiHelper),
            "Category created successfully",
            201
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 201, $start);
        return $response;
    }

    // ============================================================
    // PUT /api/categories/update/{id}
    // ============================================================
    public function update(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages,
        Config $config
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/update/{$id}", 'PUT');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("categories") &&
            !$apiHelper->authorizeManagerBasicAuth("categories")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Category ID required");
        }

        /** @var CategoriesEntity $categoriesEntity */
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        if (!$categoriesEntity->findOne(['id' => $id])) {
            return $apiHelper->returnError($response, 404, "Category not found");
        }

        $data = $apiHelper->getJsonBody() ?? [];
        if (empty($data)) {
            return $apiHelper->returnError($response, 400, "No update data provided");
        }

        $update = $apiHelper->sanitizeData($data, [
            'name', 'name_h1', 'annotation', 'description',
            'meta_title', 'meta_keywords', 'meta_description',
            'url', 'parent_id', 'visible', 'position',
        ]);

        if (isset($data['delete_image']) && $data['delete_image']) {
            $apiHelper->deleteImage($id, 'image', CategoriesEntity::class, $config->original_categories_dir, $config->resized_categories_dir);
            $update['image'] = '';
        } elseif (!empty($data['image_base64'])) {
            if ($filename = $apiHelper->uploadImageBase64($data['image_base64'], $config->original_categories_dir)) {
                $apiHelper->deleteImage($id, 'image', CategoriesEntity::class, $config->original_categories_dir, $config->resized_categories_dir);
                $update['image'] = $filename;
            }
        } elseif ($filename = $apiHelper->uploadImage('image', $config->original_categories_dir)) {
            $apiHelper->deleteImage($id, 'image', CategoriesEntity::class, $config->original_categories_dir, $config->resized_categories_dir);
            $update['image'] = $filename;
        }

        if (empty($update)) {
            return $apiHelper->returnError($response, 400, "No valid fields to update");
        }

        $categoriesEntity->update($id, $update);

        $updated = $categoriesEntity->findOne(['id' => $id]);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatCategory($updated, $apiHelper),
            "Category updated"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // DELETE /api/categories/delete/{id}
    // ============================================================
    public function delete(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/delete/{$id}", 'DELETE');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("categories") &&
            !$apiHelper->authorizeManagerBasicAuth("categories")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Category ID required");
        }

        /** @var CategoriesEntity $categoriesEntity */
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);

        if (!$categoriesEntity->findOne(['id' => $id])) {
            return $apiHelper->returnError($response, 404, "Category not found");
        }

        $categoriesEntity->delete($id);

        $response = $apiHelper->returnSuccess(
            $response,
            ['deleted_id' => $id],
            "Category deleted"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // Format category output
    // ============================================================
    private function formatCategory($c, RestApiHelper $apiHelper): array
    {
        return [
            'id'              => (int)$c->id,
            'name'            => $c->name,
            'name_h1'         => $c->name_h1 ?? $c->name,
            'url'             => $c->url,
            'parent_id'       => $c->parent_id ? (int)$c->parent_id : null,
            'visible'         => (bool)$c->visible,
            'position'        => (int)($c->position ?? 0),
            'image'           => $c->image ? $apiHelper->fullImageUrl($c->image, 'categories') : null,
            'annotation'      => $c->annotation ?? '',
            'description'     => $c->description ?? '',
            'meta_title'      => $c->meta_title ?? '',
            'meta_keywords'   => $c->meta_keywords ?? '',
            'meta_description' => $c->meta_description ?? '',
        ];
    }
}
