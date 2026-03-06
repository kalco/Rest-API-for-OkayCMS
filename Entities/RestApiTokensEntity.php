<?php

namespace Okay\Modules\RokaStudio\RestApi\Entities;

use Okay\Core\Entity\Entity;

class RestApiTokensEntity extends Entity
{
    protected static $fields = [
        'id',
        'manager_id',
        'token',
        'created_at',
        'expires_at',
        'revoked',
        'last_used_at',
    ];

    protected static $defaultOrderFields = [
        'id DESC',
    ];

    protected static $table = '__rokastudio__rest_api__tokens';
    protected static $tableAlias = 'mt';
    protected static $primaryKey = 'id';
}
