/**
 * @sw-package framework
 */
import js from '@eslint/js';
import pluginVue from 'eslint-plugin-vue';
import vueParser from 'vue-eslint-parser';
import prettierConfig from 'eslint-config-prettier';
import pluginImportX from 'eslint-plugin-import-x';
import pluginVueA11y from 'eslint-plugin-vuejs-accessibility';
import twigVue from 'eslint-plugin-twig-vue';
import globals from 'globals';

export default [
    {
        ignores: ['node_modules/**', '.tmp/**'],
    },
    js.configs.recommended,
    ...pluginVue.configs['flat/recommended'],
    {
        ...prettierConfig,
        files: ['**/*.js'],
    },
    {
        files: ['**/*.js'],
        languageOptions: {
            parser: vueParser,
            parserOptions: {
                ecmaVersion: 'latest',
                sourceType: 'module',
            },
            globals: {
                ...globals.browser,
                Shopware: 'readonly',
            },
        },
        plugins: {
            'import-x': pluginImportX,
        },
        rules: {
            'max-len': ['error', 125, { ignoreRegExpLiterals: true }],
            'import-x/extensions': ['error', 'ignorePackages', { js: 'never' }],
            'no-console': ['error', { allow: ['warn', 'error'] }],
            'no-warning-comments': ['error', { location: 'anywhere' }],
            'comma-dangle': ['error', 'always-multiline'],
            quotes: ['error', 'single', { avoidEscape: true }],
            semi: ['error', 'always'],
            'no-debugger': 'error',
            'no-var': 'error',
            'prefer-const': 'error',
            'prefer-arrow-callback': 'error',
            'no-empty-function': 'error',
            'no-use-before-define': ['error', { functions: false }],
            eqeqeq: ['error', 'always', { null: 'ignore' }],
            'array-callback-return': ['error', { allowImplicit: true }],
            'no-return-assign': 'error',
            'no-throw-literal': 'error',
            'no-loop-func': 'error',
            'no-unused-expressions': ['error', { allowShortCircuit: true, allowTernary: true, allowTaggedTemplates: true }],
            'no-new-wrappers': 'error',
            'default-case': ['error', { commentPattern: '^no default$' }],
            radix: 'error',
            'no-eval': 'error',
            'no-implied-eval': 'error',
            'no-new-func': 'error',
            'no-script-url': 'error',
            'prefer-template': 'error',
            'prefer-rest-params': 'error',
            'prefer-spread': 'error',
            'no-shadow': 'error',
            'vue/multi-word-component-names': ['error', { ignores: ['index.html'] }],
            'vue/require-prop-types': 'error',
            'vue/require-default-prop': 'error',
            'vue/no-mutating-props': 'error',
            'vue/component-definition-name-casing': ['error', 'kebab-case'],
            'vue/no-boolean-default': ['error', 'default-false'],
            'vue/order-in-components': ['error', {
                order: [
                    'el',
                    'name',
                    'parent',
                    'functional',
                    ['template', 'render'],
                    'inheritAttrs',
                    ['provide', 'inject'],
                    'emits',
                    'extends',
                    'mixins',
                    'model',
                    ['components', 'directives', 'filters'],
                    ['props', 'propsData'],
                    'data',
                    'metaInfo',
                    'computed',
                    'watch',
                    'LIFECYCLE_HOOKS',
                    'methods',
                    ['delimiters', 'comments'],
                    'renderError',
                ],
            }],
            'vue/no-deprecated-destroyed-lifecycle': 'error',
            'vue/no-deprecated-events-api': 'error',
            'vue/require-slots-as-functions': 'error',
            'vue/no-deprecated-props-default-this': 'error',
        },
    },
    {
        files: ['**/*.spec.js'],
        languageOptions: {
            sourceType: 'commonjs',
            globals: {
                ...globals.node,
            },
        },
    },
    {
        files: ['src/**/*.html.twig'],
        languageOptions: {
            parser: vueParser,
            parserOptions: {
                sourceType: 'module',
            },
        },
        processor: {
            meta: { name: 'twig-vue', version: '1.0.0' },
            ...twigVue.processors['twig-vue'],
        },
        plugins: {
            'vuejs-accessibility': pluginVueA11y,
        },
        rules: {
            ...pluginVueA11y.configs['flat/recommended'][1].rules,
            'no-warning-comments': ['error', { location: 'anywhere' }],
            'vue/component-name-in-template-casing': ['error', 'kebab-case', {
                registeredComponentsOnly: true,
                ignores: [],
            }],
            'vue/html-indent': ['error', 4, {
                baseIndent: 0,
            }],
            'no-multiple-empty-lines': ['error', { max: 1 }],
            'vue/attribute-hyphenation': 'error',
            'vue/multiline-html-element-content-newline': 'off',
            'vue/html-self-closing': ['error', {
                html: {
                    void: 'never',
                    normal: 'never',
                    component: 'always',
                },
                svg: 'always',
                math: 'always',
            }],
            'vue/no-parsing-error': ['error', {
                'nested-comment': false,
            }],
            'vue/valid-v-slot': ['error', {
                allowModifiers: true,
            }],
            'vue/v-slot-style': 'error',
            'vue/attributes-order': 'error',
            'vue/no-deprecated-slot-attribute': ['error'],
            'vue/no-deprecated-slot-scope-attribute': ['error'],
            'vue/no-useless-template-attributes': 'error',
            'vue/no-lone-template': 'error',
            'vue/html-closing-bracket-newline': 'error',
            'vue/no-v-for-template-key-on-child': 'error',
            'vue/no-deprecated-filter': 'error',
            'vue/no-deprecated-dollar-listeners-api': 'error',
            'vue/no-deprecated-dollar-scopedslots-api': 'error',
            'vue/no-deprecated-v-on-native-modifier': 'error',
            'vuejs-accessibility/media-has-caption': 'off',
            'eol-last': 'off',
            'max-len': 'off',
            'vue/no-multiple-template-root': 'off',
            'vue/no-unused-vars': 'off',
            'vue/no-template-shadow': 'off',
            'vue/no-v-html': 'off',
            'vue/valid-template-root': 'off',
            'vue/no-v-model-argument': 'off',
            'vue/no-v-for-template-key': 'off',
        },
    },
];
