<?php

namespace Okay\Modules\RokaStudio\RestApi\Helpers;

use Okay\Core\EntityFactory;
use Okay\Core\Request;
use Okay\Core\Response;
use Okay\Core\Managers;
use Okay\Core\Config;
use Okay\Core\Image;
use Okay\Core\ServiceLocator;
use Okay\Core\Languages;
use Okay\Entities\ManagersEntity;
use Okay\Entities\LanguagesEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiLogEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiTokensEntity;

class RestApiHelper
{
    /** @var Request */
    private $request;

    /** @var Response */
    private $response;

    /** @var RestApiEntity */
    private $keysEntity;

    /** @var RestApiLogEntity */
    private $logEntity;

    /** @var ManagersEntity */
    private $managersEntity;

    /** @var Managers */
    private $managersCore;

    /** @var LanguagesEntity */
    private $languagesEntity;

    /** @var Config */
    private $config;

    /** @var Image */
    private $image;

    /** @var EntityFactory */
    private $entityFactory;

    // Endpoint tracking for logging
    private $currentEndpoint = '';
    private $currentMethod = 'GET';

    // Current language cache
    private $currentLanguage = null;

    /** @var ManagerTokensEntity */
    private $managerTokensEntity;

    public function __construct(
        Request $request,
        Response $response,
        Image $image,
        Config $config,
        EntityFactory $entityFactory
    ) {
        $serviceLocator = ServiceLocator::getInstance();

        $this->request             = $request;
        $this->response            = $response;
        $this->image               = $image;
        $this->config              = $config;
        $this->entityFactory       = $entityFactory;
        $this->keysEntity          = $entityFactory->get(RestApiEntity::class);
        $this->logEntity           = $entityFactory->get(RestApiLogEntity::class);
        $this->managersEntity      = $entityFactory->get(ManagersEntity::class);
        $this->managersCore        = $serviceLocator->getService(Managers::class);
        $this->languagesEntity     = $entityFactory->get(LanguagesEntity::class);
        $this->managerTokensEntity = $entityFactory->get(RestApiTokensEntity::class);
    }

    // ============================================
    // AUTHENTICATION & AUTHORIZATION
    // ============================================

    /**
     * Create manager API token, valid for $ttlSeconds (default 24h)
     */
    public function createManagerToken($manager, int $ttlSeconds = 86400): string
    {
        $token = bin2hex(random_bytes(32)); // opaque token

        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $this->managerTokensEntity->add([
            'manager_id'   => (int)$manager->id,
            'token'        => $token,
            'created_at'   => $now,
            'expires_at'   => $expiresAt,
            'revoked'      => 0,
            'last_used_at' => $now,
        ]);

        return $token;
    }

    /**
     * Resolve manager by token (X-Manager-Auth) with expiry / revoke check
     */
    public function getManagerByToken(string $token)
    {
        $row = $this->managerTokensEntity->findOne([
            'token'   => $token,
            'revoked' => 0,
        ]);

        if (!$row) {
            return null;
        }

        if (!empty($row->expires_at) && $row->expires_at < date('Y-m-d H:i:s')) {
            return null; // expired
        }

        // Update last_used_at
        $this->managerTokensEntity->update($row->id, [
            'last_used_at' => date('Y-m-d H:i:s'),
        ]);

        // Load manager
        return $this->managersEntity->get((int)$row->manager_id);
    }

    /**
     * Revoke token (logout)
     */
    public function revokeManagerToken(string $token): void
    {
        $row = $this->managerTokensEntity->findOne(['token' => $token]);
        if ($row) {
            $this->managerTokensEntity->update($row->id, ['revoked' => 1]);
        }
    }

    /**
     * Get current manager from X-Manager-Auth (token OR base64 login:password)
     */
    public function getCurrentManagerFromHeader()
    {
        $auth = $_SERVER['HTTP_X_MANAGER_AUTH'] ?? null;
        if (!$auth) {
            return null;
        }

        // First try as opaque token
        $manager = $this->getManagerByToken($auth);
        if ($manager) {
            return $manager;
        }

        // Fallback: base64(login:password) (legacy mode)
        $decoded = base64_decode($auth, true);
        if (!$decoded || strpos($decoded, ':') === false) {
            return null;
        }

        list($login, $password) = explode(':', $decoded, 2);

        $manager = $this->managersEntity->findOne(['login' => $login]);
        if (!$manager) {
            return null;
        }

        if (!$this->managersCore->checkPassword($password, $manager->password)) {
            return null;
        }

        return $manager;
    }

    /**
     * Extract API key from Authorization header: Bearer ok_xxx
     */
    public function getApiKeyFromHeader(): ?string
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$auth) {
            $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
        }

        if (!$auth) {
            return null;
        }

        if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    /**
     * Load key by API key string
     */
    public function getKeyByString(string $apiKey)
    {
        return $this->keysEntity->findOne([
            'api_key' => $apiKey,
            'enabled' => 1,
        ]);
    }

    /**
     * Check if HTTP method is allowed for this key
     * allowed_methods: "read,write,update,delete"
     */
    public function isMethodAllowed($key, string $httpMethod): bool
    {
        if (empty($key->allowed_methods)) {
            return true; // Allow everything if empty
        }

        $allowed = array_map('trim', explode(',', (string)$key->allowed_methods));

        $map = [
            'GET'    => 'read',
            'POST'   => 'write',
            'PUT'    => 'update',
            'PATCH'  => 'update',
            'DELETE' => 'delete',
        ];

        $required = $map[strtoupper($httpMethod)] ?? null;
        if ($required === null) {
            return false;
        }

        return in_array($required, $allowed, true);
    }

    /**
     * Authorize current request: validate key + check allowed methods
     * Returns key object or null
     */
    public function authorizeForCurrentRequest()
    {
        $apiKeyString = $this->getApiKeyFromHeader();
        if (!$apiKeyString) {
            return null;
        }

        $key = $this->getKeyByString($apiKeyString);
        if (!$key) {
            return null;
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!$this->isMethodAllowed($key, $method)) {
            return null;
        }

        // Mark key as used
        $this->keysEntity->markUsed((int)$key->id);

        return $key;
    }

    /**
     * Check manager authentication for protected endpoints
     * Header: X-Manager-Auth: base64(login:password)
     */
    public function authorizeManagerIfNeeded(string $permission): bool
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // For safety you can still allow GET without manager, or require it — you chose earlier to skip it.
        if ($method === 'GET') {
            return true;
        }

        if (!empty($_SERVER['HTTP_X_MANAGER_AUTH'])) {
            $manager = $this->getManagerFromAuthWithPermission($permission);
            return $manager !== null;
        }

        return $this->authorizeManagerBasicAuth($permission);
    }

    /**
     * Internal: get manager from X-Manager-Auth and check permission
     */
    private function getManagerFromAuthWithPermission(string $permission)
    {
        $manager = $this->getCurrentManagerFromHeader();
        if (!$manager) {
            return null;
        }

        if (!$this->managersCore->access($permission, $manager)) {
            return null;
        }

        return $manager;
    }

    /**
     * Check HTTP Basic Auth (alternative to X-Manager-Auth)
     */
    public function authorizeManagerBasicAuth(string $permission): bool
    {
        if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW'])) {
            return false;
        }

        $manager = $this->managersEntity->findOne(['login' => $_SERVER['PHP_AUTH_USER']]);
        if (!$manager) {
            return false;
        }

        if (!$this->managersCore->checkPassword($_SERVER['PHP_AUTH_PW'], $manager->password)) {
            return false;
        }

        if (!$this->managersCore->access($permission, $manager)) {
            return false;
        }

        return true;
    }

    // ============================================
    // CORS HANDLING
    // ============================================

    /**
     * Handle CORS headers
     */
    public function handleCors(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

        header("Access-Control-Allow-Origin: {$origin}");
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Authorization, Content-Type, X-Manager-Auth, X-Requested-With, Accept, Origin");
        header("Access-Control-Max-Age: 86400");

        // Handle preflight
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    // ============================================
    // LANGUAGE HANDLING
    // ============================================

    /**
     * Get current language from header or query param
     */
    public function getCurrentLanguage(): ?object
    {
        // Return cached if already set
        if ($this->currentLanguage !== null) {
            return $this->currentLanguage;
        }

        // Try header first
        $langCode = $_SERVER['HTTP_X_LANGUAGE'] ?? $_GET['lang'] ?? null;

        if ($langCode) {
            // Find by label (like 'en', 'ru', etc.)
            $languages = $this->languagesEntity->find(['label' => $langCode]);
            if (!empty($languages)) {
                $lang = reset($languages);
                if ($lang->enabled) {
                    $this->currentLanguage = $lang;
                    return $lang;
                }
            }
        }

        // Fallback to main (default) language
        $mainLang = $this->languagesEntity->getMainLanguage();
        $this->currentLanguage = $mainLang;
        return $mainLang;
    }

    /**
     * Get language ID
     */
    public function getLangId(): int
    {
        $lang = $this->getCurrentLanguage();
        return $lang ? (int)$lang->id : 1;
    }

    /**
     * Get language label (code like 'en', 'ru')
     */
    public function getLangLabel(): string
    {
        $lang = $this->getCurrentLanguage();
        return $lang ? $lang->label : 'en';
    }

    /**
     * Set language for current request
     */
    public function setLanguage(?string $langCode = null): void
    {
        if (!$langCode) {
            $langCode = $_SERVER['HTTP_X_LANGUAGE'] ?? $_GET['lang'] ?? null;
        }

        if ($langCode) {
            $languages = $this->languagesEntity->find(['label' => $langCode]);
            if (!empty($languages)) {
                $lang = reset($languages);
                if ($lang->enabled) {
                    $this->currentLanguage = $lang;
                }
            }
        }
    }

    /**
     * Get all available languages
     */
    public function getAvailableLanguages(): array
    {
        $allLanguages = $this->languagesEntity->find();
        $enabled = [];

        foreach ($allLanguages as $lang) {
            if ($lang->enabled) {
                $enabled[] = [
                    'id' => (int)$lang->id,
                    'label' => $lang->label,
                    'name' => $lang->name ?? $lang->label,
                    'enabled' => (bool)$lang->enabled,
                ];
            }
        }

        return $enabled;
    }

    // ============================================
    // PAGINATION
    // ============================================

    /**
     * Get pagination parameters from request
     */
    public function getPagination(int $defaultLimit = 50, int $maxLimit = 200): array
    {
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min($maxLimit, max(1, (int)($_GET['limit'] ?? $defaultLimit)));

        return [
            'page'   => $page,
            'limit'  => $limit,
            'offset' => ($page - 1) * $limit,
        ];
    }

    /**
     * Build pagination metadata
     */
    public function buildPaginationMeta(int $total, int $page, int $limit): array
    {
        $pages = $limit > 0 ? (int)ceil($total / $limit) : 0;

        return [
            'page'       => $page,
            'limit'      => $limit,
            'total'      => $total,
            'pages'      => $pages,
            'has_next'   => $page < $pages,
            'has_prev'   => $page > 1,
        ];
    }

    // ============================================
    // SORTING
    // ============================================

    /**
     * Get sorting from request
     */
    public function getSorting(array $allowedFields = [], string $default = 'position'): array
    {
        $sort  = $_GET['sort'] ?? $default;
        $order = strtoupper($_GET['order'] ?? 'ASC');

        if (!in_array($order, ['ASC', 'DESC'])) {
            $order = 'ASC';
        }

        // If allowed fields specified, validate
        if (!empty($allowedFields) && !in_array($sort, $allowedFields)) {
            $sort = $default;
        }

        return [
            'sort'  => $sort,
            'order' => $order,
        ];
    }

    /**
     * Build sort string for query
     */
    public function buildSortString(string $alias, string $field, string $order = 'ASC'): string
    {
        return "{$alias}.{$field} {$order}";
    }

    // ============================================
    // FILTERS
    // ============================================

    /**
     * Build common filters from request
     */
    public function buildFilters(array $defaults = []): array
    {
        $filter = $defaults;

        // Pagination
        $pagination = $this->getPagination();
        $filter['page']  = $pagination['page'];
        $filter['limit'] = $pagination['limit'];

        // Visibility
        if (isset($_GET['visible'])) {
            $filter['visible'] = (int)$_GET['visible'];
        }

        // Category
        if (!empty($_GET['category_id'])) {
            $filter['category_id'] = (int)$_GET['category_id'];
        }

        // Brand
        if (!empty($_GET['brand_id'])) {
            $filter['brand_id'] = (int)$_GET['brand_id'];
        }

        // Product
        if (!empty($_GET['product_id'])) {
            $filter['product_id'] = (int)$_GET['product_id'];
        }

        // Search/keyword
        if (!empty($_GET['search'])) {
            $filter['keyword'] = trim($_GET['search']);
        }
        if (!empty($_GET['keyword'])) {
            $filter['keyword'] = trim($_GET['keyword']);
        }

        // Price range
        if (isset($_GET['price_min']) || isset($_GET['price_max'])) {
            $filter['price'] = [
                'min' => $_GET['price_min'] ?? null,
                'max' => $_GET['price_max'] ?? null,
            ];
        }

        // Features
        if (!empty($_GET['features']) && is_array($_GET['features'])) {
            $filter['features'] = $_GET['features'];
        }

        // Language
        $filter['lang_id'] = $this->getLangId();

        // Sorting
        $sorting = $this->getSorting();
        if (isset($_GET['sort'])) {
            $filter['sort'] = $this->buildSortString('t', $sorting['sort'], $sorting['order']);
        }

        return $filter;
    }

    /**
     * Get filter value from request
     */
    public function getFilterValue(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get array filter value
     */
    public function getFilterArray(string $key, array $default = []): array
    {
        $value = $_GET[$key] ?? $default;

        if (is_string($value)) {
            return array_filter(explode(',', $value));
        }

        return is_array($value) ? $value : $default;
    }

    // ============================================
    // RESPONSE HELPERS
    // ============================================

    /**
     * Return success JSON response
     */
    public function returnSuccess(Response $response, $data = null, string $message = '', int $status = 200): Response
    {
        $body = [
            'success' => true,
            'timestamp' => time(),
        ];

        if ($data !== null) {
            $body['data'] = $data;
        }

        if ($message !== null) {
            $body['message'] = $message;
        }

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $response->setStatusCode($status);
        $response->setContentType(RESPONSE_JSON);
        $response->setContent($json);

        return $response;
    }

    /**
     * Return error JSON response
     */
    public function returnError(Response $response, int $status, string $message, array $details = []): Response
    {
        $body = [
            'success' => false,
            'error'   => $message,
            'timestamp' => time(),
        ];

        if (!empty($details)) {
            $body['details'] = $details;
        }

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $response->setStatusCode($status);
        $response->setContentType(RESPONSE_JSON);
        $response->setContent($json);

        return $response;
    }

    /**
     * Return paginated response
     */
    public function returnPaginated(Response $response, array $items, int $total, int $page, int $limit, array $extra = []): Response
    {
        $body = [
            'success' => true,
            'timestamp' => time(),
            'data' => $items,
            'meta' => $this->buildPaginationMeta($total, $page, $limit),
        ];

        if (!empty($extra)) {
            $body = array_merge($body, $extra);
        }

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $response->setContentType(RESPONSE_JSON);
        $response->setContent($json);

        return $response;
    }

    // ============================================
    // REQUEST DATA HELPERS
    // ============================================

    /**
     * Get JSON body from request
     */
    public function getJsonBody(): ?array
    {
        $raw = file_get_contents('php://input');
        if (empty($raw)) {
            return null;
        }

        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Get POST data (form or JSON)
     */
    public function getPostData(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }

        return $this->getJsonBody() ?? [];
    }

    /**
     * Validate required fields
     */
    public function validateRequired(array $data, array $required): ?string
    {
        foreach ($required as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                return "Field '{$field}' is required";
            }
        }

        return null;
    }

    /**
     * Sanitize input data
     */
    public function sanitizeData(array $data, array $allowedFields): array
    {
        $clean = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $clean[$field] = $data[$field];
            }
        }
        return $clean;
    }

    // ============================================
    // IMAGE HELPERS
    // ============================================

    /**
     * Upload image from request files
     **/
    public function uploadImage(string $fileInputName, string $originalDir): ?string
    {
        if ($file = $this->request->files($fileInputName)) {
            $filename = $this->image->uploadImage(
                $file['tmp_name'],
                $file['name'],
                $originalDir
            );
            return $filename ?: null;
        }

        return null;
    }

    /**
     * Universal image upload from base64 (for JSON APIs)
     */
    public function uploadImageBase64(string $base64Data, string $originalDir, ?string $filename = null): ?string
    {
        if (empty($base64Data)) {
            return null;
        }

        // Remove data URI prefix if present (data:image/jpeg;base64,...)
        if (strpos($base64Data, 'data:image') === 0) {
            $base64Data = preg_replace('/^data:image\/\w+;base64,/', '', $base64Data);
        }

        $imageData = base64_decode($base64Data);
        if ($imageData === false) {
            return null;
        }

        if (empty($filename)) {
            $filename = uniqid('img_', true) . '.jpg';
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'upload_');
        file_put_contents($tempFile, $imageData);

        $newName = $this->image->uploadImage($tempFile, $filename, $originalDir);

        // Clean up temp file
        @unlink($tempFile);

        return $newName ?: null;
    }
    /**
     * Image delete
     */
    public function deleteImage(
        int $entityId,
        string $imageField,
        string $entityClass,
        string $originalDir,
        string $resizedDir
    ): void {
        $this->image->deleteImage(
            $entityId,
            $imageField,
            $entityClass,
            $originalDir,
            $resizedDir
        );
    }

    /**
     * Get full image URL
     */
    public function fullImageUrl(?string $filename, string $folder = ''): ?string
    {
        if (empty($filename)) {
            return null;
        }

        // Get base URL
        $baseUrl = $this->request->getRootUrl();

        // Get original dir from config
        $configKey = "original_{$folder}_dir";
        $originalDir = $this->config->$configKey ?? $this->config->original_images_dir;

        // Remove trailing slash from dir
        $originalDir = rtrim($originalDir, '/');

        // Build full URL
        return $baseUrl . '/' . $originalDir . '/' . $filename;
    }

    /**
     * Get resized image URL
     */
    public function resizedImageUrl(?string $filename, int $width, int $height, string $folder = ''): ?string
    {
        if (empty($filename)) {
            return null;
        }

        // Get resized dir from config if folder specified
        $resizedDir = null;
        if (!empty($folder)) {
            $configKey = "resized_{$folder}_dir";
            $resizedDir = $this->config->$configKey ?? null;
        }

        // Use Image library's getResizeModifier method
        return $this->image->getResizeModifier($filename, $width, $height, false, $resizedDir);
    }

    // ============================================
    // LOGGING
    // ============================================

    /**
     * Set current endpoint for logging
     */
    public function setEndpoint(string $endpoint, string $method = 'GET'): void
    {
        $this->currentEndpoint = $endpoint;
        $this->currentMethod = $method;
    }

    /**
     * Log API request
     */
    public function logRequest($key, string $endpoint, string $method, int $statusCode, string $responseData, float $executionTime): void
    {
        $apiKeyId = $key ? $key->id : null;

        $getData  = $_GET ?? [];
        $postData = $_POST ?? [];

        $rawBody = file_get_contents('php://input');
        $decodedRaw = null;
        if (!empty($rawBody)) {
            $decodedRaw = json_decode($rawBody, true);
        }

        $requestDump = [
            'get'      => $getData,
            'post'     => $postData,
            'raw_json' => $decodedRaw,
        ];

        // Limit response to avoid DB overflow
        $responseData = mb_substr($responseData, 0, 65000);

        $this->logEntity->addLog([
            'api_key_id'     => $apiKeyId,
            'endpoint'       => $endpoint,
            'method'         => $method,
            'ip_address'     => $this->getClientIp(),
            'user_agent'     => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'request_data'   => json_encode($requestDump, JSON_UNESCAPED_UNICODE),
            'response_data'  => $responseData,
            'status_code'    => $statusCode,
            'execution_time' => round($executionTime * 1000, 3), // ms
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Auto-log current request (call at end of controller)
     */
    public function autoLog($key, $responseContent, int $statusCode, float $startTime): void
    {
        $endpoint = $this->currentEndpoint ?: $_SERVER['REQUEST_URI'] ?? '/api/unknown';
        $method = $this->currentMethod ?: $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Convert response content to string if it's an array
        if (is_array($responseContent)) {
            $responseContent = json_encode($responseContent, JSON_UNESCAPED_UNICODE);
        }

        $this->logRequest($key, $endpoint, $method, $statusCode, $responseContent, microtime(true) - $startTime);
    }

    /**
     * Get response content as string (for logging)
     */
    public function getResponseContentString(Response $response): string
    {
        $content = $response->getContent();

        if (is_array($content)) {
            return json_encode($content, JSON_UNESCAPED_UNICODE);
        }

        return (string)$content;
    }

    // ============================================
    // UTILITY FUNCTIONS
    // ============================================

    /**
     * Get client IP address
     */
    public function getClientIp(): string
    {
        $ipKeys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Handle comma-separated IPs
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return 'Unknown';
    }

    /**
     * Check rate limit for API key
     */
    public function checkRateLimit($key, int $limitPerMinute = 100): bool
    {
        if (!$key) {
            return true;
        }

        $oneMinuteAgo = date('Y-m-d H:i:s', strtotime('-1 minute'));

        $count = $this->logEntity->count([
            'api_key_id' => $key->id,
            'created_at >' => $oneMinuteAgo,
        ]);

        return $count < $limitPerMinute;
    }

    /**
     * Build category tree for API
     */
    public function convertCategoriesTree($tree): array
    {
        $result = [];

        foreach ($tree as $cat) {
            $result[] = [
                'id'          => (int)$cat->id,
                'name'        => $cat->name,
                'url'         => $cat->url,
                'parent_id'   => $cat->parent_id ? (int)$cat->parent_id : null,
                'image'       => $cat->image ? $this->fullImageUrl($cat->image, 'categories') : null,
                'annotation'  => $cat->annotation ?? '',
                'description' => $cat->description ?? '',
                'visible'     => (bool)($cat->visible ?? true),
                'children'    => $this->convertCategoriesTree($cat->subcategories ?? []),
            ];
        }

        return $result;
    }

    /**
     * Build product features array
     */
    public function buildProductFeatures($productId): array
    {
        $pfvEntity = $this->entityFactory->get(\Okay\Entities\FeaturesValuesEntity::class);
        $featuresEntity = $this->entityFactory->get(\Okay\Entities\FeaturesEntity::class);

        $rows = $pfvEntity->find(['product_id' => $productId]);

        $output = [];
        foreach ($rows as $row) {
            $feature = $featuresEntity->findOne(['id' => $row->feature_id]);
            if (!$feature) {
                continue;
            }

            $output[] = [
                'feature_id'   => (int)$row->feature_id,
                'feature_name' => $feature->name,
                'value'        => $row->value,
            ];
        }

        return $output;
    }

    /**
     * Get base URL
     */
    public function getBaseUrl(): string
    {
        $scheme = $_SERVER['REQUEST_SCHEME'] ?? 'https';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return rtrim("{$scheme}://{$host}", '/');
    }

    /**
     * Build full URL
     */
    public function buildUrl(string $path): string
    {
        return $this->getBaseUrl() . '/' . ltrim($path, '/');
    }

    /**
     * Parse ID from URL (e.g., /api/products/show/123)
     */
    public function getIdFromUrl(): ?int
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        // Remove query string
        if ($pos = strpos($uri, '?')) {
            $uri = substr($uri, 0, $pos);
        }

        $uri = trim($uri, '/');

        // Match last numeric segment in URL
        if (preg_match('#/(\d+)$#', $uri, $m)) {
            return (int)$m[1];
        }

        return null;
    }
}
