import Plugin from 'src/plugin-system/plugin.class';
import {COOKIE_CONFIGURATION_UPDATE} from 'src/plugin/cookie/cookie-configuration.plugin';
import CookieStorageHelper from 'src/helper/storage/cookie-storage.helper';

export default class ExtendedAnalyticsConsentManagerPlugin extends Plugin {
    init() {
        let self = this;
        document.addEventListener('ovr-consent-manager', function (e) {
            let active = e.detail.active;
            let inactive = e.detail.inactive;
            let cookieUpdateObj = {};

            active.forEach(activeTracker => {
               let cookieNames = self.getCookieNames(activeTracker);
               cookieNames.forEach(cookieName => {
                   CookieStorageHelper.setItem(cookieName, 1, 31);
                   cookieUpdateObj[cookieName] = 1;
               });
            });

            inactive.forEach(inactiveTracker => {
                let cookieNames = self.getCookieNames(inactiveTracker);
                cookieNames.forEach(cookieName => {
                    CookieStorageHelper.removeItem(cookieName);
                });
            });


            document.$emitter.publish('ovr-'+COOKIE_CONFIGURATION_UPDATE, cookieUpdateObj);
        });
    }

    getCookieNames(tracker){
        if(tracker === 'google-analytics'){
            return [
                'extended-analytics-google-analytics-four-enabled',
                'extended-analytics-google-analytics-universal-enabled'
            ];
        }
        return ['extended-analytics-' + tracker + '-enabled'];
    }
}
