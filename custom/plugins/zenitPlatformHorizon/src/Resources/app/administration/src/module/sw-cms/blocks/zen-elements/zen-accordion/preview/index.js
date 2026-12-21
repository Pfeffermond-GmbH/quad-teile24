import template from './sw-cms-preview-zen-accordion.html.twig';
import './sw-cms-preview-zen-accordion.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-accordion', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
