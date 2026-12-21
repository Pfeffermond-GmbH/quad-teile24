<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model;

use DateTimeInterface;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\User\UserEntity;

class PickwareOAuthRefreshTokenEntity extends Entity
{
    use EntityIdTrait;

    protected string $tokenHash;
    protected string $accessTokenJti;
    protected string $pickwareOAuthClientId;
    protected ?PickwareOAuthClientEntity $client = null;
    protected string $userId;
    protected ?UserEntity $user = null;

    /** @var list<string> */
    protected array $scopes;

    protected ?DateTimeInterface $revokedAt = null;
    protected DateTimeInterface $expiresAt;

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function setTokenHash(string $tokenHash): void
    {
        $this->tokenHash = $tokenHash;
    }

    public function getAccessTokenJti(): string
    {
        return $this->accessTokenJti;
    }

    public function setAccessTokenJti(string $accessTokenJti): void
    {
        $this->accessTokenJti = $accessTokenJti;
    }

    public function getPickwareOAuthClientId(): string
    {
        return $this->pickwareOAuthClientId;
    }

    public function setPickwareOAuthClientId(string $pickwareOAuthClientId): void
    {
        $this->pickwareOAuthClientId = $pickwareOAuthClientId;
    }

    public function getClient(): PickwareOAuthClientEntity
    {
        if ($this->client === null) {
            throw new AssociationNotLoadedException('client', $this);
        }

        return $this->client;
    }

    public function setClient(PickwareOAuthClientEntity $client): void
    {
        $this->client = $client;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function setUserId(string $userId): void
    {
        $this->userId = $userId;
    }

    public function getUser(): UserEntity
    {
        if ($this->user === null) {
            throw new AssociationNotLoadedException('user', $this);
        }

        return $this->user;
    }

    public function setUser(UserEntity $user): void
    {
        $this->user = $user;
    }

    /**
     * @return list<string>
     */
    public function getScopes(): array
    {
        return $this->scopes;
    }

    /**
     * @param list<string> $scopes
     */
    public function setScopes(array $scopes): void
    {
        $this->scopes = $scopes;
    }

    public function getRevokedAt(): ?DateTimeInterface
    {
        return $this->revokedAt;
    }

    public function setRevokedAt(?DateTimeInterface $revokedAt): void
    {
        $this->revokedAt = $revokedAt;
    }

    public function getExpiresAt(): DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(DateTimeInterface $expiresAt): void
    {
        $this->expiresAt = $expiresAt;
    }
}
