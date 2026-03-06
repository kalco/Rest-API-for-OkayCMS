<?php

namespace Okay\Modules\RokaStudio\RestApi\Controllers;

use Okay\Core\Response;
use Okay\Modules\RokaStudio\RestApi\Helpers\RestApiHelper;

class HealthController
{
    const ENDPOINT = "/api/health";

    /**
     * GET /api/health
     */
    public function health(
        Response $response,
        RestApiHelper $apiHelper
    ) {
        $start = microtime(true);

        // CORS
        $apiHelper->handleCors();

        $apiHelper->setEndpoint(self::ENDPOINT, 'GET');

        $key = $apiHelper->authorizeForCurrentRequest();
        if (!$key) {
            $response = $apiHelper->returnError(
                $response,
                401,
                "Unauthorized: Invalid or missing API key"
            );

            $apiHelper->autoLog(null, $apiHelper->getResponseContentString($response), 401, $start);
            return $response;
        }

        if (!$apiHelper->checkRateLimit($key)) {
            $response = $apiHelper->returnError(
                $response,
                429,
                "Rate limit exceeded"
            );

            $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 429, $start);
            return $response;
        }

        $data = [
            'message' => 'API is healthy',
            'time'    => date('Y-m-d H:i:s'),
            'name'    => $key->name,
            'key_id'  => $key->id,
            'methods' => $key->allowed_methods,
            'ip'      => $apiHelper->getClientIp(),
            'lang'    => $apiHelper->getLangLabel(),
        ];

        $response = $apiHelper->returnSuccess(
            $response,
            $data,
            "Health OK",
            200
        );

        $apiHelper->autoLog($key, $apiHelper->getResponseContentString($response), 200, $start);
        return $response;
    }
}
