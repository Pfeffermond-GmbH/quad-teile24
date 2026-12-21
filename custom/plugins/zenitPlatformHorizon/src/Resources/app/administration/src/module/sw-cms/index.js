import './acl';

import './sw-cms-zen-preview.scss';
import './sw-cms-zen-config.scss';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

// Custom CMS Components
import './components/sw-cms-block/sw-cms-block-zen-animation-config';
import './components/sw-cms-section/sw-cms-section-zen-animation-config';
import './components/sw-cms-zen-inherit-wrapper';
import './components/sw-cms-zen-viewport-settings';
import './components/sw-cms-zen-shadow-settings';
import './components/zen-hotspot-editor';
import './components/zen-grid';

// Custom CMS Blocks
import './blocks/zen-elements/zen-image-slider';
import './blocks/zen-elements/zen-search-banner';
import './blocks/zen-elements/zen-text-banner';
import './blocks/zen-elements/zen-teaser';
import './blocks/zen-elements/zen-features';
import './blocks/zen-elements/zen-breadcrumb';
import './blocks/zen-elements/zen-divider';

import './blocks/zen-listing/zen-category-listing';
import './blocks/zen-elements/zen-category-navigation';
import './blocks/zen-elements/zen-footer-navigation';
import './blocks/zen-elements/zen-marquee';
import './blocks/zen-elements/zen-tabs';
import './blocks/zen-elements/zen-before-after';
import './blocks/zen-elements/zen-brand';
import './blocks/zen-elements/zen-testimonial';
import './blocks/zen-elements/zen-accordion';
import './blocks/zen-elements/zen-hotspot-image';
import './blocks/zen-elements/zen-shop-the-look';
import './blocks/zen-elements/zen-code';

import './blocks/zen-listing/zen-category-listing';

import './blocks/zen-commerce/zen-gallery-description-buybox';
import './blocks/zen-commerce/zen-gallery-heading-buybox';
import './blocks/zen-commerce/zen-gallery-heading-description-buybox';
import './blocks/zen-commerce/zen-gallery-description-heading-buybox';

import './blocks/zen-layouts';
import './blocks/zen-layouts/zen-layout-simple-teaser';
import './blocks/zen-layouts/zen-layout-simple-teaser-reversed';
import './blocks/zen-layouts/zen-layout-simple';
import './blocks/zen-layouts/zen-layout-simple-reversed';
import './blocks/zen-layouts/zen-layout-simple-8-4';
import './blocks/zen-layouts/zen-layout-simple-8-4-reversed';
import './blocks/zen-layouts/zen-layout-simple-4-8';
import './blocks/zen-layouts/zen-layout-simple-4-8-reversed';
import './blocks/zen-layouts/zen-layout-advanced-grid-5-7';
import './blocks/zen-layouts/zen-layout-advanced-grid-5-7-reversed';
import './blocks/zen-layouts/zen-layout-advanced-grid-6-6';
import './blocks/zen-layouts/zen-layout-advanced-grid-6-6-reversed';

import './blocks/zen-grids';
import './blocks/zen-grids/zen-grid-dynamic';
import './blocks/zen-grids/zen-grid-12';
import './blocks/zen-grids/zen-grid-6-6';
import './blocks/zen-grids/zen-grid-4-4-4';
import './blocks/zen-grids/zen-grid-3-3-3-3';
import './blocks/zen-grids/zen-grid-24-24-24-24-24';
import './blocks/zen-grids/zen-grid-2-2-2-2-2-2';
import './blocks/zen-grids/zen-grid-9-3';
import './blocks/zen-grids/zen-grid-3-9';
import './blocks/zen-grids/zen-grid-8-4';
import './blocks/zen-grids/zen-grid-4-8';
import './blocks/zen-grids/zen-grid-7-5';
import './blocks/zen-grids/zen-grid-5-7';
import './blocks/zen-grids/zen-grid-6-3-3';
import './blocks/zen-grids/zen-grid-3-3-6';
import './blocks/zen-grids/zen-grid-3-6-3';
import './blocks/zen-grids/zen-grid-2-8-2';
import './blocks/zen-grids/zen-grid-6-6-el-2';
import './blocks/zen-grids/zen-grid-4-4-4-el-2';
import './blocks/zen-grids/zen-grid-3-3-3-3-el-2';
import './blocks/zen-grids/zen-grid-24-24-24-24-24-el-2';
import './blocks/zen-grids/zen-grid-2-2-2-2-2-2-el-2';

// Custom CMS Elements
import './elements/zen-image-slider';
import './elements/zen-search-banner';
import './elements/zen-text-banner';
import './elements/zen-teaser';
import './elements/zen-breadcrumb';
import './elements/zen-features';
import './elements/zen-divider';
import './elements/zen-category-navigation';
import './elements/zen-footer-navigation';
import './elements/zen-grid-placeholder';
import './elements/zen-category-listing';
import './elements/zen-marquee';
import './elements/zen-tabs';
import './elements/zen-before-after';
import './elements/zen-brand';
import './elements/zen-testimonial';
import './elements/zen-accordion';
import './elements/zen-hotspot-image';
import './elements/zen-shop-the-look';
import './elements/zen-code';
