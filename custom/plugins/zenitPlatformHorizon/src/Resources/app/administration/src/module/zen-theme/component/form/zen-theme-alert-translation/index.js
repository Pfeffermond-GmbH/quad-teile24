import template from './zen-theme-alert-translation.html.twig';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

if (!registry.has('zen-theme-alert-translation')) {
    Component.register('zen-theme-alert-translation', {
        template,
    });
}
