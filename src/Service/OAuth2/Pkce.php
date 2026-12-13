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

/**
 * Proof Key for Code Exchange, we only support the S256 method
 *
 * @see https://www.rfc-editor.org/rfc/rfc7636
 */
final class Pkce
{
    public const string METHOD_S256 = 'S256';

    public function isValidChallenge(string $codeChallenge): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{43}$/D', $codeChallenge) === 1;
    }

    public function verify(string $codeVerifier, string $codeChallenge): bool
    {
        if (preg_match('/^[A-Za-z0-9._~-]{43,128}$/D', $codeVerifier) !== 1) {
            return false;
        }

        $expected = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        return hash_equals($expected, $codeChallenge);
    }
}
