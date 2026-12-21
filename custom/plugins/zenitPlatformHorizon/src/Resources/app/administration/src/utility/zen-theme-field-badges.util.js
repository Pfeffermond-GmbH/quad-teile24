// device/state markers a field label can end in - shared between stripping the marker from the
// label (zenStripFieldLabelBadgeMarkers) and deriving the matching CSS badge class (zenGetFieldLabelBadge)
const zenFieldBadgeDeviceRegex = /\s*\((mobile|tablet|offcanvas)\)\s*$/i;
const zenFieldBadgeStateRegex = /:(hover|focus|active|disabled|sticky)\s*$/i;

// '[...]' marker a field label can start with, mapped to the icon badge it stands for - shared
// between stripping the marker (zenStripFieldLabelBadgeMarkers) and deriving the matching CSS
// icon badge class (zenGetFieldLabelIconBadge)
const zenFieldBadgeIconRegex = /^\[(.+?)\]\s*/;
const zenFieldBadgeIconMarkers = {
    '!': 'exclamation',
    '≡': 'category',
};

// strips badge markers ('[!] ...', '... (mobile)', '...:hover' etc.) from a label for
// display here - theme.json keeps the raw markers, since the zenitApp counterpart shows
// them as plain text in its basic view, and the matching CSS badge already renders them here
export function zenStripFieldLabelBadgeMarkers(label) {
    if (typeof label !== 'string') {
        return label;
    }

    return label
        .replace(zenFieldBadgeIconRegex, '')
        .replace(zenFieldBadgeDeviceRegex, '')
        .replace(zenFieldBadgeStateRegex, '');
}

// detects the marker zenStripFieldLabelBadgeMarkers is about to strip from a label and
// returns the badge text it stands for ('mobile', ':hover', ...), so zenBuildFieldBadgeCss can
// re-apply it without a hand-maintained list of field IDs per badge type
export function zenGetFieldLabelBadge(label) {
    if (typeof label !== 'string') {
        return null;
    }

    const deviceMatch = label.match(zenFieldBadgeDeviceRegex);

    if (deviceMatch) {
        return deviceMatch[1].toLowerCase();
    }

    const stateMatch = label.match(zenFieldBadgeStateRegex);

    return stateMatch ? `:${stateMatch[1].toLowerCase()}` : null;
}

// same idea as zenGetFieldLabelBadge(), but for the '[...]' icon marker - the marker itself
// is an arbitrary glyph, not the badge name, hence the zenFieldBadgeIconMarkers lookup
export function zenGetFieldLabelIconBadge(label) {
    if (typeof label !== 'string') {
        return null;
    }

    const match = label.match(zenFieldBadgeIconRegex);

    return match ? zenFieldBadgeIconMarkers[match[1]] ?? null : null;
}

/**
 * One rule per badge-carrying field (all tabs, independent of what's rendered), setting the
 * custom properties the generic badge rule in sw-theme-manager-detail.scss renders
 *
 * @param {Object|undefined} tabs - `structuredThemeFields.tabs`
 * @param {function(Object): string} getFieldLabel - resolves the raw label of a field
 * @returns {string}
 */
export function zenBuildFieldBadgeCss(tabs, getFieldLabel) {
    const rules = [];

    Object.values(tabs ?? {}).forEach(tab => {
        Object.values(tab.blocks ?? {}).forEach(block => {
            Object.values(block.sections ?? {}).forEach(section => {
                Object.entries(section.fields ?? {}).forEach(([fieldName, field]) => {
                    const label = getFieldLabel(field) ?? '';
                    const badge = zenGetFieldLabelBadge(label);
                    const icon = zenGetFieldLabelIconBadge(label);

                    // a field can carry both at once (e.g. '[!] Width (mobile)')
                    const properties = [
                        badge ? `--zen-field-badge: '${badge}';` : null,
                        icon ? `--zen-field-badge-icon: var(--zen-field-badge-icon-${icon});` : null,
                    ].filter(Boolean);

                    if (properties.length) {
                        rules.push(`.sw-theme-manager-detail .sw-field-id-${CSS.escape(fieldName)} { ${properties.join(' ')} }`);
                    }
                });
            });
        });
    });

    return rules.join('\n');
}
