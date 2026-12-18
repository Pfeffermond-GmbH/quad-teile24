<?php declare(strict_types=1);

namespace OvrMultiTracker\Entity\SalesChannelExtendedAnalytics;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

class SalesChannelExtendedAnalyticsDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'sales_channel_extended_analytics';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getCollectionClass(): string
    {
        return SalesChannelExtendedAnalyticsCollection::class;
    }

    public function getEntityClass(): string
    {
        return SalesChannelExtendedAnalyticsEntity::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new FkField('sales_channel_id', 'salesChannelId', SalesChannelDefinition::class))->addFlags(new Required()),
            new IntField('privacy_mode', 'privacyMode'),
            new BoolField('google_analytics_four', 'googleAnalyticsFour'),
            new StringField('google_analytics_four_id', 'googleAnalyticsFourId'),
            new BoolField('google_analytics_four_active', 'googleAnalyticsFourActive'),
            new StringField('google_analytics_universal_id', 'googleAnalyticsUniversalId'),
            new BoolField('google_analytics_universal_active', 'googleAnalyticsUniversalActive'),
            new StringField('google_tag_manager_id', 'googleTagManagerId'),
            new BoolField('google_tag_manager_active', 'googleTagManagerActive'),
            new BoolField('google_tag_manager_data_layer_active', 'googleTagManagerDataLayerActive'),
            new StringField('google_optimize_id', 'googleOptimizeId'),
            new BoolField('google_optimize_active', 'googleOptimizeActive'),
            new StringField('google_ads_conversion_id', 'googleAdsConversionId'),
            new StringField('google_ads_conversion_label', 'googleAdsConversionLabel'),
            new BoolField('google_ads_conversion_active', 'googleAdsConversionActive'),
            new StringField('hotjar_id', 'hotjarId'),
            new BoolField('hotjar_active', 'hotjarActive'),
            new StringField('facebook_pixel_id', 'facebookPixelId'),
            new BoolField('facebook_pixel_active', 'facebookPixelActive'),
            new StringField('microsoft_clarity_id', 'microsoftClarityId'),
            new BoolField('microsoft_clarity_active', 'microsoftClarityActive'),
            new StringField('bing_ads_uet_id', 'bingAdsUetId'),
            new BoolField('bing_ads_active', 'bingAdsActive'),
            new StringField('consent_manager_id', 'consentManagerId'),
            new BoolField('consent_manager_automatic', 'consentManagerAutomatic'),
            new StringField('usercentrics_id', 'usercentricsId'),
            new BoolField('usercentrics_draft', 'usercentricsDraft'),
            new BoolField('google_consent_mode_always_load', 'googleConsentModeAlwaysLoad'),
        ]);
    }
}