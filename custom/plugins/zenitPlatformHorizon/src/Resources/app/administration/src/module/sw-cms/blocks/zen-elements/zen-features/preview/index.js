import template from './sw-cms-preview-zen-features.html.twig';
import './sw-cms-preview-zen-features.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-features', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
