import * as orderCreated from './order-created-event.js';

/**
 * @private
 */
const PAGE_TO_EVENT_MODULE_MAP = {
    'Checkout finish': [orderCreated],
};

/**
 * @private
 * @param {string} pageName
 * @param {Object} context
 */
export function notify(pageName, context) {
    const modules = PAGE_TO_EVENT_MODULE_MAP[pageName] || [];

    modules.forEach(module => module.pageLoaded(context));
}
