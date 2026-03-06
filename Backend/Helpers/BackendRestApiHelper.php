<?php

namespace Okay\Modules\RokaStudio\RestApi\Backend\Helpers;

use Okay\Core\EntityFactory;
use Okay\Core\Request;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiLogEntity;
use Okay\Core\Modules\Extender\ExtenderFacade;


class BackendRestApiHelper
{
    private $request;

    private $restApiEntity;

    private $logEntity;

    public function __construct(

        Request $request,
        EntityFactory $entityFactory
    ) {
        $this->request = $request;
        $this->restApiEntity = $entityFactory->get(RestApiEntity::class);
        $this->logEntity = $entityFactory->get(RestApiLogEntity::class);
    }

    /**
     * Generate unique API key
     */
    public function generateApiKey()
    {
        return 'ok_' . bin2hex(random_bytes(32));
    }

    /**
     * Get client IP address
     */
    public function getClientIp()
    {
        $ipKeys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];

        foreach ($ipKeys as $key) {
            if (isset($_SERVER[$key]) && filter_var($_SERVER[$key], FILTER_VALIDATE_IP)) {
                return $_SERVER[$key];
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }


    public function getValidateError(object $key): string
    {
        $error = '';
        if (empty($key->name)) {
            $error = 'empty_name';
        }

        return ExtenderFacade::execute(__METHOD__, $error, func_get_args());
    }

    public function getKey($id)
    {
        $key = $this->restApiEntity->findOne(['id' => $id]);

        return ExtenderFacade::execute(__METHOD__, $key, func_get_args());
    }

    public function prepareUpdate(object $key): object
    {
        return ExtenderFacade::execute(__METHOD__, $key, func_get_args());
    }

    public function update($id, object $key): bool
    {
        $result = $this->restApiEntity->update($id, $key);
        return ExtenderFacade::execute(__METHOD__, $result, func_get_args());
    }

    public function disable(array $ids): void
    {
        $this->restApiEntity->update($ids, ['enabled' => 0]);

        ExtenderFacade::execute(__METHOD__, null, func_get_args());
    }

    public function enable(array $ids): void
    {
        $this->restApiEntity->update($ids, ['enabled' => 1]);

        ExtenderFacade::execute(__METHOD__, null, func_get_args());
    }

    public function delete(array $ids): void
    {
        foreach ($ids as $keyId) {
            $this->deleteAllLogsForKey((int)$keyId);
        }

        $this->restApiEntity->delete($ids);

        ExtenderFacade::execute(__METHOD__, null, func_get_args());
    }

    public function buildFilter(): array
    {
        $filter = [];
        $filter['page'] = max(1, $this->request->get('page', 'integer'));

        // Handle limit
        if ($filter['limit'] = $this->request->get('limit', 'integer')) {
            $filter['limit'] = max(5, $filter['limit']);
            $filter['limit'] = min(100, $filter['limit']);
            $_SESSION['rs__ra__api_num_admin'] = $filter['limit'];
        } elseif (!empty($_SESSION['rs__ra__api_num_admin'])) {
            $filter['limit'] = $_SESSION['rs__ra__api_num_admin'];
        } else {
            $filter['limit'] = 25;
        }

        // Handle status filter (enabled/disabled/all)
        $statusFilter = $this->request->get('filter', 'string');
        if ($statusFilter === 'enabled') {
            $filter['enabled'] = 1;
        } elseif ($statusFilter === 'disabled') {
            $filter['enabled'] = 0;
        }

        // Handle "view all" page
        if ($this->request->get('page') == 'all') {
            $filter['limit'] = $this->restApiEntity->count($filter);
        }

        return ExtenderFacade::execute(__METHOD__, $filter, func_get_args());
    }

    /**
     * Build filter for logs
     */
    public function buildLogFilter(int $apiKeyId): array
    {
        $filter = ['api_key_id' => $apiKeyId];
        $filter['page'] = max(1, $this->request->get('page', 'integer'));

        // Handle limit
        if ($filter['limit'] = $this->request->get('limit', 'integer')) {
            $filter['limit'] = max(5, $filter['limit']);
            $filter['limit'] = min(100, $filter['limit']);
            $_SESSION['rs__ra__log_num_admin'] = $filter['limit'];
        } elseif (!empty($_SESSION['rs__ra__log_num_admin'])) {
            $filter['limit'] = $_SESSION['rs__ra__log_num_admin'];
        } else {
            $filter['limit'] = 25;
        }

        // Method filter
        if ($method = $this->request->get('method', 'string')) {
            $filter['method'] = $method;
        }

        // Handle "view all" page
        if ($this->request->get('page') == 'all') {
            $filter['limit'] = $this->logEntity->count(['api_key_id' => $apiKeyId]);
        }

        return ExtenderFacade::execute(__METHOD__, $filter, func_get_args());
    }

    /**
     * Delete logs
     */
    public function deleteLogs(array $ids): void
    {
        $this->logEntity->delete($ids);
        ExtenderFacade::execute(__METHOD__, null, func_get_args());
    }

    /**
     * Delete ALL logs for a specific API key
     */
    public function deleteAllLogsForKey(int $keyId): void
    {
        // Get all logs for this key
        $logs = $this->logEntity->find([
            'api_key_id' => $keyId
        ]);

        if (!empty($logs)) {
            $ids = array_map(fn($l) => $l->id, $logs);
            $this->logEntity->delete($ids);
        }

        ExtenderFacade::execute(__METHOD__, null, func_get_args());
    }
}
