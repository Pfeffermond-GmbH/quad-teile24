import template from './sw-cms-preview-zen-hotspot-image.html.twig';
import './sw-cms-preview-zen-hotspot-image.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-hotspot-image', {
   template,

   computed: {
      assetFilter() {
         return Shopware.Filter.getByName('asset');
      },
   },
});
