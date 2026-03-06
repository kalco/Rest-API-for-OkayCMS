<?php

namespace Okay\Modules\RokaStudio\RestApi\Backend\Controllers;

use Okay\Admin\Controllers\IndexAdmin;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiLogEntity;
use Okay\Modules\RokaStudio\RestApi\Backend\Helpers\BackendRestApiHelper;
use Okay\Modules\RokaStudio\RestApi\Backend\Requests\BackendRestApiRequest;

class RestApiLogAdmin extends IndexAdmin
{
    public function fetch(
        BackendRestApiHelper $apiHelper,
        BackendRestApiRequest $apiRequest,
        RestApiLogEntity $logEntity
    ) {

        $id = $apiRequest->getId();
        $key = $apiHelper->getKey($id);


        if ($this->request->method('POST')) {

            $action = $apiRequest->postAction();

            if ($action === 'delete_logs') {
                $ids = $apiRequest->postCheck();

                if (!empty($ids)) {
                    $apiHelper->deleteLogs($ids);
                    $this->design->assign('message_success', 'logs_deleted');
                }
            } elseif ($action === 'delete_logs_all') {
                $apiHelper->deleteAllLogsForKey($id);
                $this->design->assign('message_success', 'logs_deleted');
            } elseif ($action === 'update_key') {
                $key = $apiRequest->postKey();

                if ($error = $apiHelper->getValidateError($key)) {
                    $this->design->assign('message_error', $error);
                } else {
                    $key = $apiHelper->prepareUpdate($key);
                    $apiHelper->update($key->id, $key);
                    $this->design->assign('message_success', 'updated');
                }
            }
        }



        $filter = $apiHelper->buildLogFilter($id);

        $logs = $logEntity->find($filter);

        $logsCount = $logEntity->count(['api_key_id' => $id]);

        $pagesCount = $filter['limit'] > 0 ? ceil($logsCount / $filter['limit']) : 0;
        if ($pagesCount > 0 && $filter['page'] > $pagesCount) {
            $filter['page'] = $pagesCount;
        }


        $this->design->assign('key', $key);
        $this->design->assign('logs', $logs);
        $this->design->assign('logs_count', $logsCount);
        $this->design->assign('current_page', $filter['page']);
        $this->design->assign('pages_count', $pagesCount);
        $this->design->assign('current_limit', $filter['limit']);

        $this->design->assign('filter_method', $apiRequest->getMethodFilter());

        $this->response->setContent($this->design->fetch('api_details.tpl'));
    }
}
