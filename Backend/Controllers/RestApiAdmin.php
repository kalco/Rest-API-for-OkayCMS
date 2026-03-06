<?php

namespace Okay\Modules\RokaStudio\RestApi\Backend\Controllers;

use Okay\Admin\Controllers\IndexAdmin;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiLogEntity;
use Okay\Modules\RokaStudio\RestApi\Backend\Helpers\BackendRestApiHelper;
use Okay\Modules\RokaStudio\RestApi\Backend\Requests\BackendRestApiRequest;

class RestApiAdmin extends IndexAdmin
{
    /**
     * Main fetch method
     */
    public function fetch(
        RestApiEntity $apiKeys,
        RestApiLogEntity $apiLogs,
        BackendRestApiHelper $apiHelper,
        BackendRestApiRequest $apiRequest
    ) {
        // Handle POST requests
        if ($this->request->method('post')) {
            $this->handlePostRequest($apiKeys, $apiHelper, $apiRequest);
        }

        // Get statistics
        $stats = $this->getStatistics($apiKeys, $apiLogs);

        // Get filtered keys with pagination
        $filter = $apiHelper->buildFilter();
        $paginationData = $this->getPaginationData($apiKeys, $filter);
        $keys = $apiKeys->find($filter);

        // Assign to template
        $this->assignTemplateData($keys, $stats, $paginationData, $filter);

        $this->response->setContent($this->design->fetch('api_admin.tpl'));
    }

    /**
     * Handle POST requests (bulk actions and key creation)
     */
    private function handlePostRequest(
        RestApiEntity $apiKeys,
        BackendRestApiHelper $apiHelper,
        BackendRestApiRequest $apiRequest
    ): void {
        $action = $apiRequest->postAction();

        // Handle API key creation
        if ($action === 'create_key') {
            $this->createApiKey($apiKeys, $apiHelper, $apiRequest);
            return;
        }

        // Handle bulk actions
        $ids = $apiRequest->postCheck();
        if (!is_array($ids) || empty($ids)) {
            return;
        }

        switch ($action) {
            case 'disable':
                $apiHelper->disable($ids);
                break;
            case 'enable':
                $apiHelper->enable($ids);
                break;
            case 'delete':
                $apiHelper->delete($ids);
                break;
        }
    }

    /**
     * Create new API key
     */
    private function createApiKey(
        RestApiEntity $apiKeys,
        BackendRestApiHelper $apiHelper,
        BackendRestApiRequest $apiRequest
    ): void {
        // Get form data
        $keyData = $this->getKeyDataFromRequest($apiRequest);

        // Validate
        $error = $apiHelper->getValidateError((object)$keyData);
        if (!empty($error)) {
            $this->design->assign('message_error', $error);
            return;
        }

        // Generate API key
        $apiKey = $apiHelper->generateApiKey();

        // Prepare data for insertion
        $insertData = [
            'name' => $keyData['name'],
            'api_key' => $apiKey,
            'allowed_methods' => implode(',', $keyData['allowed_methods']),
            'enabled' => $keyData['enabled'],
            'created_at' => date('Y-m-d H:i:s'),
            'total_requests' => 0,
        ];

        // Save to database
        $keyId = $apiKeys->add($insertData);

        if ($keyId) {
            $this->design->assign('message_success', 'api_key_created');
            $this->design->assign('new_key', $apiKey);
        } else {
            $this->design->assign('message_error', 'api_key_creation_failed');
        }
    }

    /**
     * Get key data from request
     */
    private function getKeyDataFromRequest(BackendRestApiRequest $apiRequest): array
    {
        return [
            'name' => trim($this->request->post('name', 'string')),
            'allowed_methods' => $this->request->post('allowed_methods', 'array') ?: ['read'],
            'enabled' => $this->request->post('status', 'integer') ? 1 : 0,
        ];
    }

    /**
     * Get statistics from logs
     */
    private function getStatistics(RestApiEntity $apiKeys, RestApiLogEntity $apiLogs): array
    {
        $allLogs = $apiLogs->find();
        $totalRequests = count($allLogs);

        $successfulRequests = 0;
        foreach ($allLogs as $log) {
            if ($log->status_code < 400) {
                $successfulRequests++;
            }
        }

        $successRate = $totalRequests > 0
            ? round(($successfulRequests / $totalRequests) * 100, 2)
            : 0;

        return [
            'products_count' => $apiKeys->count(),
            'total_requests' => $totalRequests,
            'success_rate' => $successRate,
            'active_keys_count' => $apiKeys->count(['enabled' => 1]),
        ];
    }

    /**
     * Get pagination data
     */
    private function getPaginationData(RestApiEntity $apiKeys, array $filter): array
    {
        $keysCount = $apiKeys->count($filter);

        $pagesCount = $filter['limit'] > 0
            ? ceil($keysCount / $filter['limit'])
            : 0;

        return [
            'keys_count' => $keysCount,
            'pages_count' => $pagesCount,
        ];
    }

    /**
     * Assign all data to template
     */
    private function assignTemplateData(
        $keys,
        array $stats,
        array $paginationData,
        array $filter
    ): void {

        $currentFilter = $this->request->get('filter', 'string');

        $this->design->assign('keys', $keys);
        $this->design->assign('current_page', $filter['page']);
        $this->design->assign('current_limit', $filter['limit']);
        $this->design->assign('products_count', $stats['products_count']);
        $this->design->assign('filter', $currentFilter);
        $this->design->assign('pages_count', $paginationData['pages_count']);
        $this->design->assign('keys_active_count', $stats['active_keys_count']);
        $this->design->assign('total_requests', $stats['total_requests']);
        $this->design->assign('success_requests', $stats['success_rate']);
    }
}
