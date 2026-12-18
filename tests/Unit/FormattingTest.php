<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;

it('formats an address the way its country writes it', function (AddressFieldsData $address, FormatOptionsData $options, array $expected): void {
    expect(app(AddressFormatter::class)->format($address, $options)->toArray())->toBe($expected);
})->with([
    'US, domestic label' => [
        new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043', null, '1600 Amphitheatre Pkwy', recipient: 'Ada Lovelace'),
        new FormatOptionsData(locale: 'en', originCountry: 'US'),
        [
            'single_line' => 'Ada Lovelace, 1600 Amphitheatre Pkwy, Mountain View, CA 94043, United States',
            'lines' => ['Ada Lovelace', '1600 Amphitheatre Pkwy', 'Mountain View, CA 94043', 'United States'],
            'label' => ['Ada Lovelace', '1600 Amphitheatre Pkwy', 'MOUNTAIN VIEW, CA 94043'],
        ],
    ],
    'DE, from abroad' => [
        new AddressFieldsData('DE', null, 'Berlin', null, '10117', null, 'Pariser Platz 1', organization: 'Acme GmbH'),
        new FormatOptionsData(locale: 'en', originCountry: 'US'),
        [
            'single_line' => 'Acme GmbH, Pariser Platz 1, 10117 Berlin, Germany',
            'lines' => ['Acme GmbH', 'Pariser Platz 1', '10117 Berlin', 'Germany'],
            'label' => ['Acme GmbH', 'Pariser Platz 1', '10117 BERLIN', 'GERMANY'],
        ],
    ],
    'JP, local script' => [
        new AddressFieldsData('JP', '13', '渋谷区', null, '150-0002', null, '渋谷2-21-1', locale: 'ja'),
        new FormatOptionsData(locale: 'ja', originCountry: 'JP'),
        [
            'single_line' => '日本, 〒150-0002, 東京都渋谷区, 渋谷2-21-1',
            'lines' => ['日本', '〒150-0002', '東京都渋谷区', '渋谷2-21-1'],
            'label' => ['〒150-0002', '東京都渋谷区', '渋谷2-21-1'],
        ],
    ],
    'JP, Latin script' => [
        new AddressFieldsData('JP', '13', 'Shibuya-ku', null, '150-0002', null, '2-21-1 Shibuya', locale: 'ja-Latn'),
        new FormatOptionsData(locale: 'en', originCountry: 'US'),
        [
            'single_line' => '2-21-1 Shibuya, Shibuya-ku, Tokyo, 150-0002, Japan',
            'lines' => ['2-21-1 Shibuya', 'Shibuya-ku, Tokyo', '150-0002', 'Japan'],
            'label' => ['2-21-1 Shibuya', 'Shibuya-ku, TOKYO', '150-0002', 'JAPAN'],
        ],
    ],
    'GB, domestic label' => [
        new AddressFieldsData('GB', null, 'London', null, 'SW1A 2AA', null, '10 Downing Street'),
        new FormatOptionsData(locale: 'en', originCountry: 'GB'),
        [
            'single_line' => '10 Downing Street, London, SW1A 2AA, United Kingdom',
            'lines' => ['10 Downing Street', 'London', 'SW1A 2AA', 'United Kingdom'],
            'label' => ['10 Downing Street', 'LONDON', 'SW1A 2AA'],
        ],
    ],
]);
