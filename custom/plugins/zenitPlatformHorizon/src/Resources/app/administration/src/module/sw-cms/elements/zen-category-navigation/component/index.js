import template from './sw-cms-el-zen-category-navigation.html.twig';
import './sw-cms-el-zen-category-navigation.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-zen-category-navigation', {
    template,

    emits: ['element-update'],

    mixins: [
        'cms-element'
    ],

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-category-navigation');
        }
    }
});
