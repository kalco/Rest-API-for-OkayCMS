<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Entities\UsersEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class UsersController
{
    const ENDPOINT = "/api/users";

    // ============================================================
    // GET /api/users
    // ============================================================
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

        if (!$apiHelper->authorizeManagerIfNeeded("users") &&
            !$apiHelper->authorizeManagerBasicAuth("users")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        /** @var UsersEntity $usersEntity */
        $usersEntity = $entityFactory->get(UsersEntity::class);

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));

        $filter = ['page' => $page, 'limit' => $limit];

        if (!empty($_GET['keyword']))  $filter['keyword']  = trim($_GET['keyword']);
        if (!empty($_GET['group_id'])) $filter['group_id'] = (int)$_GET['group_id'];

        $sortMap = [
            'newest'     => 'u.id DESC',
            'oldest'     => 'u.id ASC',
            'name_asc'   => 'u.name ASC',
            'name_desc'  => 'u.name DESC',
            'email_asc'  => 'u.email ASC',
        ];
        $sort = $_GET['sort'] ?? 'newest';
        $filter['sort'] = $sortMap[$sort] ?? $sortMap['newest'];

        $users = $usersEntity->find($filter);
        $total = $usersEntity->count($filter);

        $result = array_map(fn($u) => $this->formatUser($u), $users);

        $response = $apiHelper->returnPaginated($response, $result, $total, $page, $limit);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // GET /api/users/{id}
    // ============================================================
    public function show(
        $id,
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/{$id}", 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("users") &&
            !$apiHelper->authorizeManagerBasicAuth("users")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "User ID is required");
        }

        /** @var UsersEntity $usersEntity */
        $usersEntity = $entityFactory->get(UsersEntity::class);

        $user = $usersEntity->get((int)$id);
        if (!$user) {
            return $apiHelper->returnError($response, 404, "User not found");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatUser($user),
            "User retrieved successfully"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // POST /api/users/create
    // ============================================================
    public function create(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/create", 'POST');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("users") &&
            !$apiHelper->authorizeManagerBasicAuth("users")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        $data = $apiHelper->getPostData();

        if ($error = $apiHelper->validateRequired($data, ['email', 'password'])) {
            return $apiHelper->returnError($response, 400, $error);
        }

        /** @var UsersEntity $usersEntity */
        $usersEntity = $entityFactory->get(UsersEntity::class);

        $existing = $usersEntity->findOne(['email' => $data['email']]);
        if ($existing) {
            return $apiHelper->returnError($response, 409, "A user with this email already exists");
        }

        $user            = new \stdClass();
        $user->email     = $data['email'];
        $user->password  = $data['password'];
        $user->name      = $data['name'] ?? '';
        $user->last_name = $data['last_name'] ?? '';
        $user->phone     = $data['phone'] ?? '';
        if (!empty($data['group_id'])) {
            $user->group_id = (int)$data['group_id'];
        }

        $userId = $usersEntity->add($user);
        if (!$userId) {
            return $apiHelper->returnError($response, 500, "Failed to create user");
        }

        $created = $usersEntity->get((int)$userId);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatUser($created),
            "User created successfully",
            201
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 201, $start);
        return $response;
    }

    // ============================================================
    // PUT /api/users/update/{id}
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

        if (!$apiHelper->authorizeManagerIfNeeded("users") &&
            !$apiHelper->authorizeManagerBasicAuth("users")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "User ID required");
        }

        /** @var UsersEntity $usersEntity */
        $usersEntity = $entityFactory->get(UsersEntity::class);

        if (!$usersEntity->get((int)$id)) {
            return $apiHelper->returnError($response, 404, "User not found");
        }

        $data = $apiHelper->getJsonBody() ?? [];
        if (empty($data)) {
            return $apiHelper->returnError($response, 400, "No update data provided");
        }

        $update = $apiHelper->sanitizeData($data, [
            'name', 'last_name', 'phone', 'email',
            'group_id', 'password',
            'preferred_delivery_id', 'preferred_payment_method_id',
        ]);

        if (empty($update)) {
            return $apiHelper->returnError($response, 400, "No valid fields to update");
        }

        $usersEntity->update((int)$id, $update);

        $updated = $usersEntity->get((int)$id);

        $response = $apiHelper->returnSuccess(
            $response,
            $this->formatUser($updated),
            "User updated"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // DELETE /api/users/delete/{id}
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

        if (!$apiHelper->authorizeManagerIfNeeded("users") &&
            !$apiHelper->authorizeManagerBasicAuth("users")) {
            return $apiHelper->returnError($response, 403, "Manager permission denied");
        }

        if (!$id) {
            return $apiHelper->returnError($response, 400, "User ID required");
        }

        /** @var UsersEntity $usersEntity */
        $usersEntity = $entityFactory->get(UsersEntity::class);

        if (!$usersEntity->get((int)$id)) {
            return $apiHelper->returnError($response, 404, "User not found");
        }

        $usersEntity->delete((int)$id);

        $response = $apiHelper->returnSuccess(
            $response,
            ['deleted_id' => $id],
            "User deleted"
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // Format user output (never expose password/remind fields)
    // ============================================================
    private function formatUser($user): array
    {
        return [
            'id'        => (int)$user->id,
            'email'     => $user->email,
            'name'      => $user->name ?? '',
            'last_name' => $user->last_name ?? '',
            'phone'     => $user->phone ?? '',
            'created'   => $user->created ?? null,
            'group'     => [
                'id'       => $user->group_id ? (int)$user->group_id : null,
                'name'     => $user->group_name ?? null,
                'discount' => isset($user->discount) ? (float)$user->discount : null,
            ],
            'preferred_delivery_id'       => $user->preferred_delivery_id ? (int)$user->preferred_delivery_id : null,
            'preferred_payment_method_id' => $user->preferred_payment_method_id ? (int)$user->preferred_payment_method_id : null,
        ];
    }
}
