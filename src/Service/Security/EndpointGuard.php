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

/**
 * Prevents outgoing requests to loopback, link-local and cloud metadata addresses. Private networks (i.e. 10.0.0.0/8,
 * 172.16.0.0/12 or 192.168.0.0/16) are intentionally allowed since internal callbacks are a supported use case
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class EndpointGuard
{
    private const array BLOCKED_HOSTS = [
        'localhost',
        'localhost.localdomain',
        'ip6-localhost',
        'ip6-loopback',
        'host.docker.internal',
        'gateway.docker.internal',
        'metadata',
        'metadata.google.internal',
    ];

    private const array BLOCKED_NETWORKS = [
        '0.0.0.0/8',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '100.100.100.200/32',
        '168.63.129.16/32',
        '192.0.0.192/32',
        '::/128',
        '::1/128',
        'fe80::/10',
        'fd00:ec2::254/128',
    ];

    /**
     * Returns whether the host must not be requested. Only the host itself is checked, DNS names are not resolved, so a
     * custom DNS entry pointing to a blocked address is not detected. Use a firewall in case this must be prevented
     */
    public function isBlockedHost(string $host): bool
    {
        $host = strtolower(rtrim(trim(rawurldecode($host), '[]'), '.'));
        if (in_array($host, self::BLOCKED_HOSTS, true) || str_ends_with($host, '.localhost')) {
            return true;
        }

        $address = filter_var($host, FILTER_VALIDATE_IP) ? $host : $this->parseNumericAddress($host);

        return $address !== null && $this->isBlockedAddress($address);
    }

    private function isBlockedAddress(string $address): bool
    {
        $binary = inet_pton($address);
        if ($binary === false) {
            return true;
        }

        // check IPv4-mapped IPv6 addresses like ::ffff:127.0.0.1 as IPv4 address
        if (strlen($binary) === 16 && str_starts_with($binary, str_repeat("\0", 10) . "\xff\xff")) {
            $binary = substr($binary, 12);
        }

        foreach (self::BLOCKED_NETWORKS as $network) {
            [$subnet, $prefix] = explode('/', $network);
            $subnet = (string) inet_pton($subnet);

            if (strlen($subnet) === strlen($binary) && $this->getNetworkBits($binary, (int) $prefix) === $this->getNetworkBits($subnet, (int) $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function getNetworkBits(string $binary, int $prefix): string
    {
        $bits = implode('', array_map(static fn (string $byte): string => sprintf('%08b', ord($byte)), str_split($binary)));

        return substr($bits, 0, $prefix);
    }

    /**
     * HTTP clients accept also alternative IPv4 notations like 2130706433, 0x7f000001, 0177.0.0.1 or 127.1. We parse
     * them on our own since not every system resolver understands them
     */
    private function parseNumericAddress(string $host): ?string
    {
        $parts = explode('.', $host);
        if (count($parts) > 4) {
            return null;
        }

        $numbers = [];
        foreach ($parts as $part) {
            if (preg_match('/^0x[0-9a-f]{1,8}$/D', $part)) {
                $numbers[] = hexdec(substr($part, 2));
            } elseif (preg_match('/^0[0-7]{0,11}$/D', $part)) {
                $numbers[] = octdec($part);
            } elseif (preg_match('/^[1-9][0-9]{0,9}$/D', $part)) {
                $numbers[] = (int) $part;
            } else {
                return null;
            }
        }

        // the last number covers all remaining bytes
        $address = array_pop($numbers);
        if ($address >= 256 ** (4 - count($numbers))) {
            return null;
        }

        foreach ($numbers as $index => $number) {
            if ($number > 255) {
                return null;
            }

            $address += $number * 256 ** (3 - $index);
        }

        return (string) long2ip((int) $address);
    }
}
