import template from './sw-cms-preview-zen-before-after.html.twig';
import './sw-cms-preview-zen-before-after.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-before-after', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
