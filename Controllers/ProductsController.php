<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\Request;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Core\Money;
use Okay\Core\Config;
use Okay\Entities\ProductsEntity;
use Okay\Entities\VariantsEntity;
use Okay\Entities\ImagesEntity;
use Okay\Entities\BrandsEntity;
use Okay\Entities\CategoriesEntity;
use Okay\Entities\CommentsEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class ProductsController
{
    const ENDPOINT = '/api/products';

    // ============================================================
    // GET /api/products
    // ============================================================
    public function index(
        Response $response,
        Request $request,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages,
        Money $money,
        Config $config
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT, 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized (invalid or inactive API key)");
        }

        if (!$apiHelper->checkRateLimit($key)) {
            return $apiHelper->returnError($response, 429, "Rate limit exceeded");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $limit   = min(200, max(1, (int)($_GET['limit'] ?? 50)));
        $category = $_GET['category_id'] ?? null;
        $brand    = $_GET['brand_id'] ?? null;
        $search   = $_GET['search'] ?? null;
        $inStock  = isset($_GET['in_stock']) ? (bool)$_GET['in_stock'] : null;
        $minPrice = isset($_GET['price_min']) ? (float)$_GET['price_min'] : null;
        $maxPrice = isset($_GET['price_max']) ? (float)$_GET['price_max'] : null;
        $sort     = $_GET['sort'] ?? 'newest';

        $sortMap = [
            'price_asc'  => 'pv.price ASC',
            'price_desc' => 'pv.price DESC',
            'name_asc'   => 'p.name ASC',
            'name_desc'  => 'p.name DESC',
            'newest'     => 'p.id DESC',
            'position'   => 'p.position ASC',
        ];

        /** @var ProductsEntity $productsEntity */
        $productsEntity   = $entityFactory->get(ProductsEntity::class);
        $variantsEntity   = $entityFactory->get(VariantsEntity::class);
        $imagesEntity     = $entityFactory->get(ImagesEntity::class);
        $brandsEntity     = $entityFactory->get(BrandsEntity::class);
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);
        $commentsEntity   = $entityFactory->get(CommentsEntity::class);

        $filter = [
            'visible' => 1,
            'limit'   => $limit,
            'page'    => $page,
            'sort'    => $sortMap[$sort] ?? $sortMap['newest'],
        ];

        if ($category) $filter['category_id'] = (int)$category;
        if ($brand)    $filter['brand_id']    = (int)$brand;
        if ($search)   $filter['keyword']     = $search;
        if ($inStock)  $filter['in_stock']    = 1;
        if ($minPrice !== null || $maxPrice !== null) {
            $filter['price'] = ['min' => $minPrice, 'max' => $maxPrice];
        }

        $products      = $productsEntity->find($filter);
        $productsCount = $productsEntity->count($filter);

        $result = [];
        foreach ($products as $p) {
            $result[] = $this->formatProduct($p, $apiHelper, $entityFactory, $money, $config, false);
        }

        $response = $apiHelper->returnPaginated($response, $result, $productsCount, $page, $limit);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/products/{id}
    // ============================================================
    public function show(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages,
        Money $money,
        Config $config
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/{$id}", 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Product ID is required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var ProductsEntity $productsEntity */
        $productsEntity = $entityFactory->get(ProductsEntity::class);

        $product = $productsEntity->findOne(['id' => $id]);
        if (!$product) {
            return $apiHelper->returnError($response, 404, "Product not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatProduct($product, $apiHelper, $entityFactory, $money, $config, true),
            "Product retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // POST /api/products/create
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

        if (!$apiHelper->authorizeManagerIfNeeded("products") &&
            !$apiHelper->authorizeManagerBasicAuth("products")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        $data = $apiHelper->getPostData();

        if ($error = $apiHelper->validateRequired($data, ['name'])) {
            return $apiHelper->returnError($response, 400, $error);
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var ProductsEntity $productsEntity */
        $productsEntity   = $entityFactory->get(ProductsEntity::class);
        $variantsEntity   = $entityFactory->get(VariantsEntity::class);
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);

        $product                  = new \stdClass();
        $product->name            = $data['name'];
        $product->annotation      = $data['annotation'] ?? '';
        $product->description     = $data['description'] ?? '';
        $product->meta_title      = $data['meta_title'] ?? $product->name;
        $product->meta_keywords   = $data['meta_keywords'] ?? '';
        $product->meta_description = $data['meta_description'] ?? '';
        $product->url             = trim($data['url'] ?? '');
        $product->brand_id        = !empty($data['brand_id']) ? (int)$data['brand_id'] : null;
        $product->visible         = isset($data['visible']) ? (int)$data['visible'] : 1;
        $product->featured        = isset($data['featured']) ? (int)$data['featured'] : 0;
        $product->position        = isset($data['position']) ? (int)$data['position'] : 0;

        $productId = $productsEntity->add($product);
        if (!$productId) {
            return $apiHelper->returnError($response, 500, "Failed to create product");
        }

        // Assign to categories
        if (!empty($data['category_ids']) && is_array($data['category_ids'])) {
            foreach ($data['category_ids'] as $catId) {
                $categoriesEntity->addProductCategory($productId, (int)$catId);
            }
        }

        // Add variants
        if (!empty($data['variants']) && is_array($data['variants'])) {
            foreach ($data['variants'] as $v) {
                $variant             = new \stdClass();
                $variant->product_id = $productId;
                $variant->sku        = $v['sku'] ?? '';
                $variant->name       = $v['name'] ?? '';
                $variant->price      = (float)($v['price'] ?? 0);
                $variant->compare_price = (float)($v['compare_price'] ?? 0);
                $variant->stock      = isset($v['stock']) ? (int)$v['stock'] : null;
                $variantsEntity->add($variant);
            }
        } else {
            // Create a default empty variant so product is valid
            $variant             = new \stdClass();
            $variant->product_id = $productId;
            $variant->price      = (float)($data['price'] ?? 0);
            $variant->compare_price = (float)($data['compare_price'] ?? 0);
            $variant->stock      = isset($data['stock']) ? (int)$data['stock'] : null;
            $variantsEntity->add($variant);
        }

        $created = $productsEntity->findOne(['id' => $productId]);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatProduct($created, $apiHelper, $entityFactory, null, $config, true),
            "Product created successfully",
            201
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 201, $start);
        return $response;
    }

    // ============================================================
    // PUT /api/products/update/{id}
    // ============================================================
    public function update(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/update/{$id}", 'PUT');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("products") &&
            !$apiHelper->authorizeManagerBasicAuth("products")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Product ID required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var ProductsEntity $productsEntity */
        $productsEntity = $entityFactory->get(ProductsEntity::class);
        $variantsEntity = $entityFactory->get(VariantsEntity::class);

        if (!$productsEntity->findOne(['id' => $id])) {
            return $apiHelper->returnError($response, 404, "Product not found");
        }

        $data = $apiHelper->getJsonBody() ?? [];
        if (empty($data)) {
            return $apiHelper->returnError($response, 400, "No update data provided");
        }

        $update = $apiHelper->sanitizeData($data, [
            'name', 'annotation', 'description', 'meta_title', 'meta_keywords',
            'meta_description', 'url', 'brand_id', 'visible', 'featured', 'position',
        ]);

        if (!empty($update)) {
            $productsEntity->update($id, $update);
        }

        // Update variants if provided
        if (!empty($data['variants']) && is_array($data['variants'])) {
            foreach ($data['variants'] as $v) {
                if (!empty($v['id'])) {
                    $variantUpdate = array_intersect_key($v, array_flip(['sku', 'name', 'price', 'compare_price', 'stock']));
                    if (!empty($variantUpdate)) {
                        $variantsEntity->update((int)$v['id'], $variantUpdate);
                    }
                }
            }
        }

        $updated = $productsEntity->findOne(['id' => $id]);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatProduct($updated, $apiHelper, $entityFactory, null, null, true),
            "Product updated"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // DELETE /api/products/delete/{id}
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

        if (!$apiHelper->authorizeManagerIfNeeded("products") &&
            !$apiHelper->authorizeManagerBasicAuth("products")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Product ID required");
        }

        /** @var ProductsEntity $productsEntity */
        $productsEntity = $entityFactory->get(ProductsEntity::class);

        if (!$productsEntity->findOne(['id' => $id])) {
            return $apiHelper->returnError($response, 404, "Product not found");
        }

        $productsEntity->delete($id);

        $response = $apiHelper->returnSuccess(
            $response,
            ['deleted_id' => $id],
            "Product deleted"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // Format product output
    // ============================================================
    private function formatProduct(
        $product,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        ?Money $money,
        ?Config $config,
        bool $detailed = false
    ): array {
        $variantsEntity   = $entityFactory->get(VariantsEntity::class);
        $imagesEntity     = $entityFactory->get(ImagesEntity::class);
        $categoriesEntity = $entityFactory->get(CategoriesEntity::class);
        $brandsEntity     = $entityFactory->get(BrandsEntity::class);

        $variants = $variantsEntity->find(['product_id' => $product->id]);
        $images   = $imagesEntity->find(['product_id' => $product->id]);
        $cats     = $categoriesEntity->find(['product_id' => $product->id]);

        $brandObj = $product->brand_id ? $brandsEntity->findOne(['id' => $product->brand_id]) : null;

        $gallery = [];
        foreach ($images as $img) {
            $gallery[] = [
                'original'  => $apiHelper->fullImageUrl($img->filename, 'images'),
                'large'     => $apiHelper->resizedImageUrl($img->filename, 800, 800),
                'medium'    => $apiHelper->resizedImageUrl($img->filename, 400, 400),
                'thumbnail' => $apiHelper->resizedImageUrl($img->filename, 200, 200),
            ];
        }

        $data = [
            'id'         => (int)$product->id,
            'name'       => $product->name,
            'url'        => $product->url,
            'visible'    => (bool)$product->visible,
            'featured'   => (bool)$product->featured,
            'created'    => $product->created,
            'brand'      => $brandObj ? ['id' => (int)$brandObj->id, 'name' => $brandObj->name] : null,
            'categories' => array_map(fn($c) => ['id' => (int)$c->id, 'name' => $c->name, 'url' => $c->url], $cats),
            'main_image' => !empty($gallery) ? $gallery[0]['original'] : null,
            'gallery'    => $gallery,
            'features'   => $apiHelper->buildProductFeatures($product->id),
            'variants'   => array_map(function ($v) use ($money) {
                return [
                    'id'            => (int)$v->id,
                    'sku'           => $v->sku,
                    'name'          => $v->name,
                    'price'         => $money ? $money->convert($v->price) : (float)$v->price,
                    'compare_price' => $money ? $money->convert($v->compare_price) : (float)$v->compare_price,
                    'stock'         => $v->stock === null ? null : (int)$v->stock,
                ];
            }, $variants),
        ];

        if ($detailed) {
            $commentsEntity = $entityFactory->get(\Okay\Entities\CommentsEntity::class);
            $reviews = $commentsEntity->find(['object_id' => $product->id, 'type' => 'product', 'approved' => 1]);

            $data['annotation']       = $product->annotation ?? '';
            $data['description']      = $product->description ?? '';
            $data['meta_title']       = $product->meta_title ?? '';
            $data['meta_keywords']    = $product->meta_keywords ?? '';
            $data['meta_description'] = $product->meta_description ?? '';
            $data['rating']           = (float)($product->rating ?? 0);
            $data['votes']            = (int)($product->votes ?? 0);
            $data['reviews']          = array_map(fn($r) => [
                'id'      => (int)$r->id,
                'name'    => $r->name,
                'rating'  => $r->rating,
                'comment' => $r->text,
                'date'    => $r->date,
            ], $reviews);
        }

        return $data;
    }
}
