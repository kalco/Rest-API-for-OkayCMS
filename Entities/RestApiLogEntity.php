<?php

namespace Okay\Modules\RokaStudio\RestApi\Entities;

use Okay\Core\Entity\Entity;

class RestApiLogEntity extends Entity
{
    protected static $fields = [
        'id',
        'api_key_id',
        'endpoint',
        'method',
        'ip_address',
        'user_agent',
        'request_data',
        'response_data',
        'status_code',
        'execution_time',
        'created_at',
    ];

    protected static $defaultOrderFields = [
        'id DESC'
    ];

    protected static $table = '__rokastudio__rest_api__logs';
    protected static $tableAlias = 'al';
    protected static $primaryKey = 'id';

    /**
     * Add log entry
     */
    public function addLog(array $data)
    {
        $insert = [
            'api_key_id'   => $data['api_key_id'] ?? null,
            'endpoint'     => $data['endpoint'] ?? '',
            'method'       => $data['method'] ?? '',
            'ip_address'   => $data['ip_address'] ?? '',
            'user_agent'   => $data['user_agent'] ?? '',
            'request_data' => $data['request_data'] ?? '',
            'response_data' => $data['response_data'] ?? '',
            'status_code'  => $data['status_code'] ?? null,
            'execution_time' => $data['execution_time'] ?? null,
            'created_at'   => date('Y-m-d H:i:s'),
        ];

        return $this->add($insert);
    }
}
