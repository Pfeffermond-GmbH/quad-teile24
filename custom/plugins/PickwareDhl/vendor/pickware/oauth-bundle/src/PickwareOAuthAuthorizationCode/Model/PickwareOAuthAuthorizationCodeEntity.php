<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model;

use DateTimeInterface;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\User\UserEntity;

class PickwareOAuthAuthorizationCodeEntity extends Entity
{
    use EntityIdTrait;

    protected string $codeHash;
    protected string $pickwareOAuthClientId;
    protected ?PickwareOAuthClientEntity $client = null;
    protected string $userId;
    protected ?UserEntity $user = null;

    /** @var list<string> */
    protected array $scopes;

    protected string $redirectUri;
    protected ?string $codeChallenge = null;
    protected ?string $codeChallengeMethod = null;
    protected DateTimeInterface $expiresAt;
    protected ?DateTimeInterface $revokedAt = null;

    public function getCodeHash(): string
    {
        return $this->codeHash;
    }

    public function setCodeHash(string $codeHash): void
    {
        $this->codeHash = $codeHash;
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

    public function getRedirectUri(): string
    {
        return $this->redirectUri;
    }

    public function setRedirectUri(string $redirectUri): void
    {
        $this->redirectUri = $redirectUri;
    }

    public function getCodeChallenge(): ?string
    {
        return $this->codeChallenge;
    }

    public function setCodeChallenge(?string $codeChallenge): void
    {
        $this->codeChallenge = $codeChallenge;
    }

    public function getCodeChallengeMethod(): ?string
    {
        return $this->codeChallengeMethod;
    }

    public function setCodeChallengeMethod(?string $codeChallengeMethod): void
    {
        $this->codeChallengeMethod = $codeChallengeMethod;
    }

    public function getExpiresAt(): DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(DateTimeInterface $expiresAt): void
    {
        $this->expiresAt = $expiresAt;
    }

    public function getRevokedAt(): ?DateTimeInterface
    {
        return $this->revokedAt;
    }

    public function setRevokedAt(?DateTimeInterface $revokedAt): void
    {
        $this->revokedAt = $revokedAt;
    }
}
