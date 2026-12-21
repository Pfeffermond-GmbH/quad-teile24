<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeEntity;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenEntity;
use function Pickware\ShopwareExtensionsBundle\VersionCheck\minimumShopwareVersion;

class OAuthGrantEligibility
{
    public function allowsGrant(PickwareOAuthAuthorizationCodeEntity|PickwareOAuthRefreshTokenEntity $grant): bool
    {
        $user = $grant->getUser();
        // Before 6.7.13.0 Shopware created users with active = 0 and ignored it during authentication.
        if (!$user->getActive() && minimumShopwareVersion('6.7.13.0')) {
            return false;
        }

        return $user->getLastUpdatedPasswordAt() === null || $user->getLastUpdatedPasswordAt() <= $grant->getCreatedAt();
    }
}
