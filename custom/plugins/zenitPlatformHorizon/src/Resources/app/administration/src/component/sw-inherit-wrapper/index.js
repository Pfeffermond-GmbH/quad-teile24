import template from './sw-inherit-wrapper.html.twig';

const { Component } = Shopware;

Component.override('sw-inherit-wrapper', {
    template,

    computed: {
        // remove the technicalName from the label
        formattedLabel() {
            if (typeof this.label !== 'string') {
                return '';
            }

            const hasTechnicalName = this.label.includes('(sw-') || this.label.includes('(zen-');

            if (!hasTechnicalName) {
                return this.label;
            }

            const parts = this.label.split(' ');
            const technicalName = parts.pop();
            const mainLabel = parts.join(' ');

            return mainLabel + ' <span class="zen-label-technical-name">' + technicalName + '</span>';
        }
    }
});