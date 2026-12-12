<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein <christoph.kappestein@gmail.com>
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

namespace Fusio\Impl\Service\Security;

use PSX\Uri\Exception\InvalidFormatException;
use PSX\Uri\Url;

/**
 * Strict parser for user provided redirect URLs. Browsers follow the WHATWG URL standard which differs from RFC 3986,
 * i.e. a backslash is treated as path delimiter. To prevent that the server validates a different host than the browser
 * visits we only accept URLs which both interpret in the same way
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class RedirectUri
{
    /**
     * @throws InvalidFormatException
     */
    public static function parse(string $uri): Url
    {
        // backslashes, whitespace and control characters are handled differently by browsers
        if (preg_match('/[\x00-\x20\x7F\\\\]/', $uri)) {
            throw new InvalidFormatException('Url contains invalid characters');
        }

        $url = Url::parse($uri);

        if (!in_array(strtolower($url->getScheme()), ['http', 'https'], true)) {
            throw new InvalidFormatException('Url must use the http or https scheme');
        }

        // allow only a plain host and port, this especially excludes user info and encoded or unicode characters
        if (!preg_match('/^(\[[0-9a-f:.]+\]|[a-z0-9._-]+)(:[0-9]+)?$/iD', $url->getAuthority())) {
            throw new InvalidFormatException('Url contains an invalid authority');
        }

        return $url;
    }
}
