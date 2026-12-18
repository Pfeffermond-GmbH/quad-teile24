<?php


namespace OvrMultiTracker\Entity\SalesChannelExtendedAnalytics;


use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelAnalytics\SalesChannelAnalyticsEntity;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

class SalesChannelExtendedAnalyticsEntity extends Entity
{
    use EntityIdTrait;

    protected $salesChannel;
    protected $privacyMode;
    protected $googleAnalyticsFour;
    protected $googleAnalyticsUniversalId;
    protected $googleAnalyticsUniversalActive;
    protected $googleAnalyticsFourId;
    protected $googleAnalyticsFourActive;
    protected $googleTagManagerId;
    protected $googleTagManagerActive;
    protected $googleTagManagerDataLayerActive;
    protected $googleOptimizeId;
    protected $googleOptimizeActive;
    protected $googleAdsConversionLabel;
    protected $googleAdsConversionId;
    protected $googleAdsConversionActive;
    protected $hotjarId;
    protected $hotjarActive;
    protected $facebookPixelId;
    protected $facebookPixelActive;
    protected $microsoftClarityId;
    protected $microsoftClarityActive;
    protected $bingAdsUetId;
    protected $bingAdsActive;
    protected $consentManagerId;
    protected $consentManagerAutomatic;
    protected $usercentricsId;
    protected $usercentricsDraft;
    protected $googleConsentModeAlwaysLoad;

    /**
     * @return SalesChannelEntity
     */
    public function getSalesChannel(): SalesChannelEntity
    {
        return $this->salesChannel;
    }

    /**
     * @param SalesChannelEntity $salesChannel
     */
    public function setSalesChannel(SalesChannelEntity $salesChannel): void
    {
        $this->salesChannel = $salesChannel;
    }

    /**
     * @return int
     */
    public function getPrivacyMode(): int
    {
        return $this->privacyMode;
    }

    /**
     * @param int $privacyMode
     */
    public function setPrivacyMode(int $privacyMode): void
    {
        $this->privacyMode = $privacyMode;
    }

    /**
     * @return mixed
     */
    public function getGoogleAnalyticsUniversalId()
    {
        return $this->googleAnalyticsUniversalId;
    }

    /**
     * @param mixed $googleAnalyticsUniversalId
     */
    public function setGoogleAnalyticsUniversalId($googleAnalyticsUniversalId): void
    {
        $this->googleAnalyticsUniversalId = $googleAnalyticsUniversalId;
    }

    /**
     * @return mixed
     */
    public function isGoogleAnalyticsUniversalActive()
    {
        return $this->googleAnalyticsUniversalActive;
    }

    /**
     * @param mixed $googleAnalyticsUniversalActive
     */
    public function setGoogleAnalyticsUniversalActive($googleAnalyticsUniversalActive): void
    {
        $this->googleAnalyticsUniversalActive = $googleAnalyticsUniversalActive;
    }

    /**
     * @return mixed
     */
    public function getGoogleAnalyticsFourId()
    {
        return $this->googleAnalyticsFourId;
    }

    /**
     * @param mixed $googleAnalyticsFourId
     */
    public function setGoogleAnalyticsFourId($googleAnalyticsFourId): void
    {
        $this->googleAnalyticsFourId = $googleAnalyticsFourId;
    }

    /**
     * @return mixed
     */
    public function isGoogleAnalyticsFourActive()
    {
        return $this->googleAnalyticsFourActive;
    }

    /**
     * @param mixed $googleAnalyticsFourActive
     */
    public function setGoogleAnalyticsFourActive($googleAnalyticsFourActive): void
    {
        $this->googleAnalyticsFourActive = $googleAnalyticsFourActive;
    }

    /**
     * @return bool
     */
    public function isGoogleAnalyticsFour(): bool
    {
        return $this->googleAnalyticsFour;
    }

    /**
     * @param bool $googleAnalyticsFour
     */
    public function setGoogleAnalyticsFour(bool $googleAnalyticsFour): void
    {
        $this->googleAnalyticsFour = $googleAnalyticsFour;
    }


    /**
     * @return string
     */
    public function getGoogleTagManagerId(): string
    {
        return $this->googleTagManagerId;
    }

    /**
     * @param string $googleTagManagerId
     */
    public function setGoogleTagManagerId(string $googleTagManagerId): void
    {
        $this->googleTagManagerId = $googleTagManagerId;
    }

    /**
     * @return mixed
     */
    public function getGoogleTagManagerDataLayerActive()
    {
        return $this->googleTagManagerDataLayerActive;
    }

    /**
     * @param mixed $googleTagManagerDataLayerActive
     */
    public function setGoogleTagManagerDataLayerActive($googleTagManagerDataLayerActive): void
    {
        $this->googleTagManagerDataLayerActive = $googleTagManagerDataLayerActive;
    }

    /**
     * @return string
     */
    public function getGoogleOptimizeId(): string
    {
        return $this->googleOptimizeId;
    }

    /**
     * @param string $googleOptimizeId
     */
    public function setGoogleOptimizeId(string $googleOptimizeId): void
    {
        $this->googleOptimizeId = $googleOptimizeId;
    }

    /**
     * @return string
     */
    public function getGoogleAdsConversionLabel(): string
    {
        return $this->googleAdsConversionLabel;
    }

    /**
     * @param string $googleAdsConversionLabel
     */
    public function setGoogleAdsConversionLabel(string $googleAdsConversionLabel): void
    {
        $this->googleAdsConversionLabel = $googleAdsConversionLabel;
    }

    /**
     * @return string
     */
    public function getGoogleAdsConversionId(): string
    {
        return $this->googleAdsConversionId;
    }

    /**
     * @param string $googleAdsConversionId
     */
    public function setGoogleAdsConversionId(string $googleAdsConversionId): void
    {
        $this->googleAdsConversionId = $googleAdsConversionId;
    }

    /**
     * @return string
     */
    public function getHotjarId(): string
    {
        return $this->hotjarId;
    }

    /**
     * @param string $hotjarId
     */
    public function setHotjarId(string $hotjarId): void
    {
        $this->hotjarId = $hotjarId;
    }

    /**
     * @return string
     */
    public function getFacebookPixelId(): string
    {
        return $this->facebookPixelId;
    }

    /**
     * @param string $facebookPixelId
     */
    public function setFacebookPixelId(string $facebookPixelId): void
    {
        $this->facebookPixelId = $facebookPixelId;
    }

    /**
     * @return string
     */
    public function getMicrosoftClarityId(): string
    {
        return $this->microsoftClarityId;
    }

    /**
     * @param string $microsoftClarityId
     */
    public function setMicrosoftClarityId(string $microsoftClarityId): void
    {
        $this->microsoftClarityId = $microsoftClarityId;
    }

    /**
     * @return bool
     */
    public function isGoogleTagManagerActive(): bool
    {
        return $this->googleTagManagerActive;
    }

    /**
     * @param bool $googleTagManagerActive
     */
    public function setGoogleTagManagerActive(bool $googleTagManagerActive): void
    {
        $this->googleTagManagerActive = $googleTagManagerActive;
    }

    /**
     * @return bool
     */
    public function isGoogleOptimizeActive(): bool
    {
        return $this->googleOptimizeActive;
    }

    /**
     * @param bool $googleOptimizeActive
     */
    public function setGoogleOptimizeActive(bool $googleOptimizeActive): void
    {
        $this->googleOptimizeActive = $googleOptimizeActive;
    }

    /**
     * @return bool
     */
    public function isHotjarActive(): bool
    {
        return $this->hotjarActive;
    }

    /**
     * @param bool $hotjarActive
     */
    public function setHotjarActive(bool $hotjarActive): void
    {
        $this->hotjarActive = $hotjarActive;
    }

    /**
     * @return bool
     */
    public function isFacebookPixelActive(): bool
    {
        return $this->facebookPixelActive;
    }

    /**
     * @param bool $facebookPixelActive
     */
    public function setFacebookPixelActive(bool $facebookPixelActive): void
    {
        $this->facebookPixelActive = $facebookPixelActive;
    }

    /**
     * @return bool
     */
    public function isMicrosoftClarityActive(): bool
    {
        return $this->microsoftClarityActive;
    }

    /**
     * @param bool $microsoftClarityActive
     */
    public function setMicrosoftClarityActive(bool $microsoftClarityActive): void
    {
        $this->microsoftClarityActive = $microsoftClarityActive;
    }

    /**
     * @return bool
     */
    public function isGoogleAdsConversionActive(): bool
    {
        return $this->googleAdsConversionActive;
    }

    /**
     * @param bool $googleAdsConversionActive
     */
    public function setGoogleAdsConversionActive(bool $googleAdsConversionActive): void
    {
        $this->googleAdsConversionActive = $googleAdsConversionActive;
    }

    /**
     * @return string
     */
    public function getBingAdsUetId(): string
    {
        return $this->bingAdsUetId;
    }

    /**
     * @param string $bingAdsUetId
     */
    public function setBingAdsUetId(string $bingAdsUetId): void
    {
        $this->bingAdsUetId = $bingAdsUetId;
    }

    /**
     * @return bool
     */
    public function isBingAdsActive(): bool
    {
        return $this->bingAdsActive;
    }

    /**
     * @param bool $bingAdsActive
     */
    public function setBingAdsActive(bool $bingAdsActive): void
    {
        $this->bingAdsActive = $bingAdsActive;
    }

    /**
     * @return mixed
     */
    public function getConsentManagerId()
    {
        return $this->consentManagerId;
    }

    /**
     * @param mixed $consentManagerId
     */
    public function setConsentManagerId($consentManagerId): void
    {
        $this->consentManagerId = $consentManagerId;
    }

    /**
     * @return mixed
     */
    public function getConsentManagerAutomatic()
    {
        return $this->consentManagerAutomatic;
    }

    /**
     * @param mixed $consentManagerAutomatic
     */
    public function setConsentManagerAutomatic($consentManagerAutomatic): void
    {
        $this->consentManagerAutomatic = $consentManagerAutomatic;
    }

    /**
     * @return mixed
     */
    public function getUsercentricsId()
    {
        return $this->usercentricsId;
    }

    /**
     * @param mixed $usercentricsId
     */
    public function setUsercentricsId($usercentricsId): void
    {
        $this->usercentricsId = $usercentricsId;
    }

    /**
     * @return mixed
     */
    public function getUsercentricsDraft()
    {
        return $this->usercentricsDraft;
    }

    /**
     * @param mixed $usercentricsDraft
     */
    public function setUsercentricsDraft($usercentricsDraft): void
    {
        $this->usercentricsDraft = $usercentricsDraft;
    }

    /**
     * @return mixed
     */
    public function getGoogleConsentModeAlwaysLoad()
    {
        return $this->googleConsentModeAlwaysLoad;
    }

    /**
     * @param mixed $googleConsentModeAlwaysLoad
     */
    public function setGoogleConsentModeAlwaysLoad($googleConsentModeAlwaysLoad): void
    {
        $this->googleConsentModeAlwaysLoad = $googleConsentModeAlwaysLoad;
    }
}