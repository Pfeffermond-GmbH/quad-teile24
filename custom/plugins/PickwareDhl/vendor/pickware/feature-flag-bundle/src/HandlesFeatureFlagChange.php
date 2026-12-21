<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\FeatureFlagBundle;

use Attribute;

/**
 * Declares which feature flag a FeatureFlagChangeHandler reacts to. Repeat the attribute to react to multiple feature
 * flags. The FeatureFlagChangeNotifier reads this declaration and only invokes the handler for changes of the
 * declared feature flag(s), so a handler never has to check the feature flag name itself.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class HandlesFeatureFlagChange
{
    public function __construct(public readonly string $featureFlagName) {}
}
