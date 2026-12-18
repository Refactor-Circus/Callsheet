<?php

declare(strict_types=1);

return [

    'country_code' => 'country',
    'administrative_area' => 'state / province',
    'locality' => 'city',
    'dependent_locality' => 'district',
    'postal_code' => 'postal code',
    'sorting_code' => 'sorting code',
    'address_line1' => 'address line 1',
    'address_line2' => 'address line 2',
    'address_line3' => 'address line 3',
    'organization' => 'organization',
    'recipient' => 'recipient',

    'administrative_area_types' => [
        'area' => 'Area',
        'canton' => 'Canton',
        'county' => 'County',
        'department' => 'Department',
        'district' => 'District',
        'do_si' => 'Do/si',
        'emirate' => 'Emirate',
        'island' => 'Island',
        'parish' => 'Parish',
        'prefecture' => 'Prefecture',
        'province' => 'Province',
        'region' => 'Region',
        'state' => 'State',
    ],

    'locality_types' => [
        'city' => 'City',
        'district' => 'District',
        'post_town' => 'Post town',
        'suburb' => 'Suburb',
        'town_city' => 'Town/city',
    ],

    'dependent_locality_types' => [
        'district' => 'District',
        'neighborhood' => 'Neighborhood',
        'village_township' => 'Village/township',
        'suburb' => 'Suburb',
        'townland' => 'Townland',
    ],

    'postal_code_types' => [
        'eircode' => 'Eircode',
        'pin' => 'PIN code',
        'postal' => 'Postal code',
        'zip' => 'ZIP code',
    ],

];
