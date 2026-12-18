<?php


namespace OvrMultiTracker\Service;

use OvrMultiTracker\Entity\SalesChannelExtendedAnalytics\SalesChannelExtendedAnalyticsEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Storefront\Framework\Cookie\CookieProviderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Shopware\Core\Framework\Context;


class CookieProvider implements CookieProviderInterface
{
    /**
     * @var CookieProviderInterface
     */
    private $cookieProvider;


    private const GOOGLE_ANALYTICS_FOUR_COOKIE = [
        [
            'snippet_name' => 'cookie.googleAnalyticsFour',
            'snippet_description' => 'cookie.googleAnalyticsFourDescription',
            'cookie' => 'extended-analytics-google-analytics-four-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];

    private const GOOGLE_ANALYTICS_UNIVERSAL_COOKIE = [
        [
            'snippet_name' => 'cookie.googleAnalyticsUniversal',
            'snippet_description' => 'cookie.googleAnalyticsUniversalDescription',
            'cookie' => 'extended-analytics-google-analytics-universal-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];

    private const GOOGLE_TAGMANAGER_COOKIE = [
        [
            'snippet_name' => 'cookie.googleTagManager',
            'snippet_description' => 'cookie.googleTagManagerDescription',
            'cookie' => 'extended-analytics-google-tag-manager-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];
    private const GOOGLE_ADS_CONVERSION_COOKIE = [
        [
            'snippet_name' => 'cookie.googleAds',
            'snippet_description' => 'cookie.googleAdsDescription',
            'cookie' => 'extended-analytics-google-ads-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];
    private const GOOGLE_OPTIMIZE_COOKIE = [
        [
            'snippet_name' => 'cookie.googleOptimize',
            'snippet_description' => 'cookie.googleOptimizeDescription',
            'cookie' => 'extended-analytics-google-optimize-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];
    private const HOTJAR_COOKIE = [
        [
            'snippet_name' => 'cookie.hotjar',
            'snippet_description' => 'cookie.hotjarDescription',
            'cookie' => 'extended-analytics-hotjar-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];
    private const MICROSOFT_CLARITY_COOKIE = [
        [
            'snippet_name' => 'cookie.microsoftClarity',
            'snippet_description' => 'cookie.microsoftClarityDescription',
            'cookie' => 'extended-analytics-microsoft-clarity-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];
    private const FACEBOOK_PIXEL_COOKIE = [
        [
            'snippet_name' => 'cookie.facebookPixel',
            'snippet_description' => 'cookie.facebookPixelDescription',
            'cookie' => 'extended-analytics-facebook-pixel-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];

    private const BING_ADS_COOKIE = [
        [
            'snippet_name' => 'cookie.bingAds',
            'snippet_description' => 'cookie.bingAdsDescription',
            'cookie' => 'extended-analytics-bing-ads-enabled',
            'expiration' => "30",
            'value' => "1"
        ]
    ];


    /**
     * @var EntityRepository
     */
    private $extendedAnalyticsRepo;

    /**
     * @var ?Request
     */
    private $request;

    /**
     * @var SalesChannelExtendedAnalyticsEntity $extendedAnalytics
     */
    private $extendedAnalytics;

    public function __construct(CookieProviderInterface $cookieProvider,
                                EntityRepository        $extendedAnalyticsRepo,
                                RequestStack            $requestStack)
    {
        $this->cookieProvider = $cookieProvider;
        $this->extendedAnalyticsRepo = $extendedAnalyticsRepo;
        $this->request = $requestStack->getCurrentRequest();
    }

    private function initializeExtendedAnalytics()
    {
        $context = $this->request->get('sw-context');
        if (!$context) {
            $context = Context::createDefaultContext();
        }
        $salesChannelId = $this->request->get('sw-sales-channel-id');
        $criteria = (new Criteria())->addFilter(new EqualsFilter('salesChannelId', $salesChannelId));
        $this->extendedAnalytics = $this->extendedAnalyticsRepo->search($criteria, $context)->first();
    }

    public function getCookieGroups(): array
    {
        $this->initializeExtendedAnalytics();
        $groups = $this->cookieProvider->getCookieGroups();
        if (!$this->extendedAnalytics || $this->extendedAnalytics->getPrivacyMode() === 1) {
            return $groups;
        }

        foreach ($groups as $groupKey => $group) {
            if (!array_key_exists('entries', $group)) {
                $group['entries'] = [];
            }
            foreach ($group['entries'] as $cookieKey => $cookie) {
                if ($cookie['cookie'] === 'google-ads-enabled') {
                    unset($group['entries'][$cookieKey]);
                    $group['entries'] = array_values($group['entries']);
                    if (count($group['entries']) === 0) {
                        unset($groups[$groupKey]);
                    }
                    continue 2;
                }
            }
        }
        $groups = array_values($groups);

        $cookies = array_merge_recursive(
            $this->getGoogleAnalyticsFourCookie(),
            $this->getGoogleAnalyticsUniversalCookie(),
            $this->getGoogleTagManagerCookie(),
            $this->getGoogleOptimizeCookie(),
            $this->getGoogleAdsConversionCookie(),
            $this->getHotjarCookie(),
            $this->getFacebookPixelCookie(),
            $this->getMicrosoftClarityCookie(),
            $this->getBingAdsCookie()
        );
        return $this->createCookieGroups($cookies, $groups);
    }

    private function createCookieGroups(array $cookies, array $groups): array
    {
        $cookieGroups = [];
        foreach ($cookies as $group => $entries) {
            foreach ($groups as &$g) {
                if ($g['snippet_name'] === $group) {
                    array_push($g['entries'], ...$entries);
                    continue 2;
                }
            }
            $cookieGroups[] = [
                'snippet_name' => $group,
                'snippet_description' => $group . 'Description',
                'entries' => $entries
            ];
        }
        return array_merge_recursive($cookieGroups, $groups);
    }

    private function getGoogleAnalyticsFourCookie(): array
    {
        if (!$this->extendedAnalytics->isGoogleAnalyticsFourActive() || !$this->extendedAnalytics->getGoogleAnalyticsFourId()) {
            return [];
        }

        return [
            'cookie.groupStatistical' => self::GOOGLE_ANALYTICS_FOUR_COOKIE
        ];
    }

    private function getGoogleAnalyticsUniversalCookie(): array
    {
        if (!$this->extendedAnalytics->isGoogleAnalyticsUniversalActive() || !$this->extendedAnalytics->getGoogleAnalyticsUniversalId()) {
            return [];
        }

        return [
            'cookie.groupStatistical' => self::GOOGLE_ANALYTICS_UNIVERSAL_COOKIE
        ];
    }

    private function getGoogleTagManagerCookie(): array
    {
        if (!$this->extendedAnalytics->isGoogleTagManagerActive() || !$this->extendedAnalytics->getGoogleTagManagerId()) {
            return [];
        }

        return [
            'cookie.groupFunctional' => self::GOOGLE_TAGMANAGER_COOKIE
        ];
    }

    private function getGoogleOptimizeCookie(): array
    {
        if (!$this->extendedAnalytics->isGoogleOptimizeActive() || !$this->extendedAnalytics->getGoogleOptimizeId()) {
            return [];
        }

        return [
            'cookie.groupFunctional' => self::GOOGLE_OPTIMIZE_COOKIE
        ];
    }

    private function getGoogleAdsConversionCookie(): array
    {
        if (!$this->extendedAnalytics->isGoogleAdsConversionActive() || !$this->extendedAnalytics->getGoogleAdsConversionId() || !$this->extendedAnalytics->getGoogleAdsConversionLabel()) {
            return [];
        }

        return [
            'cookie.groupAdvertising' => self::GOOGLE_ADS_CONVERSION_COOKIE
        ];
    }

    private function getHotjarCookie(): array
    {
        if (!$this->extendedAnalytics->isHotjarActive() || !$this->extendedAnalytics->getHotjarId()) {
            return [];
        }

        return [
            'cookie.groupStatistical' => self::HOTJAR_COOKIE
        ];
    }

    private function getFacebookPixelCookie(): array
    {
        if (!$this->extendedAnalytics->isFacebookPixelActive() || !$this->extendedAnalytics->getFacebookPixelId()) {
            return [];
        }

        return [
            'cookie.groupAdvertising' => self::FACEBOOK_PIXEL_COOKIE
        ];
    }

    private function getMicrosoftClarityCookie(): array
    {
        if (!$this->extendedAnalytics->isMicrosoftClarityActive() || !$this->extendedAnalytics->getMicrosoftClarityId()) {
            return [];
        }

        return [
            'cookie.groupStatistical' => self::MICROSOFT_CLARITY_COOKIE
        ];
    }

    private function getBingAdsCookie(): array
    {
        if (!$this->extendedAnalytics->isBingAdsActive() || !$this->extendedAnalytics->getBingAdsUetId()) {
            return [];
        }

        return [
            'cookie.groupAdvertising' => self::BING_ADS_COOKIE
        ];
    }
}