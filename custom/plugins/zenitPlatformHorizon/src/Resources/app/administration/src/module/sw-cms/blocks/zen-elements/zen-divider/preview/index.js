import template from './sw-cms-preview-zen-divider.html.twig';
import './sw-cms-preview-zen-divider.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-divider', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
