<?php

namespace Fusio\Impl\Tests\Service\Webhook;

use Fusio\Impl\Service\Security\EndpointGuard;
use Fusio\Impl\Service\Webhook\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PSX\Http\Exception\BadRequestException;

class ValidatorUrlTest extends TestCase
{
    #[DataProvider('blockedProvider')]
    public function testBlocked(string $url): void
    {
        $this->expectException(BadRequestException::class);
        $this->assertUrl($url);
    }

    /**
     * @return list<array{string}>
     */
    public static function blockedProvider(): array
    {
        return [
            ['http://localhost/'], ['http://LOCALHOST./'], ['http://foo.localhost/'], ['http://ip6-localhost/'],
            ['http://127.0.0.1/'], ['http://127.0.0.1:8080/hook'], ['http://0.0.0.0/'], ['http://[::1]/'],
            ['http://[::]/'], ['http://[::ffff:127.0.0.1]/'], ['http://169.254.169.254/latest/meta-data'],
            ['http://169.254.170.2/'], ['http://[fd00:ec2::254]/'], ['http://metadata.google.internal/'],
            ['http://metadata/'], ['http://100.100.100.200/'], ['http://168.63.129.16/'],
            ['http://host.docker.internal/'],
            ['http://127.0.0.2/'], ['http://127.1/'], ['http://2130706433/'], ['http://0x7f000001/'],
            ['http://2852039166/'], ['http://0177.0.0.1/'],['http://[0:0:0:0:0:0:0:1]/'], ['http://[::ffff:7f00:1]/'], ['http://[fe80::1]/'],
            ['file:///etc/passwd'], ['gopher://1.1.1.1/'], ['http://user:pw@8.8.8.8/'],
        ];
    }

    #[DataProvider('allowedProvider')]
    public function testAllowed(string $url): void
    {
        $this->assertUrl($url);
        $this->addToAssertionCount(1);
    }

    /**
     * @return list<array{string}>
     */
    public static function allowedProvider(): array
    {
        return [
            ['https://8.8.8.8:8443/hook'], ['http://10.0.0.1/hook'], ['http://192.168.1.1/hook'],
            ['http://172.16.0.1/hook'], ['https://www.fusio-project.org/ping'], ['http://[2001:db8::1]/'],
            ['http://not-resolvable.invalid/'], ['http://localhost.example.com/'],
        ];
    }

    private function assertUrl(string $url): void
    {
        $reflection = new \ReflectionClass(Validator::class);
        $validator = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('assertUrl');
        $reflection->getProperty('endpointGuard')->setValue($validator, new EndpointGuard());
        $method->invoke($validator, $url);
    }
}
