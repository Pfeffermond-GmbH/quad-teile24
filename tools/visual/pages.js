// Pages for screenshots and visual comparison: one page per type, plus every brand parts page.
// `wait`: element that must have rendered (height > 200 px) before the screenshot, e.g. the ARI PartStream widget.
// `mask`: selectors covered before comparing (dynamic content).
const partstream = { wait: '#ariPartStream' };

export const pages = [
    // "Neue Artikel": order of equally ranked products varies between requests without HTTP cache
    { name: 'startseite', path: '/', mask: ['.cms-element-product-slider'] },
    { name: 'ersatzteile', path: '/ersatzteile', ...partstream },
    { name: 'ersatzteile-kymco', path: '/ersatzteile/kymco?aribrand=KYG&arilangcode=de', ...partstream },
    { name: 'ersatzteile-yamaha', path: '/ersatzteile/yamaha?aribrand=YAM&arilangcode=de', ...partstream },
    { name: 'ersatzteile-can-am', path: '/ersatzteile/can-am?aribrand=BRP&arilangcode=de', ...partstream },
    { name: 'ersatzteile-sea-doo', path: '/ersatzteile/sea-doo?aribrand=BRP_SEA&arilangcode=de', ...partstream },
    { name: 'ersatzteile-suzuki', path: '/ersatzteile/ersatzteile-suzuki-restposten/' },
    { name: 'ersatzteile-kawasaki', path: '/ersatzteile/ersatzteile-kawasaki-restposten/' },
    { name: 'zubehoer', path: '/zubehoer/' },
    { name: 'zubehoer-sea-doo', path: '/zubehoer/sea-doo-zubehoer/' },
    { name: 'zubehoer-sea-doo-gtx', path: '/zubehoer/sea-doo-zubehoer/zubehoer-sea-doo-gtx/' },
    { name: 'produkt', path: '/can-am-stossdaempferschutz-CA-715500301' },
    { name: 'produkt-ersatzteil', path: '/arm-susp.-39007-0067' },
    { name: 'ueber-uns', path: '/ueber-uns/' },
    { name: 'vertrag-widerrufen', path: '/service/vertrag-widerrufen/' },
    { name: 'kontakt', path: '/kontakt/' },
];
