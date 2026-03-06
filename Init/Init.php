<?php

namespace Okay\Modules\RokaStudio\RestApi\Init;

use Okay\Core\Modules\EntityField;
use Okay\Core\Modules\AbstractInit;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiLogEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiEntity;
use Okay\Modules\RokaStudio\RestApi\Entities\RestApiTokensEntity;

class Init extends AbstractInit
{
    public function install()
    {
        $this->setBackendMainController('RestApiAdmin');
        $this->migrateEntityTable(RestApiEntity::class, [
            (new EntityField('id'))->setIndexPrimaryKey()->setTypeInt(11, false)->setAutoIncrement(),
            (new EntityField('name'))->setTypeVarchar(255),
            (new EntityField('api_key'))->setTypeVarchar(255)->setIndexUnique(),
            (new EntityField('enabled'))->setTypeTinyInt(1),
            (new EntityField('created_at'))->setTypeDatetime(),
            (new EntityField('last_used_at'))->setTypeDatetime()->setNullable(),
            (new EntityField('total_requests'))->setTypeInt(11)->setDefault(0),
            (new EntityField('allowed_methods'))->setTypeVarchar(255)->setDefault('read'),
        ]);
        $this->migrateEntityTable(RestApiLogEntity::class, [
            (new EntityField('id'))->setIndexPrimaryKey()->setTypeInt(11, false)->setAutoIncrement(),
            (new EntityField('api_key_id'))->setTypeInt(11)->setNullable(),
            (new EntityField('endpoint'))->setTypeVarchar(255)->setNullable(),
            (new EntityField('method'))->setTypeVarchar(10)->setNullable(),
            (new EntityField('ip_address'))->setTypeVarchar(50)->setNullable(),
            (new EntityField('user_agent'))->setTypeText()->setNullable(),
            (new EntityField('request_data'))->setTypeText()->setNullable(),
            (new EntityField('response_data'))->setTypeText()->setNullable(),
            (new EntityField('status_code'))->setTypeInt(11)->setNullable(),
            (new EntityField('execution_time'))->setTypeDecimal(10, 2)->setNullable(),
            (new EntityField('created_at'))->setTypeDatetime(),
        ]);
        $this->migrateEntityTable(RestApiTokensEntity::class, [
            (new EntityField('id'))->setIndexPrimaryKey()->setTypeInt(11, false)->setAutoIncrement(),
            (new EntityField('manager_id'))->setTypeInt(11),
            (new EntityField('token'))->setTypeVarchar(255),
            (new EntityField('created_at'))->setTypeDatetime(),
            (new EntityField('expires_at'))->setTypeDatetime()->setNullable(),
            (new EntityField('revoked'))->setTypeTinyInt(1)->setDefault(0),
            (new EntityField('last_used_at'))->setTypeDatetime()->setNullable(),
        ]);
    }

    public function init()
    {
        $this->addPermission('roka_studio__rest_api');
        $this->registerBackendController('RestApiAdmin');
        $this->addBackendControllerPermission('RestApiAdmin', 'roka_studio__rest_api');

        $this->registerBackendController('RestApiLogAdmin');
        $this->addBackendControllerPermission('RestApiLogAdmin', 'roka_studio__rest_api');

        $this->extendUpdateObject('roka_studio__rest_api', 'roka_studio__rest_api', RestApiEntity::class);
    }
}
