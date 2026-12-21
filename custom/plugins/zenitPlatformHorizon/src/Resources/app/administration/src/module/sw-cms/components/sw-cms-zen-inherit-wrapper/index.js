import template from './sw-cms-zen-inherit-wrapper.html.twig';

/* @deprecated tag:v6.8.0 - 'Remove sw-cms-zen-inherit-wrapper' and all its usages - use 'sw-cms-inherit' wrapper instead`
* The following condition is then not needed anymore the label can be removed because it is within the inherit-wrapper.
* Needed for backward compatibility:
*
* :label="inheritSlotProps.hasSwCmsInheritWrapper ? null : $t('sw-cms.elements.zenCode.config.content.contentHTML.label')"
*
* */

Shopware.Component.register('sw-cms-zen-inherit-wrapper', {
    template,
    inheritAttrs: false,

    props: {
        field: {
            type: String,
            required: true
        },
        element: {
            type: Object,
            required: true
        },
        label: {
            type: String,
            default: ''
        }
    },

    computed: {
        hasSwCmsInheritWrapper() {
            // getComponentRegistry if existing
            const componentRegistry = Shopware?.Component?.getComponentRegistry?.();

            return componentRegistry ? componentRegistry.has('sw-cms-inherit-wrapper') : false;
        }
    },
});