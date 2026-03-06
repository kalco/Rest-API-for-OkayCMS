<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Core\EntityFactory;
use Okay\Entities\FeedbacksEntity;
use Okay\Entities\CallbacksEntity;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class FeedbacksController
{
    const ENDPOINT = "/api/feedbacks";

    // ============================================================
    // GET /api/feedbacks  — requires manager auth
    // ============================================================
    public function index(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT, 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("feedback") &&
            !$apiHelper->authorizeManagerBasicAuth("feedback")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        /** @var FeedbacksEntity $feedbacksEntity */
        $feedbacksEntity = $entityFactory->get(FeedbacksEntity::class);

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));

        $filter = ['page' => $page, 'limit' => $limit];
        if (isset($_GET['processed'])) $filter['processed'] = (int)$_GET['processed'];

        $feedbacks = $feedbacksEntity->find($filter);
        $total     = $feedbacksEntity->count($filter);

        $result = array_map(fn($f) => [
            'id'        => (int)$f->id,
            'name'      => $f->name ?? '',
            'email'     => $f->email ?? '',
            'message'   => $f->message ?? '',
            'processed' => (bool)($f->processed ?? false),
            'date'      => $f->date ?? null,
            'ip'        => $f->ip ?? null,
        ], $feedbacks);

        $response = $apiHelper->returnPaginated($response, $result, $total, $page, $limit);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }

    // ============================================================
    // POST /api/feedbacks/create  — public, no manager auth needed
    // ============================================================
    public function create(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint(self::ENDPOINT . "/create", 'POST');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        $data = $apiHelper->getPostData();

        if ($error = $apiHelper->validateRequired($data, ['name', 'message'])) {
            return $apiHelper->returnError($response, 400, $error);
        }

        /** @var FeedbacksEntity $feedbacksEntity */
        $feedbacksEntity = $entityFactory->get(FeedbacksEntity::class);

        $feedback            = new \stdClass();
        $feedback->name      = trim($data['name']);
        $feedback->email     = trim($data['email'] ?? '');
        $feedback->message   = trim($data['message']);
        $feedback->processed = 0;
        $feedback->ip        = $apiHelper->getClientIp();

        $feedbackId = $feedbacksEntity->add($feedback);
        if (!$feedbackId) {
            return $apiHelper->returnError($response, 500, "Failed to submit feedback");
        }

        $response = $apiHelper->returnSuccess(
            $response,
            ['id' => $feedbackId],
            "Feedback submitted successfully",
            201
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 201, $start);
        return $response;
    }

    // ============================================================
    // GET /api/callbacks  — requires manager auth
    // ============================================================
    public function callbacks(
        Response $response,
        RestApiHelper $apiHelper,
        EntityFactory $entityFactory
    ) {
        $start = microtime(true);
        $apiHelper->handleCors();
        $apiHelper->setEndpoint("/api/callbacks", 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            return $apiHelper->returnError($response, 401, "Unauthorized");
        }

        if (!$apiHelper->authorizeManagerIfNeeded("feedback") &&
            !$apiHelper->authorizeManagerBasicAuth("feedback")) {
            return $apiHelper->returnError($response, 403, "Manager authentication required");
        }

        /** @var CallbacksEntity $callbacksEntity */
        $callbacksEntity = $entityFactory->get(CallbacksEntity::class);

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));

        $filter = ['page' => $page, 'limit' => $limit];
        if (isset($_GET['viewed'])) $filter['viewed'] = (int)$_GET['viewed'];

        $callbacks = $callbacksEntity->find($filter);
        $total     = $callbacksEntity->count($filter);

        $result = array_map(fn($c) => [
            'id'     => (int)$c->id,
            'name'   => $c->name ?? '',
            'phone'  => $c->phone ?? '',
            'viewed' => (bool)($c->viewed ?? false),
            'date'   => $c->date ?? null,
            'ip'     => $c->ip ?? null,
        ], $callbacks);

        $response = $apiHelper->returnPaginated($response, $result, $total, $page, $limit);
        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }
}
