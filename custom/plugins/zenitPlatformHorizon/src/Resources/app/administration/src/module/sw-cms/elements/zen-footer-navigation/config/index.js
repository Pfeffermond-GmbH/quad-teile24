import template from './sw-cms-el-config-zen-footer-navigation.html.twig';
import './sw-cms-el-config-zen-footer-navigation.scss';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-footer-navigation', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element')
    ],

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-footer-navigation');
        }
    }
});
