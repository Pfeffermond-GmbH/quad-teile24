<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\BusinessDomainBundle;

/**
 * The tables of Pickware packages that do not depend on this bundle, so their own classes cannot declare them.
 */
#[TableBusinessDomain('pickware_analytics_custom_metric', Domain::System)]
#[TableBusinessDomain('pickware_analytics_dashboard', Domain::System)]
#[TableBusinessDomain('pickware_analytics_dashboard_report', Domain::System)]
#[TableBusinessDomain('pickware_analytics_dirty_day', Domain::System)]
#[TableBusinessDomain('pickware_analytics_frozen_value', Domain::System)]
#[TableBusinessDomain('pickware_analytics_metric_usage', Domain::System)]
#[TableBusinessDomain('pickware_analytics_parked_subject', Domain::System)]
#[TableBusinessDomain('pickware_analytics_pending_subject', Domain::System)]
#[TableBusinessDomain('pickware_analytics_recorder_generation', Domain::System)]
#[TableBusinessDomain('pickware_analytics_report', Domain::System)]
#[TableBusinessDomain('pickware_analytics_subscription', Domain::System)]
#[TableBusinessDomain('pickware_exchange_rate_import_log', Domain::Accounting)]
#[TableBusinessDomain('pickware_locking_lock', Domain::System)]
#[TableBusinessDomain('pickware_shopware_extensions_order_configuration', Domain::Fulfilment)]
#[TableBusinessDomain('pickware_usage_telemetry_outbox', Domain::System)]
#[TableBusinessDomain('pickware_wrapped_slice', Domain::System)]
class IndependentPackageTableBusinessDomains {}
