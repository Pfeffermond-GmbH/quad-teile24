<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use DateTimeImmutable;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Every request to the Pickware AI agents platform goes through this client, and no call site signs
 * by itself. Almost all of them are signed with the per-shop HMAC secret the platform authenticates
 * the shop by; enrolment is the exception, because it is the call that establishes that secret.
 */
class AgentsHttpClient
{
    private const CONNECT_TIMEOUT_IN_SECONDS = 5;

    // The runtime versions every route by this header and reads each request body in the shape it
    // names. It also names the UI message shape the administration renders a stored run in, so it is
    // kept in step with `chatApiVersion` in `src/Administration/chat/chat-api.js`, which that renderer
    // parses.
    private const API_VERSION_HEADER = 'X-Pickware-Api-Version';
    private const API_VERSION = '2026-10-08';

    public function __construct(
        #[Autowire(service: 'pickware_ai.agents_platform_http_client')]
        private readonly ClientInterface $client,
        private readonly AgentsRequestSigner $signer,
    ) {}

    /**
     * How long a request with the given timeout can block in total, which a caller budgeting for one
     * has to allow for: the connect phase is charged on top of the timeout it asks for.
     */
    public function maximumRequestDurationInSeconds(int $timeoutInSeconds): int
    {
        return $timeoutInSeconds + self::CONNECT_TIMEOUT_IN_SECONDS;
    }

    /**
     * @param array<string, string> $additionalHeaders
     *
     * @throws AgentsRequestSigningException
     * @throws GuzzleException
     */
    public function sendSignedRequest(
        string $method,
        string $url,
        string $requestBody,
        int $timeoutInSeconds,
        array $additionalHeaders = [],
    ): ResponseInterface {
        return $this->send(
            $method,
            $url,
            $requestBody,
            $timeoutInSeconds,
            [
                ...$additionalHeaders,
                ...$this->signer->signTimestampedRequest($method, $url, $requestBody, new DateTimeImmutable()),
            ],
        );
    }

    /**
     * Sends without a signature, which only the tenant configuration endpoint accepts.
     *
     * That call establishes the signing secret, so there is nothing to sign with yet and signing
     * with the secret its own body carries would prove nothing. The controller authenticates it by
     * checking the shop's licence and the integration credentials in the body instead.
     *
     * @throws GuzzleException
     */
    public function sendUnsignedRequest(
        string $method,
        string $url,
        string $requestBody,
        int $timeoutInSeconds,
    ): ResponseInterface {
        return $this->send($method, $url, $requestBody, $timeoutInSeconds, []);
    }

    /**
     * @param array<string, string> $headers
     */
    private function send(
        string $method,
        string $url,
        string $requestBody,
        int $timeoutInSeconds,
        array $headers,
    ): ResponseInterface {
        return $this->client->request($method, $url, [
            'connect_timeout' => self::CONNECT_TIMEOUT_IN_SECONDS,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                self::API_VERSION_HEADER => self::API_VERSION,
                ...$headers,
            ],
            'body' => $requestBody,
            'http_errors' => false,
            'timeout' => $timeoutInSeconds,
        ]);
    }
}
