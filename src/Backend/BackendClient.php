<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use VeraTag\Bolt\Bootstrap\GeneratedBuildConfig;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonEncoder;

final readonly class BackendClient
{
    public function __construct(
        private HttpClientInterface $http,
        private JsonEncoder $encoder,
    ) {
    }

    public function request(BackendRequest $request): BackendResponse
    {
        $parts = parse_url($request->endpoint);
        $base = parse_url(GeneratedBuildConfig::BACKEND_BASE_URL);
        if ($parts === false || ($parts['scheme'] ?? null) !== 'https' || ($parts['host'] ?? null) !== $base['host'] || isset($parts['port'], $parts['user']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || isset($parts['port'])) {
            throw IntegrationError::invalid('backend URL');
        }
        $path = $parts['path'] ?? '';
        $prefix = $base['path'] . '/cms-integrations/';
        $endpoint = str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : '';
        if (!in_array($endpoint, ['pull-synchronization', 'push-api', 'push-api/enabled', 'visitor-disclosure-language-settings', 'render-script'], true) || ($endpoint !== 'render-script' && isset($parts['query'])) || ($endpoint === 'render-script' && preg_match('/\Aversion=[A-Za-z0-9._~%+-]+\z/D', $parts['query'] ?? '') !== 1)) {
            throw IntegrationError::invalid('backend endpoint');
        }
        if (trim($request->credential) === '') {
            throw new IntegrationError('veratag_missing_key', 'An API key is required.');
        }
        $headers = ['Accept' => $endpoint === 'render-script' ? 'application/javascript' : 'application/json', 'Authorization' => 'Bearer ' . $request->credential, 'X-Cms-Plugin-Channel-Type' => 'channel:type:cms:boltcms', 'X-Cms-Plugin-Version' => GeneratedBuildConfig::VERSION];
        $options = ['headers' => $headers, 'max_redirects' => 0, 'timeout' => 20.0, 'max_duration' => 20.0, 'verify_peer' => true, 'verify_host' => true];
        if ($request->body !== null) {
            $options['headers']['Content-Type'] = 'application/json';
            $options['body'] = $this->encoder->encode($request->body);
        }
        try {
            $response = $this->http->request($request->method->value, $request->endpoint, $options);
            $status = $response->getStatusCode();
            if ($endpoint !== 'render-script') {
                return new BackendResponse($status, $response->getContent(false));
            }
            $bytes = '';
            foreach ($this->http->stream($response) as $chunk) {
                $bytes .= $chunk->getContent();
                if (strlen($bytes) > 1048576) {
                    $response->cancel();
                    throw new IntegrationError('veratag_renderer_size', 'Renderer exceeds 1 MiB.');
                }
            }
            return new BackendResponse($status, $bytes);
        } catch (TransportExceptionInterface) {
            return new BackendResponse(0, '', 'HTTPS request failed.');
        }
    }
}
