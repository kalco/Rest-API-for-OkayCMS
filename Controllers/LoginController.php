<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Core\Managers;
use Okay\Entities\ManagersEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class LoginController
{
    const ENDPOINT_LOGIN = "/api/manager/login";
    const ENDPOINT_LOGOUT = "/api/manager/logout";
    const ENDPOINT_REFRESH = "/api/manager/refresh";
    const ENDPOINT_PROFILE = "/api/manager/profile";
    const ENDPOINT_REGISTER = "/api/manager/register";

    /**
     * POST /api/manager/login
     * Body: { "username": "admin", "password": "xxx" }
     */
    public function login(
        Response $response,
        Managers $managersCore,
        EntityFactory $entityFactory,
        RestApiHelper $apiHelper
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key");
        }

        $raw  = file_get_contents("php://input");
        $data = json_decode($raw, true) ?: [];

        $username = trim($data['username'] ?? "");
        $password = trim($data['password'] ?? "");

        if ($username === "" || $password === "") {
            return $apiHelper->returnError($response, 400, "Missing username or password.");
        }

        /** @var ManagersEntity $managersEntity */
        $managersEntity = $entityFactory->get(ManagersEntity::class);

        $manager = $managersEntity->findOne(['login' => $username]);
        if (!$manager) {
            return $apiHelper->returnError($response, 401, "Invalid credentials.");
        }

        if (!$managersCore->checkPassword($password, $manager->password)) {
            return $apiHelper->returnError($response, 401, "Invalid credentials.");
        }

        // Create token valid for 24h
        $ttlSeconds = 86400;
        $token      = $apiHelper->createManagerToken($manager, $ttlSeconds);

        $bodyArr = [
            "success"       => true,
            "manager_id"    => (int)$manager->id,
            "username"      => $manager->login,
            "permissions"   => $manager->permissions,
            "token"         => $token,
            "expires_in"    => $ttlSeconds,
        ];

        $body = json_encode($bodyArr, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $response->setStatusCode(200);
        $response->setContentType(RESPONSE_JSON);
        $response->setContent($body);

        $apiHelper->logRequest(
            null,
            self::ENDPOINT_LOGIN,
            "POST",
            200,
            $body,
            microtime(true) - $start
        );

        return $response;
    }

    /**
     * POST /api/manager/logout
     * Header: X-Manager-Auth: <token>
     */
    public function logout(
        Response $response,
        RestApiHelper $apiHelper
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key");
        }

        $token = $_SERVER['HTTP_X_MANAGER_AUTH'] ?? null;
        if (!$token) {
            return $apiHelper->returnError($response, 401, "Missing X-Manager-Auth header.");
        }

        // Get manager by token (also checks expiry / revoked)
        $manager = $apiHelper->getManagerByToken($token);
        if (!$manager) {
            return $apiHelper->returnError($response, 401, "Invalid or expired token.");
        }

        // Revoke token
        $apiHelper->revokeManagerToken($token);

        $bodyResponse = $apiHelper->returnSuccess(
            $response,
            ["message" => "Logged out successfully"],
            "Logged out successfully"
        );

        $apiHelper->logRequest(
            null,
            self::ENDPOINT_LOGOUT,
            "POST",
            200,
            $apiHelper->getResponseContentString($bodyResponse),
            microtime(true) - $start
        );

        return $bodyResponse;
    }

    /**
     * POST /api/manager/refresh
     * Header: X-Manager-Auth: <current_token>
     * Returns new token, revokes old one.
     */
    public function refresh(
        Response $response,
        RestApiHelper $apiHelper
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key");
        }

        $oldToken = $_SERVER['HTTP_X_MANAGER_AUTH'] ?? null;
        if (!$oldToken) {
            return $apiHelper->returnError($response, 401, "Missing X-Manager-Auth header.");
        }

        $manager = $apiHelper->getManagerByToken($oldToken);
        if (!$manager) {
            return $apiHelper->returnError($response, 401, "Invalid or expired token.");
        }

        // Revoke old token
        $apiHelper->revokeManagerToken($oldToken);

        // Create new token with fresh 24h TTL
        $ttlSeconds = 86400;
        $newToken   = $apiHelper->createManagerToken($manager, $ttlSeconds);

        $data = [
            "success"        => true,
            "manager_id"     => (int)$manager->id,
            "username"       => $manager->login,
            "token"          => $newToken,
            "expires_in"     => $ttlSeconds,
        ];

        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $response->setStatusCode(200);
        $response->setContentType(RESPONSE_JSON);
        $response->setContent($body);

        $apiHelper->logRequest(
            null,
            self::ENDPOINT_REFRESH,
            "POST",
            200,
            $body,
            microtime(true) - $start
        );

        return $response;
    }

    /**
     * GET /api/manager/profile
     * Header: X-Manager-Auth: <token>
     */
    public function profile(
        Response $response,
        RestApiHelper $apiHelper
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key");
        }

        $token = $_SERVER['HTTP_X_MANAGER_AUTH'] ?? null;
        if (!$token) {
            return $apiHelper->returnError($response, 401, "Missing X-Manager-Auth header.");
        }

        $manager = $apiHelper->getManagerByToken($token);
        if (!$manager) {
            return $apiHelper->returnError($response, 401, "Invalid or expired token.");
        }

        $data = [
            "id"          => (int)$manager->id,
            "login"       => $manager->login,
            "email"       => $manager->email,
            "permissions" => $manager->permissions,
            "last_activity" => $manager->last_activity,
        ];

        $resp = $apiHelper->returnSuccess(
            $response,
            $data,
            "Manager profile"
        );

        $apiHelper->logRequest(
            null,
            self::ENDPOINT_PROFILE,
            "GET",
            200,
            $apiHelper->getResponseContentString($resp),
            microtime(true) - $start
        );

        return $resp;
    }

    /**
     * POST /api/manager/register
     * Header:
     *   Authorization: Bearer <API_KEY>
     *   X-Manager-Auth: <manager_token>   // must have "managers" permission
     *
     * Body (JSON):
     *   {
     *     "login": "newmanager",
     *     "password": "secret",
     *     "email": "mail@example.com",
     *     "permissions": ["products","categories","brands"] // or null for full
     *     "lang": "en" // optional, default 'en'
     *   }
     */
    public function register(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized: Invalid or missing API key");
        }

        $managerWithPerm = $apiHelper->authorizeManagerIfNeeded("managers");
        if (!$managerWithPerm && !$apiHelper->authorizeManagerBasicAuth("managers")) {
            return $apiHelper->returnError($response, 403, "You do not have permission to create managers.");
        }

        $data = $apiHelper->getJsonBody() ?? [];

        $error = $apiHelper->validateRequired($data, ['login', 'password']);
        if ($error) {
            return $apiHelper->returnError($response, 400, $error);
        }

        /** @var ManagersEntity $managersEntity */
        $managersEntity = $entityFactory->get(ManagersEntity::class);

        $existing = $managersEntity->findOne(['login' => $data['login']]);
        if ($existing) {
            return $apiHelper->returnError($response, 409, "Manager with this login already exists.");
        }

        $existingEmail = $managersEntity->findOne(['email' => $data['email']]);
        if ($existingEmail) {
            return $apiHelper->returnError($response, 409, "Manager with this email already exists.");
        }

        $newManagerData = [
            'login'       => $data['login'],
            'password'    => $data['password'],
            'email'       => $data['email'] ?? null,
            'permissions' => isset($data['permissions']) && is_array($data['permissions'])
                ? $data['permissions']
                : null,
            'lang'  => $data['lang'] ?? 'en',
        ];

        $newId = $managersEntity->add($newManagerData);

        $created = $managersEntity->get($newId);

        $resp = $apiHelper->returnSuccess(
            $response,
            [
                'id'          => (int)$created->id,
                'login'       => $created->login,
                'email'       => $created->email,
                'permissions' => $created->permissions,
            ],
            "Manager created successfully",
            201
        );

        $apiHelper->logRequest(
            $key,
            self::ENDPOINT_REGISTER,
            "POST",
            201,
            $apiHelper->getResponseContentString($resp),
            microtime(true) - $start
        );

        return $resp;
    }
}
