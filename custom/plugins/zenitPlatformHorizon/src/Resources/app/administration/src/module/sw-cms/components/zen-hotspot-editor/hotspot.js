/**
 * Shared data helpers for elements with hotspots (zen-hotspot-image, shop the look).
 * A hotspot is a plain object inside an array config value, positions are percentages
 * of the original image, so they stay valid for every image size.
 */
export const HOTSPOT_TYPES = ['product', 'link', 'text'];

export function clampPosition(value) {
    const position = parseFloat(value);

    if (Number.isNaN(position)) {
        return 50;
    }

    // two decimals are precise enough for every image and keep the saved config readable
    return Math.round(Math.min(100, Math.max(0, position)) * 100) / 100;
}

export function createHotspot(properties = {}) {
    return {
        id: Shopware.Utils.createId(),
        type: 'product',
        top: 50,
        left: 50,
        productId: null,
        title: '',
        content: '',
        url: '',
        newTab: false,
        ...properties,
    };
}

/**
 * Fills missing keys of saved hotspots, so the editor never has to deal with undefined values,
 * e.g. after new properties were added in a later version.
 */
export function normalizeHotspots(hotspots, types = HOTSPOT_TYPES) {
    if (!Array.isArray(hotspots)) {
        return [];
    }

    hotspots.forEach((hotspot) => {
        const defaults = createHotspot({ type: types[0] });

        Object.keys(defaults).forEach((key) => {
            if (hotspot[key] === undefined || (key === 'id' && !hotspot[key])) {
                hotspot[key] = defaults[key];
            }
        });

        if (!types.includes(hotspot.type)) {
            hotspot.type = types[0];
        }

        hotspot.top = clampPosition(hotspot.top);
        hotspot.left = clampPosition(hotspot.left);
    });

    return hotspots;
}

const OBJECT_POSITION = {
    left: 0,
    top: 0,
    center: 0.5,
    right: 1,
    bottom: 1,
};

/**
 * Returns the area the image is rendered in with `object-fit: cover`, relative to its container.
 * Parts of it lie outside of the container, so spots on top of this area follow the visible
 * part of the image. The storefront plugin zen-hotspot.plugin.js uses the same calculation.
 */
export function getCoverRect(containerWidth, containerHeight, imageWidth, imageHeight, horizontal = 'center', vertical = 'center') {
    if (!containerWidth || !containerHeight || !imageWidth || !imageHeight) {
        return null;
    }

    const scale = Math.max(containerWidth / imageWidth, containerHeight / imageHeight);
    const width = imageWidth * scale;
    const height = imageHeight * scale;

    return {
        left: (containerWidth - width) * (OBJECT_POSITION[horizontal] ?? 0.5),
        top: (containerHeight - height) * (OBJECT_POSITION[vertical] ?? 0.5),
        width,
        height,
    };
}
