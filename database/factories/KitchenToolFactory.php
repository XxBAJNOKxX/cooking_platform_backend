<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class KitchenToolFactory extends Factory
{
    public function definition(): array
    {
        // 30+ valós konyhagép konkrét képekkel
        $realTools = [
            [
                'name' => 'KitchenAid Artisan Robotgép',
                'price' => 3500,
                'image' => '',
                'desc' => 'Kiváló állapotú asztali robotgép. Dagasztáshoz, habveréshez tökéletes. Habverő, krémkeverő és dagasztókar jár hozzá. Csak személyes átvétel!'
            ],
            [
                'name' => 'Philips Botmixer szett',
                'price' => 1000,
                'image' => '',
                'desc' => 'Erős 800W-os motor, aprító és habverő fejjel. Krémlevesekhez, pesztóhoz, szószókhoz tökéletes választás.'
            ],
            [
                'name' => 'G3Ferrari Pizzasütő',
                'price' => 2500,
                'image' => '',
                'desc' => 'Érj el 400°C-ot otthon! Eredeti nápolyi pizza sütéséhez kiváló, tűzálló kővel. Gyorsan felmelegszik.'
            ],
            [
                'name' => 'Tefal XXL Air Fryer (5L)',
                'price' => 2000,
                'image' => '',
                'desc' => 'Nagy kapacitású forrólevegős fritőz. Olaj nélküli sütéshez, rántott húshoz, sültkrumplihoz ideális egy egész családnak.'
            ],
            [
                'name' => 'Marcato Atlas 150 Tésztagép',
                'price' => 1500,
                'image' => '',
                'desc' => 'Eredeti olasz kézi tésztagép házi lasagne, tagliatelle és spagetti készítéséhez. Asztalhoz rögzíthető.'
            ],
            [
                'name' => 'Waring aszalógép',
                'price' => 1800,
                'image' => '',
                'desc' => 'Gyümölcsök, zöldségek, gombák, húsok aszalására. 5 tálcás kivitel, állítható hőmérséklet (35-70 fok).'
            ],
            [
                'name' => 'Anova Sous-vide rúd',
                'price' => 3000,
                'image' => '',
                'desc' => 'Professzionális sous-vide ételkészítéshez. Vízfürdőbe állítható, applikációval is vezérelhető Bluetooth-on keresztül.'
            ],
            [
                'name' => 'Öntöttvas Wok (32cm)',
                'price' => 1200,
                'image' => '',
                'desc' => 'Nehéz, kiváló hőelosztású wok serpenyő ázsiai ételekhez. Indukciós főzőlapon is tökéletesen működik.'
            ],
            [
                'name' => 'Panasonic Kenyérsütőgép',
                'price' => 2000,
                'image' => '',
                'desc' => 'Többféle program (gluténmentes, teljes kiőrlésű). Magától dagaszt, keleszt és süt, időzítővel is rendelkezik.'
            ],
            [
                'name' => 'Profi Vákuumfóliázó',
                'price' => 1500,
                'image' => '',
                'desc' => 'Sous-vide-hoz vagy fagyasztós tartósításhoz elengedhetetlen. Pár darab ajándék fóliatasakot is adok hozzá.'
            ],
            [
                'name' => 'Elektromos Húsdaráló',
                'price' => 2200,
                'image' => '',
                'desc' => 'Nagy teljesítményű húsdaráló, 3 különböző lyukméretű tárcsával és kolbásztöltő rátéttel.'
            ],
            [
                'name' => 'Crockpot Lassúfőző (Slow Cooker)',
                'price' => 1800,
                'image' => '',
                'desc' => 'Tedd bele a hozzávalókat reggel, és estére kész a tökéletes omlós hús. 4.7 literes kerámia tál.'
            ],
            [
                'name' => 'Tefal OptiGrill+',
                'price' => 2500,
                'image' => '',
                'desc' => 'Intelligens kontaktgrill, ami méri a hús vastagságát és automatikusan beállítja a sütési időt. Steakhez zseniális!'
            ],
            [
                'name' => 'Vitamix Turmixgép',
                'price' => 4500,
                'image' => '',
                'desc' => 'Ipari teljesítményű turmixgép. Magvajak, forró krémlevesek és jégkása készítésére is alkalmas.'
            ],
            [
                'name' => 'Gaggia Classic Kávéfőző',
                'price' => 5000,
                'image' => '',
                'desc' => 'Igazi olasz presszógép kávérajongóknak. Profi gőzkarral tejhabosításhoz.'
            ],
            [
                'name' => 'Gofrisütő (Belga)',
                'price' => 1000,
                'image' => '',
                'desc' => 'Vastag, ropogós belga gofrik sütéséhez. Tapadásmentes bevonattal.'
            ],
            [
                'name' => 'Vattacukor készítő gép',
                'price' => 1500,
                'image' => '',
                'desc' => 'Szülinapi zsúrokra, gyerekzsúrokra tökéletes. Sima kristálycukorral is működik!'
            ],
            [
                'name' => 'Sajtfondü készlet',
                'price' => 1200,
                'image' => '',
                'desc' => 'Eredeti svájci kerámia fondü edény, 6 db villával. Gyertyával és pasztával is fűthető.'
            ],
            [
                'name' => 'Raclette Sütő (8 személyes)',
                'price' => 2000,
                'image' => '',
                'desc' => 'Közösségi vacsorákhoz! Fent grillezhetsz húsokat, lent a kis lapátokon sajtot olvaszthatsz.'
            ],
            [
                'name' => 'Rizsfőző (Rice Cooker)',
                'price' => 1000,
                'image' => '',
                'desc' => 'Tökéletes, ragadásmentes rizs minden alkalommal. Melegen tartó funkcióval.'
            ],
            [
                'name' => 'Fagylaltgép (Kompresszoros)',
                'price' => 4000,
                'image' => '',
                'desc' => 'Készíts házi fagyit, jégkrémet, sorbet-t! Kompresszoros működés, nem kell előhűteni. 1.5 literes tál.'
            ]
        ];

        // 20+ város és kerület
        $places = [
            ['city' => 'Budapest, XI. kerület', 'county' => 'Pest', 'lat' => 47.4760, 'lng' => 19.0435],
            ['city' => 'Budapest, XIII. kerület', 'county' => 'Pest', 'lat' => 47.5186, 'lng' => 19.0682],
            ['city' => 'Budapest, III. kerület', 'county' => 'Pest', 'lat' => 47.5404, 'lng' => 19.0551],
            ['city' => 'Budapest, XIV. kerület', 'county' => 'Pest', 'lat' => 47.5300, 'lng' => 19.0831],
            ['city' => 'Budapest, II. kerület', 'county' => 'Pest', 'lat' => 47.5255, 'lng' => 19.0064],
            ['city' => 'Budapest, VII. kerület', 'county' => 'Pest', 'lat' => 47.5015, 'lng' => 19.0768],
            ['city' => 'Budapest, VIII. kerület', 'county' => 'Pest', 'lat' => 47.5005, 'lng' => 19.0664],
            ['city' => 'Debrecen', 'county' => 'Hajdú-Bihar', 'lat' => 47.5316, 'lng' => 21.6273],
            ['city' => 'Szeged', 'county' => 'Csongrád-Csanád', 'lat' => 46.2530, 'lng' => 20.1414],
            ['city' => 'Pécs', 'county' => 'Baranya', 'lat' => 46.0727, 'lng' => 18.2323],
            ['city' => 'Győr', 'county' => 'Győr-Moson-Sopron', 'lat' => 47.6875, 'lng' => 17.6504],
            ['city' => 'Miskolc', 'county' => 'Borsod-Abaúj-Zemplén', 'lat' => 48.1035, 'lng' => 20.7784],
            ['city' => 'Eger', 'county' => 'Heves', 'lat' => 47.9025, 'lng' => 20.3772],
            ['city' => 'Veszprém', 'county' => 'Veszprém', 'lat' => 47.0931, 'lng' => 17.9093],
            ['city' => 'Székesfehérvár', 'county' => 'Fejér', 'lat' => 47.1899, 'lng' => 18.4103],
            ['city' => 'Kecskemét', 'county' => 'Bács-Kiskun', 'lat' => 46.9061, 'lng' => 19.6912],
            ['city' => 'Nyíregyháza', 'county' => 'Szabolcs-Szatmár-Bereg', 'lat' => 47.9553, 'lng' => 21.7167],
            ['city' => 'Sopron', 'county' => 'Győr-Moson-Sopron', 'lat' => 47.6833, 'lng' => 16.5833],
            ['city' => 'Békéscsaba', 'county' => 'Békés', 'lat' => 46.6833, 'lng' => 21.1000],
            ['city' => 'Szolnok', 'county' => 'Jász-Nagykun-Szolnok', 'lat' => 47.1667, 'lng' => 20.2000],
            ['city' => 'Kaposvár', 'county' => 'Somogy', 'lat' => 46.3667, 'lng' => 17.8000],
        ];

        $tool = fake()->randomElement($realTools);
        $p = fake()->randomElement($places);

        $jitterLat = (mt_rand() / mt_getrandmax() - 0.5) * 0.05;
        $jitterLng = (mt_rand() / mt_getrandmax() - 0.5) * 0.05;

        $street = fake()->streetName();
        $houseNumber = (string) fake()->numberBetween(1, 150);
        $postalCode = str_pad((string) fake()->numberBetween(1000, 9999), 4, '0', STR_PAD_LEFT);

        return [
            'user_id' => User::factory(),
            'name' => $tool['name'],
            'description' => $tool['desc'],
            'image_url' => $tool['image'],
            'price_per_day' => $tool['price'] + fake()->randomElement([-500, -200, 0, 500, 1000]),
            'country' => 'Magyarország',
            'county' => $p['county'],
            'city' => $p['city'],
            'postal_code' => $postalCode,
            'street' => $street,
            'house_number' => $houseNumber,
            'address' => "{$p['city']}, {$street} {$houseNumber}",
            'latitude' => round($p['lat'] + $jitterLat, 6),
            'longitude' => round($p['lng'] + $jitterLng, 6),
            'is_available' => fake()->boolean(80),
        ];
    }
}
