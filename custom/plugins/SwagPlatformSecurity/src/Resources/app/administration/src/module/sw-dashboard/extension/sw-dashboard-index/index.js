import template from './sw-dashboard-index.html.twig';

/**
 * @package framework
 */
// The high index applies this override last, so the banner stays above the content other extensions add to the block
Shopware.Component.override(
    'sw-dashboard-index',
    {
        template,
    },
    9999,
);
