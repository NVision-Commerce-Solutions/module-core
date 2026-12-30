<?php

declare(strict_types=1);

namespace Commerce365\Core\Service\Request;

use Commerce365\Core\Service\Response\ProcessResponse;
use GuzzleHttp\Exception\GuzzleException;

class Get
{
    private const CONNECT_TIMEOUT_SECONDS = 5;
    private const TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly GetClient $getClient,
        private readonly ProcessResponse $processResponse
    ) {}

    /**
     * @throws GuzzleException
     */
    public function execute($endpoint, $query, ?int $storeId = null): array
    {
        $client = $this->getClient->execute($storeId);

        if (!$client) {
            return [];
        }

        $response = $client->get($endpoint, [
            'query' => $query,
            'connect_timeout' => self::CONNECT_TIMEOUT_SECONDS,
            'timeout' => self::TIMEOUT_SECONDS,
        ]);

        return $this->processResponse->execute($response);
    }
}
