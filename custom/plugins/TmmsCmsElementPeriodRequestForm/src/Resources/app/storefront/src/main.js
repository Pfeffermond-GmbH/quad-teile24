const PluginManager = window.PluginManager;

PluginManager.register('TmmsSavePeriodRequestFormPlugin', () => import('./saveperiodrequestform-plugin/saveperiodrequestform-plugin.plugin'), '[data-tmms-save-period-request-form]');
PluginManager.register('TmmsGetDisabledDatesPlugin', () => import('./getdisableddates-plugin/getdisableddates-plugin.plugin'), '[data-tmms-get-disabled-dates]');
PluginManager.register('TmmsSetHiddenFieldsForPeriodRequestFormInModalPlugin', () => import('./sethiddenfieldsforperiodrequestforminmodal-plugin/sethiddenfieldsforperiodrequestforminmodal-plugin.plugin'), '.period-request-form-modal-btn');
