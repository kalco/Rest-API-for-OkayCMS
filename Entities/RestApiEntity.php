<?php

namespace Okay\Modules\RokaStudio\RestApi\Entities;

use Okay\Core\Entity\Entity;

class RestApiEntity extends Entity
{
    protected static $fields = [
        'id',
        'name',
        'api_key',
        'enabled',
        'created_at',
        'last_used_at',
        'total_requests',
        'allowed_methods',
    ];

    protected static $defaultOrderFields = [
        'id DESC'
    ];

    protected static $table = '__rokastudio__rest_api__keys';
    protected static $tableAlias = 'ak';
    protected static $primaryKey = 'id';


    /**
     * Update last-used timestamp and increment counter
     */
  public function markUsed(int $id)
{
    $update = $this->queryFactory->newUpdate();
    $update->table($this->getTable());
    $update->cols([
        'last_used_at' => date('Y-m-d H:i:s'),
    ]);
    $update->set('total_requests', 'total_requests + 1');
    $update->where('id = :id');
    $update->bindValue('id', $id);

    $this->db->query($update);
}
}
