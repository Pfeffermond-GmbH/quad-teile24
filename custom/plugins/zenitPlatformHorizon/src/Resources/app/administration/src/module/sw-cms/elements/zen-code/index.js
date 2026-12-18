import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-code',
    label: 'sw-cms.elements.zenCode.label',
    component: 'sw-cms-el-zen-code',
    configComponent: 'sw-cms-el-config-zen-code',
    previewComponent: 'sw-cms-el-preview-zen-code',
    defaultConfig: {
        contentHTML: {
            source: 'static',
            value: `<!-- You can use HTML-Syntax -->
<div class="my-example-class">
    {# You can use Twig syntax and variables if you like... #}
    <h2>Welcome to {{ config('core.basicInformation.shopName') }}</h2>
    <p>
        {# ... if you like, you can also use Snippets. (Add |raw filter to render HTML in snippets) #}
        {{ 'footer.serviceHotline'|trans|raw }}
        <br>
        {{ 'contact.info'|trans }}
    </p>
</div>`.trim(),
        },
        contentHTMLTruncateLength: {
            source: 'static',
            value: 510
        },
        contentCSS: {
            source: 'static',
            value: `/* Write your own CSS */
.my-example-class {
    color: #333333;
    font-weight: 600;
    background: #ffffff;
    border: 1px solid #ededed;
    border-radius: 9px;
    padding: 16px;
}`,
        },
        contentCSSTruncateLength: {
            source: 'static',
            value: 510
        },
        contentJS: {
            source: 'static',
            value: `// Write your own JS
// console.log("Javascript is fun!")`,
        },
        contentJSTruncateLength: {
            source: 'static',
            value: 510
        }
    }
});
