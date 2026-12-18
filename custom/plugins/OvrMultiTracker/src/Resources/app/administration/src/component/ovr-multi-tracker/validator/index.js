import template from './validator.html.twig'

Shopware.Component.register('ovr-multi-tracker-validator', {
    template: template,
    props: ['pattern', 'value'],
    computed: {
        valid() {
            if (typeof this.value === 'undefined' || this.value === null || this.value === '') {
                return true;
            }
            let regex = new RegExp(this.pattern);
            return regex.test(this.value);
        }
    }
});
