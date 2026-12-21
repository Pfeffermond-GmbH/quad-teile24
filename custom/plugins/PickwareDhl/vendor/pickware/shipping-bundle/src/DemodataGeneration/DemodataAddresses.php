<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\DemodataGeneration;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Addresses of public buildings, because carriers reject receivers whose zip code, city or street does not exist.
 */
#[Exclude]
final class DemodataAddresses
{
    /**
     * The DHL sandbox accepts each of them as codeable.
     */
    public const GERMAN = [
        [
            'street' => 'Unter den Linden 1',
            'zipCode' => '10117',
            'city' => 'Berlin',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Rathausstraße 15',
            'zipCode' => '10178',
            'city' => 'Berlin',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Rathausmarkt 1',
            'zipCode' => '20095',
            'city' => 'Hamburg',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Marienplatz 8',
            'zipCode' => '80331',
            'city' => 'München',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Rathausplatz 2',
            'zipCode' => '50667',
            'city' => 'Köln',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Römerberg 23',
            'zipCode' => '60311',
            'city' => 'Frankfurt am Main',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Marktplatz 1',
            'zipCode' => '70173',
            'city' => 'Stuttgart',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Marktplatz 2',
            'zipCode' => '40213',
            'city' => 'Düsseldorf',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Markt 1',
            'zipCode' => '04109',
            'city' => 'Leipzig',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Dr.-Külz-Ring 19',
            'zipCode' => '01067',
            'city' => 'Dresden',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Rathausplatz 2',
            'zipCode' => '90403',
            'city' => 'Nürnberg',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Am Markt 21',
            'zipCode' => '28195',
            'city' => 'Bremen',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Friedensplatz 1',
            'zipCode' => '44135',
            'city' => 'Dortmund',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Porscheplatz 1',
            'zipCode' => '45127',
            'city' => 'Essen',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Karolinenplatz 5',
            'zipCode' => '64289',
            'city' => 'Darmstadt',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Prinzipalmarkt 10',
            'zipCode' => '48143',
            'city' => 'Münster',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Markt 2',
            'zipCode' => '53111',
            'city' => 'Bonn',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Jockel-Fuchs-Platz 1',
            'zipCode' => '55116',
            'city' => 'Mainz',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Schloßplatz 6',
            'zipCode' => '65183',
            'city' => 'Wiesbaden',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Fleethörn 9',
            'zipCode' => '24103',
            'city' => 'Kiel',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Fischmarkt 1',
            'zipCode' => '99084',
            'city' => 'Erfurt',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Alter Markt 6',
            'zipCode' => '39104',
            'city' => 'Magdeburg',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Rathausplatz 1',
            'zipCode' => '66111',
            'city' => 'Saarbrücken',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Karl-Friedrich-Straße 10',
            'zipCode' => '76133',
            'city' => 'Karlsruhe',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Rathausplatz 2',
            'zipCode' => '86150',
            'city' => 'Augsburg',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Am Packhof 2',
            'zipCode' => '19053',
            'city' => 'Schwerin',
            'countryIso' => 'DE',
        ],
        [
            'street' => 'Friedrich-Ebert-Straße 79',
            'zipCode' => '14469',
            'city' => 'Potsdam',
            'countryIso' => 'DE',
        ],
    ];

    /**
     * The DHL Express sandbox creates a label to each of them.
     */
    public const INTERNATIONAL = [
        [
            'street' => 'Bundesplatz 3',
            'zipCode' => '3005',
            'city' => 'Bern',
            'countryIso' => 'CH',
        ],
        [
            'street' => 'Stadthausquai 17',
            'zipCode' => '8001',
            'city' => 'Zürich',
            'countryIso' => 'CH',
        ],
        [
            'street' => 'Marktplatz 9',
            'zipCode' => '4001',
            'city' => 'Basel',
            'countryIso' => 'CH',
        ],
        [
            'street' => 'Friedrich-Schmidt-Platz 1',
            'zipCode' => '1010',
            'city' => 'Wien',
            'countryIso' => 'AT',
        ],
        [
            'street' => 'Hauptplatz 1',
            'zipCode' => '8010',
            'city' => 'Graz',
            'countryIso' => 'AT',
        ],
        [
            'street' => 'Mirabellplatz 4',
            'zipCode' => '5020',
            'city' => 'Salzburg',
            'countryIso' => 'AT',
        ],
        [
            'street' => 'Victoria Street 64',
            'zipCode' => 'SW1E 6QP',
            'city' => 'London',
            'countryIso' => 'GB',
        ],
        [
            'street' => 'High Street 253',
            'zipCode' => 'EH1 1YJ',
            'city' => 'Edinburgh',
            'countryIso' => 'GB',
        ],
        [
            'street' => 'Rådhusplassen 1',
            'zipCode' => '0037',
            'city' => 'Oslo',
            'countryIso' => 'NO',
        ],
        [
            'street' => 'Rådhusgaten 10',
            'zipCode' => '5014',
            'city' => 'Bergen',
            'countryIso' => 'NO',
        ],
        [
            'street' => 'Rue de Lobau 5',
            'zipCode' => '75004',
            'city' => 'Paris',
            'countryIso' => 'FR',
        ],
        [
            'street' => 'Place de la Comédie 1',
            'zipCode' => '69001',
            'city' => 'Lyon',
            'countryIso' => 'FR',
        ],
        [
            'street' => 'Amstel 1',
            'zipCode' => '1011 PN',
            'city' => 'Amsterdam',
            'countryIso' => 'NL',
        ],
        [
            'street' => 'Coolsingel 40',
            'zipCode' => '3011 AD',
            'city' => 'Rotterdam',
            'countryIso' => 'NL',
        ],
        [
            'street' => 'Rådhuspladsen 1',
            'zipCode' => '1550',
            'city' => 'København',
            'countryIso' => 'DK',
        ],
        [
            'street' => 'Hantverkargatan 1',
            'zipCode' => '111 52',
            'city' => 'Stockholm',
            'countryIso' => 'SE',
        ],
        [
            'street' => 'Grand-Place 1',
            'zipCode' => '1000',
            'city' => 'Bruxelles',
            'countryIso' => 'BE',
        ],
        [
            'street' => 'Piazza del Campidoglio 1',
            'zipCode' => '00186',
            'city' => 'Roma',
            'countryIso' => 'IT',
        ],
        [
            'street' => 'Plaza de Cibeles 1',
            'zipCode' => '28014',
            'city' => 'Madrid',
            'countryIso' => 'ES',
        ],
    ];
}
