import template from './sw-cms-preview-zen-shop-the-look.html.twig';
import './sw-cms-preview-zen-shop-the-look.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-shop-the-look', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
