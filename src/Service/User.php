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

namespace Fusio\Impl\Service;

use Fusio\Engine\Identity\UserInfo;
use Fusio\Impl\Authorization\UserContext;
use Fusio\Impl\Event\User\ChangedPasswordEvent;
use Fusio\Impl\Event\User\ChangedStatusEvent;
use Fusio\Impl\Event\User\CreatedEvent;
use Fusio\Impl\Event\User\DeletedEvent;
use Fusio\Impl\Event\User\UpdatedEvent;
use Fusio\Impl\Service;
use Fusio\Impl\Table;
use Fusio\Model;
use Fusio\Model\Backend\AccountChangePassword;
use Fusio\Model\Backend\UserCreate;
use Fusio\Model\Backend\UserUpdate;
use Psr\EventDispatcher\EventDispatcherInterface;
use PSX\DateTime\LocalDateTime;
use PSX\Http\Exception as StatusCode;
use PSX\Json\Parser;

/**
 * User
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class User
{
    public function __construct(
        private Table\User $userTable,
        private Table\Scope $scopeTable,
        private Table\User\Scope $userScopeTable,
        private Table\Role\Scope $roleScopeTable,
        private Table\Role $roleTable,
        private Service\Config $configService,
        private User\Validator $validator,
        private EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function create(UserCreate $user, UserContext $context): int
    {
        $this->validator->assert($user, $context->getTenantId());

        $roleId = $user->getRoleId();
        $this->validator->assertAssignableRole($roleId, $context);

        try {
            $this->userTable->beginTransaction();

            $password = $user->getPassword();

            $row = new Table\Generated\UserRow();
            $row->setTenantId($context->getTenantId());
            $row->setRoleId($roleId);
            $row->setPlanId($user->getPlanId());
            $row->setIdentityId(null);
            $row->setStatus($user->getStatus() ?? Table\User::STATUS_DISABLED);
            $row->setName($user->getName());
            $row->setEmail($user->getEmail());
            $row->setPassword($password !== null ? \password_hash($password, PASSWORD_DEFAULT) : null);
            $row->setPoints($this->configService->getInt('points_default') ?: null);
            $row->setMetadata($user->getMetadata() !== null ? Parser::encode($user->getMetadata()) : null);
            $row->setDate(LocalDateTime::now());
            $this->userTable->create($row);

            $userId = $this->userTable->getLastInsertId();
            $user->setId($userId);

            // add scopes
            $this->insertScopesByRole($userId, $roleId);

            $this->userTable->commit();
        } catch (\Throwable $e) {
            $this->userTable->rollBack();

            throw $e;
        }

        $this->eventDispatcher->dispatch(new CreatedEvent($user, $context));

        return $userId;
    }

    public function createRemote(Table\Generated\IdentityRow $identity, UserInfo $userInfo, UserContext $context): int
    {
        $existing = $this->userTable->findRemoteUser($context->getTenantId(), $identity->getId(), $userInfo->getId());
        if ($existing instanceof Table\Generated\UserRow) {
            return $existing->getId();
        }

        if (!$identity->getAllowCreate()) {
            throw new StatusCode\BadRequestException('Provided user is not available');
        }

        // replace spaces with a dot
        $name = str_replace(' ', '_', $userInfo->getName());

        // remove @FQDN
        if (str_contains($name, '@')) {
            $name = (string) strstr($name, '@', true);
        }

        // check values
        $this->validator->assertName($name, $context->getTenantId());

        $email = $userInfo->getEmail();
        if (!empty($email)) {
            $this->validator->assertEmail($email, $context->getTenantId());
        }

        try {
            $this->userTable->beginTransaction();

            $roleId = $identity->getRoleId();
            if (!empty($roleId)) {
                $role = $this->roleTable->findOneByTenantAndId($context->getTenantId(), $roleId);
            } else {
                $role = $this->roleTable->findOneByTenantAndName($context->getTenantId(), $this->configService->getString('role_default'));
            }

            if (empty($role)) {
                throw new StatusCode\InternalServerErrorException('Invalid default role configured');
            }

            $roleId = $role->getId();

            // create user
            $row = new Table\Generated\UserRow();
            $row->setTenantId($context->getTenantId());
            $row->setRoleId($roleId);
            $row->setIdentityId($identity->getId());
            $row->setStatus(Table\User::STATUS_ACTIVE);
            $row->setRemoteId($userInfo->getId());
            $row->setName($name);
            $row->setEmail($email);
            $row->setPassword(null);
            $row->setPoints($this->configService->getInt('points_default') ?: null);
            $row->setDate(LocalDateTime::now());
            $this->userTable->create($row);

            $userId = $this->userTable->getLastInsertId();

            // add scopes
            $this->insertScopesByRole($userId, $roleId);

            $this->userTable->commit();
        } catch (\Throwable $e) {
            $this->userTable->rollBack();

            throw $e;
        }

        $user = new UserCreate();
        $user->setId($userId);
        $user->setName($name);
        $user->setEmail($email);

        $this->eventDispatcher->dispatch(new CreatedEvent($user, $context));

        return $userId;
    }

    public function update(string $userId, UserUpdate $user, UserContext $context): int
    {
        $existing = $this->userTable->findOneByIdentifier($context->getTenantId(), $userId);
        if (empty($existing)) {
            throw new StatusCode\NotFoundException('Could not find user');
        }

        if ($existing->getStatus() == Table\User::STATUS_DELETED) {
            throw new StatusCode\GoneException('User was deleted');
        }

        $this->validator->assert($user, $context->getTenantId(), $existing);

        $roleId = $user->getRoleId();
        if ($roleId !== null && $roleId !== $existing->getRoleId()) {
            $this->validator->assertAssignableRole($roleId, $context);
        }

        try {
            $this->userTable->beginTransaction();

            // update user
            $existing->setTenantId($context->getTenantId());
            $existing->setRoleId($user->getRoleId() ?? $existing->getRoleId());
            $existing->setPlanId($user->getPlanId() ?? $existing->getPlanId());
            $existing->setStatus($user->getStatus() ?? $existing->getStatus());
            $existing->setName($user->getName() ?? $existing->getName());
            $existing->setEmail($user->getEmail() ?? $existing->getEmail());
            $existing->setPoints($user->getPoints() ?? $existing->getPoints());
            $existing->setMetadata($user->getMetadata() !== null ? Parser::encode($user->getMetadata()) : null);
            $this->userTable->update($existing);

            $scopes = $user->getScopes();
            if ($scopes !== null) {
                // only scopes which are also assigned to the acting user can be assigned, this needs to be resolved
                // before we delete the existing scopes, since the acting user can be the user which is updated
                $validScopes = $this->scopeTable->getValidUserScopes($context->getTenantId(), $context->getUserId(), $scopes);

                // delete existing scopes
                $this->userScopeTable->deleteAllFromUser($existing->getId());

                // add scopes
                $this->insertScopes($context->getTenantId(), $existing->getId(), $validScopes);
            }

            $this->userTable->commit();
        } catch (\Throwable $e) {
            $this->userTable->rollBack();

            throw $e;
        }

        $this->eventDispatcher->dispatch(new UpdatedEvent($user, $existing, $context));

        return $existing->getId();
    }

    public function delete(string $userId, UserContext $context): int
    {
        $existing = $this->userTable->findOneByIdentifier($context->getTenantId(), $userId);
        if (empty($existing)) {
            throw new StatusCode\NotFoundException('Could not find user');
        }

        if ($existing->getStatus() == Table\User::STATUS_DELETED) {
            throw new StatusCode\GoneException('User was deleted');
        }

        $existing->setStatus(Table\User::STATUS_DELETED);
        $this->userTable->update($existing);

        $this->eventDispatcher->dispatch(new DeletedEvent($existing, $context));

        return $existing->getId();
    }

    public function changeStatus(int $userId, int $status, UserContext $context): void
    {
        $existing = $this->userTable->find($userId);
        if (empty($existing)) {
            throw new StatusCode\NotFoundException('Could not find user');
        }

        $oldStatus = $existing->getStatus();

        $existing->setStatus($status);
        $this->userTable->update($existing);

        $this->eventDispatcher->dispatch(new ChangedStatusEvent($userId, $oldStatus, $status, $context));
    }

    public function changePassword(AccountChangePassword $changePassword, UserContext $context): bool
    {
        $newPassword = $changePassword->getNewPassword();
        if (empty($newPassword)) {
            throw new StatusCode\BadRequestException('New password must not be empty');
        }

        $oldPassword = $changePassword->getOldPassword();
        if (empty($oldPassword)) {
            throw new StatusCode\BadRequestException('Old password must not be empty');
        }

        // check verify password
        if ($newPassword != $changePassword->getVerifyPassword()) {
            throw new StatusCode\BadRequestException('New password does not match the verify password');
        }

        // assert password complexity
        $this->validator->assertPassword($oldPassword);
        $this->validator->assertPassword($newPassword);

        // change password
        $result = $this->userTable->changePassword($context->getTenantId(), $context->getUserId(), $oldPassword, $newPassword);

        if ($result) {
            $this->eventDispatcher->dispatch(new ChangedPasswordEvent($changePassword, $context));

            return true;
        } else {
            throw new StatusCode\BadRequestException('Changing password failed');
        }
    }

    /**
     * @return list<string>
     */
    public function getAvailableScopes(int $userId, UserContext $context): array
    {
        return Table\Scope::getNames($this->userScopeTable->getAvailableScopes($context->getTenantId(), $userId));
    }

    /**
     * @param list<string> $scopes already validated against the scopes of the acting user
     */
    private function insertScopes(?string $tenantId, int $userId, array $scopes): void
    {
        $scopes = $this->scopeTable->getValidScopes($tenantId, $scopes);
        foreach ($scopes as $scope) {
            $row = new Table\Generated\UserScopeRow();
            $row->setUserId($userId);
            $row->setScopeId($scope->getId());
            $this->userScopeTable->create($row);
        }
    }

    private function insertScopesByRole(int $userId, int $roleId): void
    {
        $scopes = $this->roleScopeTable->getAvailableScopes($roleId);
        if (!empty($scopes)) {
            foreach ($scopes as $scope) {
                $row = new Table\Generated\UserScopeRow();
                $row->setUserId($userId);
                $row->setScopeId($scope['id']);
                $this->userScopeTable->create($row);
            }
        }
    }
}
