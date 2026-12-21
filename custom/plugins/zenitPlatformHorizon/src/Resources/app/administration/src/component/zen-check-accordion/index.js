import template from './zen-check-accordion.html.twig';
import './zen-check-accordion.scss';

const { Component } = Shopware;

/**
 * Entries that open to a list of checkable rows, grouped under headings. The checkbox of an
 * entry stands for all its rows: checked, mixed or empty. All state comes from the parent.
 *
 * groups: [{
 *     key, title,
 *     entries: [{
 *         key, title, meta,
 *         image,          // optional, shown as a small thumbnail
 *         icon,           // shown instead of the image: the name of a Meteor icon
 *         state,          // "none", "some" or "all" of the rows are checked
 *         open,
 *         rows: [{ key, title, description, checked }],
 *     }],
 * }]
 */
Component.register('zen-check-accordion', {
    template,

    props: {
        groups: {
            type: Array,
            required: true,
        },
        disabled: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    // toggle-entry: the entry's own checkbox, toggle-open: the header, toggle-row: a row
    emits: ['toggle-entry', 'toggle-open', 'toggle-row'],

    methods: {
        ariaChecked(state) {
            if (state === 'all') {
                return 'true';
            }

            return state === 'some' ? 'mixed' : 'false';
        },
    },
});
