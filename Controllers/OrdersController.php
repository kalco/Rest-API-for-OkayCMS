<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Core\Money;
use Okay\Entities\OrdersEntity;
use Okay\Entities\PurchasesEntity;
use Okay\Entities\OrderStatusEntity;
use Okay\Entities\DeliveriesEntity;
use Okay\Entities\PaymentsEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class OrdersController
{
    const ENDPOINT = "/api/orders";

    // ============================================================
    // GET /api/orders
    // ============================================================
    public function index(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages,
        Money $money
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT, 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("orders") &&
            !$apiHelper->authorizeManagerBasicAuth("orders")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));

        $filter = ['page' => $page, 'limit' => $limit];

        if (!empty($_GET['status_id']))    $filter['status_id']    = (int)$_GET['status_id'];
        if (!empty($_GET['user_id']))      $filter['user_id']      = (int)$_GET['user_id'];
        if (!empty($_GET['paid']))         $filter['paid']         = (int)$_GET['paid'];
        if (!empty($_GET['closed']))       $filter['closed']       = (int)$_GET['closed'];
        if (!empty($_GET['from_date']))    $filter['from_date']    = $_GET['from_date'];
        if (!empty($_GET['to_date']))      $filter['to_date']      = $_GET['to_date'];
        if (!empty($_GET['keyword']))      $filter['keyword']      = trim($_GET['keyword']);

        $sortMap = [
            'newest'    => 'o.id DESC',
            'oldest'    => 'o.id ASC',
            'total_asc' => 'o.total_price ASC',
            'total_desc'=> 'o.total_price DESC',
        ];
        $sort = $_GET['sort'] ?? 'newest';
        $filter['sort'] = $sortMap[$sort] ?? $sortMap['newest'];

        $orders = $ordersEntity->find($filter);
        $total  = $ordersEntity->count($filter);

        $result = [];
        foreach ($orders as $o) {
            $result[] = $this->formatOrder($o, $apiHelper, $entityFactory, $money, false);
        }

        $response = $apiHelper->returnPaginated($response, $result, $total, $page, $limit);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/orders/{id}
    // ============================================================
    public function show(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory,
        Languages $languages,
        Money $money
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/{$id}", 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("orders") &&
            !$apiHelper->authorizeManagerBasicAuth("orders")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Order ID is required");
        }

        $langId = $apiHelper->getLangId();
        $languages->setLangId($langId);

        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);

        $order = $ordersEntity->get((int)$id);
        if (!$order) {
            return $apiHelper->returnError($response, 404, "Order not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatOrder($order, $apiHelper, $entityFactory, $money, true),
            "Order retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // PUT /api/orders/update/{id}
    // ============================================================
    public function update(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/update/{$id}", 'PUT');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("orders") &&
            !$apiHelper->authorizeManagerBasicAuth("orders")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "Order ID required");
        }

        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);

        if (!$ordersEntity->get((int)$id)) {
            return $apiHelper->returnError($response, 404, "Order not found");
        }

        $data = $apiHelper->getJsonBody() ?? [];
        if (empty($data)) {
            return $apiHelper->returnError($response, 400, "No update data provided");
        }

        $update = $apiHelper->sanitizeData($data, [
            'status_id', 'note', 'paid', 'closed',
            'name', 'last_name', 'phone', 'email', 'comment',
            'delivery_id', 'delivery_price', 'payment_method_id',
        ]);

        if (empty($update)) {
            return $apiHelper->returnError($response, 400, "No valid fields to update");
        }

        $ordersEntity->update((int)$id, $update);

        $updated = $ordersEntity->get((int)$id);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatOrder($updated, $apiHelper, $entityFactory, null, false),
            "Order updated"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // Format order output
    // ============================================================
    private function formatOrder($order, RestApiHelper $apiHelper, EntityFactory $entityFactory, ?Money $money, bool $detailed = false): array
    {
        /** @var OrderStatusEntity $orderStatusEntity */
        $orderStatusEntity = $entityFactory->get(OrderStatusEntity::class);
        $statusName = null;
        if (!empty($order->status_id)) {
            $status = $orderStatusEntity->findOne(['id' => (int)$order->status_id]);
            $statusName = $status ? $status->name : null;
        }

        $data = [
            'id'            => (int)$order->id,
            'date'          => $order->date,
            'url'           => $order->url,
            'status'        => [
                'id'   => (int)($order->status_id ?? 0),
                'name' => $statusName,
            ],
            'paid'          => (bool)$order->paid,
            'payment_date'  => $order->payment_date,
            'closed'        => (bool)$order->closed,
            'customer'      => [
                'name'      => $order->name,
                'last_name' => $order->last_name,
                'phone'     => $order->phone,
                'email'     => $order->email,
                'user_id'   => $order->user_id ? (int)$order->user_id : null,
            ],
            'delivery'      => [
                'id'    => $order->delivery_id ? (int)$order->delivery_id : null,
                'price' => $money ? $money->convert($order->delivery_price) : (float)($order->delivery_price ?? 0),
            ],
            'payment_method_id' => $order->payment_method_id ? (int)$order->payment_method_id : null,
            'total_price'       => $money ? $money->convert($order->total_price) : (float)($order->total_price ?? 0),
            'undiscounted_total_price' => $money ? $money->convert($order->undiscounted_total_price) : (float)($order->undiscounted_total_price ?? 0),
            'comment'       => $order->comment ?? '',
            'note'          => $order->note ?? '',
        ];

        if ($detailed) {
            /** @var PurchasesEntity $purchasesEntity */
            $purchasesEntity = $entityFactory->get(PurchasesEntity::class);
            $items = $purchasesEntity->find(['order_id' => $order->id]);

            $data['items'] = array_map(function ($item) use ($money) {
                return [
                    'id'         => (int)$item->id,
                    'product_id' => (int)($item->product_id ?? 0),
                    'variant_id' => (int)($item->variant_id ?? 0),
                    'name'       => $item->product_name ?? '',
                    'variant'    => $item->variant_name ?? '',
                    'sku'        => $item->sku ?? '',
                    'quantity'   => (int)($item->amount ?? 1),
                    'price'      => $money ? $money->convert($item->price) : (float)($item->price ?? 0),
                    'total'      => $money ? $money->convert($item->price * ($item->amount ?? 1)) : (float)(($item->price ?? 0) * ($item->amount ?? 1)),
                ];
            }, $items);
        }

        return $data;
    }
}
