<?php

namespace Okay\Modules\RokaStudio\RestApi;

use Okay\Core\EntityFactory;
use Okay\Core\Response;
use Okay\Core\Request;
use Okay\Core\Config;
use Okay\Core\Image;
use Okay\Core\Languages;
use Okay\Core\OkayContainer\Reference\ServiceReference as SR;
use Okay\Modules\RokaStudio\RestApi\Backend\Helpers\BackendRestApiHelper;
use Okay\Modules\RokaStudio\RestApi\Backend\Requests\BackendRestApiRequest;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;
use Okay\Modules\RokaStudio\RestApi\Helpers\LangHelper;

return [
    BackendRestApiRequest::class => [
        'class' => BackendRestApiRequest::class,
        'arguments' => [
            new SR(Request::class),
        ]
    ],

    BackendRestApiHelper::class => [
        'class' => BackendRestApiHelper::class,
        'arguments' => [
            new SR(Request::class),
            new SR(EntityFactory::class),
        ],
    ],

    RestApiHelper::class => [
        'class' => RestApiHelper::class,
        'arguments' => [
            new SR(Request::class),
            new SR(Response::class),
            new SR(Image::class),
            new SR(Config::class),
            new SR(EntityFactory::class),
        ],
    ],

    LangHelper::class => [
        'class' => LangHelper::class,
        'arguments' => [
            new SR(EntityFactory::class),
            new SR(Languages::class),
        ],
    ],
];
