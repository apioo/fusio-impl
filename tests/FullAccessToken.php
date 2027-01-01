<?php

namespace Fusio\Impl\Tests;

/**
 * The developer consumer token of the fixture holds only a part of the scopes of the user, like a token which was granted
 * to a third party app. This gives the token all scopes, like a token which the user receives on login
 */
trait FullAccessToken
{
    private function grantAllScopes(): void
    {
        $this->connection->update(
            'fusio_token',
            ['scope' => 'consumer,authorization,openid,foo,bar'],
            ['token' => substr(Authorization::DEVELOPER_CONSUMER, 7)]
        );
    }
}
