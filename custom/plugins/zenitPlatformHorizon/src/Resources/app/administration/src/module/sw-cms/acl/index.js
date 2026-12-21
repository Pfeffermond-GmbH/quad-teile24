const { Component } = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed
if (!registry.has('zen-cms-code-acl')) {
    Component.register('zen-cms-code-acl', {});

    Shopware.Service('privileges').addPrivilegeMappingEntry({
        category: 'additional_permissions',
        parent: null,
        key: 'zen',
        roles: {
            cms_twig_code: {
                privileges: [],
                dependencies: ['cms.viewer', 'cms.editor'],
            },
        },
    });
}
