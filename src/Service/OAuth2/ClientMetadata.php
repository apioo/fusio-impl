<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Fusio\Impl\Service\OAuth2;

use Fusio\Impl\Table;

/**
 * OAuth2 client information of a dynamically registered app which is stored in the app metadata
 */
final class ClientMetadata
{
    public const string KEY = 'oauth_client';

    private const array LOOPBACK_HOSTS = ['127.0.0.1', 'localhost', '[::1]'];

    /**
     * @param list<string> $redirectUris
     */
    public function encode(array $redirectUris): string
    {
        return (string) json_encode([self::KEY => [
            'token_endpoint_auth_method' => 'none',
            'redirect_uris' => $redirectUris,
        ]]);
    }

    public function isPublicClient(Table\Generated\AppRow $app): bool
    {
        return ($this->decode($app)['token_endpoint_auth_method'] ?? null) === 'none';
    }

    public function isRegisteredRedirectUri(Table\Generated\AppRow $app, ?string $redirectUri): bool
    {
        if (empty($redirectUri)) {
            return false;
        }

        foreach ($this->decode($app)['redirect_uris'] ?? [] as $registered) {
            // the port of a loopback redirect uri can change on every request
            // see https://www.rfc-editor.org/rfc/rfc8252#section-7.3
            if ($this->removeLoopbackPort($registered) === $this->removeLoopbackPort($redirectUri)) {
                return true;
            }
        }

        return false;
    }

    public function isLoopbackHost(string $host): bool
    {
        return in_array($host, self::LOOPBACK_HOSTS, true);
    }

    private function removeLoopbackPort(string $uri): string
    {
        $hosts = implode('|', array_map(static fn (string $host) => preg_quote($host, '~'), self::LOOPBACK_HOSTS));

        return (string) preg_replace('~^(http://(?:' . $hosts . ')):\d+(?=[/?]|$)~', '$1', $uri);
    }

    /**
     * @return array{token_endpoint_auth_method?: string, redirect_uris?: list<string>}
     */
    private function decode(Table\Generated\AppRow $app): array
    {
        $metadata = json_decode((string) $app->getMetadata(), true);
        $client = is_array($metadata) ? ($metadata[self::KEY] ?? null) : null;

        return is_array($client) ? $client : [];
    }
}
