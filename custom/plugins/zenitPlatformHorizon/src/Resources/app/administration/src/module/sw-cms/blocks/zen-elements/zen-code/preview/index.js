import template from './sw-cms-preview-zen-code.html.twig';
import './sw-cms-preview-zen-code.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-code', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
