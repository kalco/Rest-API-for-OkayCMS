<?php

namespace Okay\Modules\RokaStudio\RestApi\Init;

use Okay\Modules\RokaStudio\RestApi\Controllers\HealthController;
use Okay\Modules\RokaStudio\RestApi\Controllers\LoginController;
use Okay\Modules\RokaStudio\RestApi\Controllers\ProductsController;
use Okay\Modules\RokaStudio\RestApi\Controllers\CategoriesController;
use Okay\Modules\RokaStudio\RestApi\Controllers\BrandsController;
use Okay\Modules\RokaStudio\RestApi\Controllers\OrdersController;
use Okay\Modules\RokaStudio\RestApi\Controllers\UsersController;
use Okay\Modules\RokaStudio\RestApi\Controllers\PagesController;
use Okay\Modules\RokaStudio\RestApi\Controllers\CurrenciesController;
use Okay\Modules\RokaStudio\RestApi\Controllers\DeliveriesController;
use Okay\Modules\RokaStudio\RestApi\Controllers\PaymentsController;
use Okay\Modules\RokaStudio\RestApi\Controllers\FeaturesController;
use Okay\Modules\RokaStudio\RestApi\Controllers\FeedbacksController;
use Okay\Modules\RokaStudio\RestApi\Controllers\BlogsController;

return [

    // =====================================================
    // Health
    // =====================================================
    'RokaStudio.RestApi.Health' => [
        'slug' => '/api/health',
        'params' => ['controller' => HealthController::class, 'method' => 'health'],
        'to_front' => false,
    ],

    // =====================================================
    // Manager Auth
    // =====================================================
    'RokaStudio.RestApi.ManagerLogin' => [
        'slug' => '/api/manager/login',
        'params' => ['controller' => LoginController::class, 'method' => 'login'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.ManagerLogOut' => [
        'slug' => '/api/manager/logout',
        'params' => ['controller' => LoginController::class, 'method' => 'logout'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.ManagerRefresh' => [
        'slug' => '/api/manager/refresh',
        'params' => ['controller' => LoginController::class, 'method' => 'refresh'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.ManagerProfile' => [
        'slug' => '/api/manager/profile',
        'params' => ['controller' => LoginController::class, 'method' => 'profile'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.ManagerRegister' => [
        'slug' => '/api/manager/register',
        'params' => ['controller' => LoginController::class, 'method' => 'register'],
        'to_front' => false,
    ],

    // =====================================================
    // Products
    // =====================================================
    'RokaStudio.RestApi.Products' => [
        'slug' => '/api/products',
        'params' => ['controller' => ProductsController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Products.Create' => [
        'slug' => '/api/products/create',
        'params' => ['controller' => ProductsController::class, 'method' => 'create'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Products.Update' => [
        'slug' => '/api/products/update/{$id}',
        'params' => ['controller' => ProductsController::class, 'method' => 'update'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Products.Delete' => [
        'slug' => '/api/products/delete/{$id}',
        'params' => ['controller' => ProductsController::class, 'method' => 'delete'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.ProductSingle' => [
        'slug' => '/api/products/{$id}',
        'params' => ['controller' => ProductsController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Categories
    // =====================================================
    'RokaStudio.RestApi.Categories' => [
        'slug' => '/api/categories',
        'params' => ['controller' => CategoriesController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Categories.Create' => [
        'slug' => '/api/categories/create',
        'params' => ['controller' => CategoriesController::class, 'method' => 'create'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Categories.Update' => [
        'slug' => '/api/categories/update/{$id}',
        'params' => ['controller' => CategoriesController::class, 'method' => 'update'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Categories.Delete' => [
        'slug' => '/api/categories/delete/{$id}',
        'params' => ['controller' => CategoriesController::class, 'method' => 'delete'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.CategorySingle' => [
        'slug' => '/api/categories/{$id}',
        'params' => ['controller' => CategoriesController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Brands
    // =====================================================
    'RokaStudio.RestApi.Brands' => [
        'slug' => '/api/brands',
        'params' => ['controller' => BrandsController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Brands.Create' => [
        'slug' => '/api/brands/create',
        'params' => ['controller' => BrandsController::class, 'method' => 'create'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Brands.Update' => [
        'slug' => '/api/brands/update/{$id}',
        'params' => ['controller' => BrandsController::class, 'method' => 'update'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Brands.Delete' => [
        'slug' => '/api/brands/delete/{$id}',
        'params' => ['controller' => BrandsController::class, 'method' => 'delete'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.BrandSingle' => [
        'slug' => '/api/brands/{$id}',
        'params' => ['controller' => BrandsController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Orders
    // =====================================================
    'RokaStudio.RestApi.Orders' => [
        'slug' => '/api/orders',
        'params' => ['controller' => OrdersController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Orders.Update' => [
        'slug' => '/api/orders/update/{$id}',
        'params' => ['controller' => OrdersController::class, 'method' => 'update'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.OrderSingle' => [
        'slug' => '/api/orders/{$id}',
        'params' => ['controller' => OrdersController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Users
    // =====================================================
    'RokaStudio.RestApi.Users' => [
        'slug' => '/api/users',
        'params' => ['controller' => UsersController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Users.Create' => [
        'slug' => '/api/users/create',
        'params' => ['controller' => UsersController::class, 'method' => 'create'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Users.Update' => [
        'slug' => '/api/users/update/{$id}',
        'params' => ['controller' => UsersController::class, 'method' => 'update'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Users.Delete' => [
        'slug' => '/api/users/delete/{$id}',
        'params' => ['controller' => UsersController::class, 'method' => 'delete'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.UserSingle' => [
        'slug' => '/api/users/{$id}',
        'params' => ['controller' => UsersController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Pages
    // =====================================================
    'RokaStudio.RestApi.Pages' => [
        'slug' => '/api/pages',
        'params' => ['controller' => PagesController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.PageSingle' => [
        'slug' => '/api/pages/{$id}',
        'params' => ['controller' => PagesController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Currencies
    // =====================================================
    'RokaStudio.RestApi.Currencies' => [
        'slug' => '/api/currencies',
        'params' => ['controller' => CurrenciesController::class, 'method' => 'index'],
        'to_front' => false,
    ],

    // =====================================================
    // Deliveries
    // =====================================================
    'RokaStudio.RestApi.Deliveries' => [
        'slug' => '/api/deliveries',
        'params' => ['controller' => DeliveriesController::class, 'method' => 'index'],
        'to_front' => false,
    ],

    // =====================================================
    // Payments
    // =====================================================
    'RokaStudio.RestApi.Payments' => [
        'slug' => '/api/payments',
        'params' => ['controller' => PaymentsController::class, 'method' => 'index'],
        'to_front' => false,
    ],

    // =====================================================
    // Features
    // =====================================================
    'RokaStudio.RestApi.Features' => [
        'slug' => '/api/features',
        'params' => ['controller' => FeaturesController::class, 'method' => 'index'],
        'to_front' => false,
    ],

    // =====================================================
    // Blogs
    // =====================================================
    'RokaStudio.RestApi.Blogs' => [
        'slug' => '/api/blogs',
        'params' => ['controller' => BlogsController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.BlogSingle' => [
        'slug' => '/api/blogs/{$id}',
        'params' => ['controller' => BlogsController::class, 'method' => 'show'],
        'to_front' => false,
    ],

    // =====================================================
    // Feedbacks & Callbacks
    // =====================================================
    'RokaStudio.RestApi.Feedbacks' => [
        'slug' => '/api/feedbacks',
        'params' => ['controller' => FeedbacksController::class, 'method' => 'index'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Feedbacks.Create' => [
        'slug' => '/api/feedbacks/create',
        'params' => ['controller' => FeedbacksController::class, 'method' => 'create'],
        'to_front' => false,
    ],
    'RokaStudio.RestApi.Callbacks' => [
        'slug' => '/api/callbacks',
        'params' => ['controller' => FeedbacksController::class, 'method' => 'callbacks'],
        'to_front' => false,
    ],

];
