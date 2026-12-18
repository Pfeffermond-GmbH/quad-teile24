import ExtendedAnalyticsFacebookPlugin from "./js/tracker/facebook-pixel/extended-analytics-facebook.plugin";
import ExtendedAnalyticsGoogleAnalyticsFourPlugin from "./js/tracker/google-analytics-four/extended-analytics-google-analytics-four.plugin";
import ExtendedAnalyticsGoogleAdsPlugin from "./js/tracker/google-ads/extended-analytics-google-ads.plugin";
import ExtendedAnalyticsBingAdsPlugin from "./js/tracker/bing-ads/extended-analytics-bing-ads.plugin";
import ExtendedAnalyticsHotjarPlugin from "./js/tracker/hotjar/extended-analytics-hotjar.plugin";
import ExtendedAnalyticsMicrosoftClarityPlugin from "./js/tracker/microsoft-clarity/extended-analytics-microsoft-clarity.plugin";
import ExtendedAnalyticsGoogleTagManagerPlugin from "./js/tracker/google-tag-manager/extended-analytics-google-tag-manager.plugin";
import ExtendedAnalyticsConsentManagerPlugin from "./js/consent-manager/extended-analytics-consent-manager.plugin";

const PluginManager = window.PluginManager;

PluginManager.register('ExtendedAnalyticsHotjar', ExtendedAnalyticsHotjarPlugin, '[data-extended-analytics-hotjar]');
PluginManager.register('ExtendedAnalyticsMicrosoftClarity', ExtendedAnalyticsMicrosoftClarityPlugin, '[data-extended-analytics-microsoft-clarity]');
PluginManager.register('ExtendedAnalyticsFacebookPixel', ExtendedAnalyticsFacebookPlugin, '[data-extended-analytics-facebook-pixel]');
PluginManager.register('ExtendedAnalyticsGoogleAds', ExtendedAnalyticsGoogleAdsPlugin, '[data-extended-analytics-google-ads]');
PluginManager.register('ExtendedAnalyticsGoogleTagManager', ExtendedAnalyticsGoogleTagManagerPlugin, '[data-extended-analytics-google-tag-manager]');
PluginManager.register('ExtendedAnalyticsBingAds', ExtendedAnalyticsBingAdsPlugin, '[data-extended-analytics-bing-ads]');
PluginManager.register('ExtendedAnalyticsGoogleAnalyticsFour', ExtendedAnalyticsGoogleAnalyticsFourPlugin, '[data-extended-analytics-google-analytics-four]');
PluginManager.register('ExtendedAnalyticsConsentManager', ExtendedAnalyticsConsentManagerPlugin);

if (window.gtagActive) {
    PluginManager.override('GoogleAnalytics', () => {});
}