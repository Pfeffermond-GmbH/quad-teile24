import template from './zen-theme-alert-info.html.twig';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

if (!registry.has('zen-theme-alert-info')) {
    Component.register('zen-theme-alert-info', {
        template,
    });
}
