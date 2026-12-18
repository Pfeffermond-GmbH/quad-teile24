import { jest } from '@jest/globals';
import handleSearchPerformedEvent from './search-performed-subscriber.js';

describe('src/event/track/search-performed-subscriber.js', () => {
    it('forwards product:search-performed CustomEvent as a product:search-performed track event', () => {
        const trackMock = jest.fn();
        handleSearchPerformedEvent({ track: trackMock });

        document.dispatchEvent(new CustomEvent('product:search-performed', {
            detail: { term: 'shoes' },
        }));

        expect(trackMock).toHaveBeenCalledWith('product:search-performed', { term: 'shoes' });
    });

    it('forwards product:search-suggestion-product-viewed CustomEvent as a product:search-suggestion-product-viewed track event', () => {
        const trackMock = jest.fn();
        handleSearchPerformedEvent({ track: trackMock });

        document.dispatchEvent(new CustomEvent('product:search-suggestion-product-viewed', {
            detail: { term: 'shoes' },
        }));

        expect(trackMock).toHaveBeenCalledWith('product:search-suggestion-product-viewed', { term: 'shoes' });
    });

    it('does not forward product:search-suggestion-shown events', () => {
        const trackMock = jest.fn();
        handleSearchPerformedEvent({ track: trackMock });

        document.dispatchEvent(new CustomEvent('product:search-suggestion-shown', {
            detail: { term: 'shoes' },
        }));

        expect(trackMock).not.toHaveBeenCalled();
    });
});
