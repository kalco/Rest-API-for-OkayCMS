<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Core\Config;
use Okay\Entities\BrandsEntity;
use Okay\Entities\LanguagesEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class BrandsController
{
    const ENDPOINT = "/api/brands";

    // ============================================================
    // GET /api/brands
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
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key.");
        }

        if (!$apiHelper->checkRateLimit($key)) {
            return $apiHelper->returnError($response, 429, "Rate limit exceeded");
        }

        /** @var BrandsEntity $brandsEntity */
        $brandsEntity = $entityFactory->get(BrandsEntity::class);

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        $filter = $apiHelper->buildFilters(['visible' => 1]);
        $filter['lang_id'] = $langId;

        if ($selected = $apiHelper->getFilterArray('selected')) {
            $filter['selected_brands'] = $selected;
        }

        if ($productVisible = $apiHelper->getFilterValue('product_visible')) {
            $filter['product_visible'] = (int)$productVisible;
        }

        $sortMap = [
            "name_asc"  => "b.name ASC",
            "name_desc" => "b.name DESC",
            "newest"    => "b.id DESC",
            "position"  => "b.position ASC",
        ];

        $sort = $apiHelper->getFilterValue('sort', 'position');
        $filter['sort'] = $sortMap[$sort] ?? $sortMap['position'];

        $brands = $brandsEntity->find($filter);
        $total  = $brandsEntity->count($filter);

        $out = [];
        foreach ($brands as $b) {
            $out[] = $this->formatBrand($b, $apiHelper, true);
        }

        $response = $apiHelper->returnPaginated(
            $response,
            $out,
            $total,
            $filter['page'],
            $filter['limit']
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/brands/{id}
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
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key.");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Brand ID is required");
        }

        /** @var BrandsEntity $brandsEntity */
        $brandsEntity = $entityFactory->get(BrandsEntity::class);

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        $brand = $brandsEntity->findOne(['id' => $id, 'lang_id' => $langId]);
        if (!$brand) {
            return $apiHelper->returnError($response, 404, "Brand not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatBrand($brand, $apiHelper, true),
            "Brand retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // POST /api/brands/create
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
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid API key");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("brands") &&
            !$apiHelper->authorizeManagerBasicAuth("brands")) {
            return $apiHelper->returnError(
                $response,
                403,
                "Manager authentication required",
                ['hint' => 'Use X-Manager-Auth header or HTTP Basic Auth']
            );
        }

        $data = $apiHelper->getPostData();

        if ($error = $apiHelper->validateRequired($data, ['name'])) {
            return $apiHelper->returnError($response, 400, $error);
        }

        /** @var BrandsEntity $brandsEntity */
        $brandsEntity = $entityFactory->get(BrandsEntity::class);

        /** @var LanguagesEntity $languagesEntity */
        $languagesEntity = $entityFactory->get(LanguagesEntity::class);

        $requestLangId  = $apiHelper->getLangId();
        $originalLangId = $languages->getLangId();
        $languages->setLangId($requestLangId);

        $brand                  = new \stdClass();
        $brand->name            = $data['name'] ?? '';
        $brand->name_h1         = $data['name_h1'] ?? $brand->name;
        $brand->annotation      = $data['annotation'] ?? '';
        $brand->description     = $data['description'] ?? '';
        $brand->visible         = isset($data['visible']) ? (int)$data['visible'] : 1;
        $brand->url             = trim($data['url'] ?? '');
        $brand->meta_title      = $data['meta_title'] ?? $brand->name;
        $brand->meta_keywords   = $data['meta_keywords'] ?? $brand->name;
        $brand->meta_description = $data['meta_description'] ?? $brand->annotation;
        $brand->position        = isset($data['position']) ? (int)$data['position'] : 0;

        if ($filename = $apiHelper->uploadImage('image', $config->original_brands_dir)) {
            $brand->image = $filename;
        } elseif (!empty($data['image_base64'])) {
            if ($filename = $apiHelper->uploadImageBase64($data['image_base64'], $config->original_brands_dir)) {
                $brand->image = $filename;
            }
        }

        $brandId = $brandsEntity->add($brand);
        if (!$brandId) {
            $languages->setLangId($originalLangId);
            return $apiHelper->returnError($response, 500, "Failed to create brand");
        }

        // Propagate translatable fields to all other languages
        $langFields = [
            'name'             => $brand->name,
            'name_h1'          => $brand->name_h1,
            'annotation'       => $brand->annotation,
            'description'      => $brand->description,
            'meta_title'       => $brand->meta_title,
            'meta_keywords'    => $brand->meta_keywords,
            'meta_description' => $brand->meta_description,
        ];

        foreach ($languagesEntity->find() as $language) {
            if ((int)$language->id === (int)$requestLangId) {
                continue;
            }
            $languages->setLangId((int)$language->id);
            $brandsEntity->update($brandId, $langFields);
        }

        $languages->setLangId($requestLangId);
        $brandRow = $brandsEntity->findOne(['id' => $brandId]);
        $languages->setLangId($originalLangId);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatBrand($brandRow, $apiHelper, true),
            "Brand created successfully",
            201
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 201, $start);
        return $response;
    }

    // ============================================================
    // PUT /api/brands/update/{id}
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
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid API key");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("brands") &&
            !$apiHelper->authorizeManagerBasicAuth("brands")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Brand ID required");
        }

        /** @var BrandsEntity $brandsEntity */
        $brandsEntity = $entityFactory->get(BrandsEntity::class);

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        $brand = $brandsEntity->findOne(['id' => $id]);
        if (!$brand) {
            return $apiHelper->returnError($response, 404, "Brand not found");
        }

        $data = $apiHelper->getJsonBody() ?? [];
        if (empty($data)) {
            return $apiHelper->returnError($response, 400, "No update data provided");
        }

        $update = $apiHelper->sanitizeData($data, [
            'name', 'name_h1', 'annotation', 'description',
            'meta_title', 'meta_keywords', 'meta_description',
            'url', 'visible', 'position',
        ]);

        if (isset($data['delete_image']) && $data['delete_image']) {
            $apiHelper->deleteImage($id, 'image', BrandsEntity::class, $config->original_brands_dir, $config->resized_brands_dir);
            $update['image'] = '';
        } elseif (!empty($data['image_base64'])) {
            if ($filename = $apiHelper->uploadImageBase64($data['image_base64'], $config->original_brands_dir)) {
                $apiHelper->deleteImage($id, 'image', BrandsEntity::class, $config->original_brands_dir, $config->resized_brands_dir);
                $update['image'] = $filename;
            }
        } elseif ($filename = $apiHelper->uploadImage('image', $config->original_brands_dir)) {
            $apiHelper->deleteImage($id, 'image', BrandsEntity::class, $config->original_brands_dir, $config->resized_brands_dir);
            $update['image'] = $filename;
        }

        if (empty($update)) {
            return $apiHelper->returnError($response, 400, "No valid fields to update");
        }

        $brandsEntity->update($id, $update);

        $updated = $brandsEntity->findOne(['id' => $id]);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatBrand($updated, $apiHelper, true),
            "Brand updated"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // DELETE /api/brands/delete/{id}
    // ============================================================
    public function delete(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Config $config
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/delete/{$id}", 'DELETE');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid API key");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("brands") &&
            !$apiHelper->authorizeManagerBasicAuth("brands")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Brand ID required");
        }

        /** @var BrandsEntity $brandsEntity */
        $brandsEntity = $entityFactory->get(BrandsEntity::class);

        if (!$brandsEntity->findOne(['id' => $id])) {
            return $apiHelper->returnError($response, 404, "Brand not found");
        }

        $apiHelper->deleteImage($id, 'image', BrandsEntity::class, $config->original_brands_dir, $config->resized_brands_dir);

        $brandsEntity->delete($id);

        $response = $apiHelper->returnSuccess(
            $response,
            ['deleted_id' => $id],
            "Brand deleted"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // Format brand output
    // ============================================================
    private function formatBrand($brand, RestApiHelper $apiHelper, bool $detailed = false): array
    {
        $data = [
            'id'       => (int)$brand->id,
            'name'     => $brand->name,
            'url'      => $brand->url,
            'visible'  => (bool)$brand->visible,
            'position' => (int)($brand->position ?? 0),
            'image'    => $brand->image ? $apiHelper->fullImageUrl($brand->image, 'brands') : null,
        ];

        if (!empty($brand->annotation)) {
            $data['annotation'] = $brand->annotation;
        }

        if ($detailed) {
            $data['name_h1']          = $brand->name_h1 ?? $brand->name;
            $data['description']      = $brand->description ?? '';
            $data['meta_title']       = $brand->meta_title ?? '';
            $data['meta_keywords']    = $brand->meta_keywords ?? '';
            $data['meta_description'] = $brand->meta_description ?? '';

            if ($brand->image) {
                $data['images'] = [
                    'original'  => $apiHelper->fullImageUrl($brand->image, 'brands'),
                    'large'     => $apiHelper->resizedImageUrl($brand->image, 800, 800, 'brands'),
                    'medium'    => $apiHelper->resizedImageUrl($brand->image, 400, 400, 'brands'),
                    'thumbnail' => $apiHelper->resizedImageUrl($brand->image, 200, 200, 'brands'),
                ];
            }
        }

        return $data;
    }
}
