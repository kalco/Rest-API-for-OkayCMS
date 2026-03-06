<?php

namespace Okay\Modules\RokaStudio\RestApi\Backend\Requests;

use Okay\Core\Modules\Extender\ExtenderFacade;
use Okay\Core\Request;

class BackendRestApiRequest
{
    /** @var Request */
    private $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function postKey(): object
    {

        $key = (object) [
            'id'              => $this->request->post('id', 'integer'),
            'name'            => $this->request->post('name'),
            'api_key'         => $this->request->post('api_key'),
            'enabled'         => $this->request->post('enabled', 'boolean'),
            'allowed_methods' => implode(',', $this->request->post('allowed_methods', 'array') ?: ['read']),
        ];

        return ExtenderFacade::execute(__METHOD__, $key, func_get_args());
    }


    /**
     * Get ID from request
     */
    public function getId(): int
    {
        $id = $this->request->get('id', 'integer');
        return ExtenderFacade::execute(__METHOD__, $id, func_get_args());
    }

    /**
     * Get checked IDs from POST
     */
    public function postCheck(): array
    {
        $check = $this->request->post('check', null, []);
        return ExtenderFacade::execute(__METHOD__, $check, func_get_args());
    }

    /**
     * Get action from POST
     */
    public function postAction(): string
    {
        $action = $this->request->post('action', 'string', '');
        return ExtenderFacade::execute(__METHOD__, $action, func_get_args());
    }

    /**
     * Get API key name from POST
     */
    public function postKeyName(): string
    {
        $name = trim($this->request->post('name', 'string', ''));
        return ExtenderFacade::execute(__METHOD__, $name, func_get_args());
    }

    /**
     * Get allowed methods from POST
     */
    public function postAllowedMethods(): array
    {
        $methods = $this->request->post('allowed_methods', 'array', ['read']);
        return ExtenderFacade::execute(__METHOD__, $methods, func_get_args());
    }

    /**
     * Get status from POST
     */
    public function postStatus(): int
    {
        $status = $this->request->post('status', 'integer') ? 1 : 0;
        return ExtenderFacade::execute(__METHOD__, $status, func_get_args());
    }

    /**
     * Get method filter for logs
     */
    public function getMethodFilter(): string
    {
        $method = $this->request->get('method', 'string', '');
        return ExtenderFacade::execute(__METHOD__, $method, func_get_args());
    }

    /**
     * Get status filter for logs
     */
    public function getStatusFilter(): string
    {
        $status = $this->request->get('status_filter', 'string', '');
        return ExtenderFacade::execute(__METHOD__, $status, func_get_args());
    }

    /**
     * Get page number
     */
    public function getPage(): int
    {
        $page = $this->request->get('page', 'integer', 1);
        return ExtenderFacade::execute(__METHOD__, $page, func_get_args());
    }

    /**
     * Get limit for pagination
     */
    public function getLimit(): int
    {
        $limit = $this->request->get('limit', 'integer', 0);
        return ExtenderFacade::execute(__METHOD__, $limit, func_get_args());
    }
}
