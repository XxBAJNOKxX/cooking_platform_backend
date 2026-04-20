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
                'image' => 'https://image-api.nosalty.hu/nosalty/images/articles/ui/ph/SHhL6Yw8ZibNToi817d10ntF1RB9NpFis8ZbckMp.jpeg?w=1200&h=920&s=633011890e47374ef34c128ebfb98c96',
                'desc' => 'Kiváló állapotú asztali robotgép. Dagasztáshoz, habveréshez tökéletes. Habverő, krémkeverő és dagasztókar jár hozzá. Csak személyes átvétel!'
            ],
            [
                'name' => 'Philips Botmixer szett',
                'price' => 1000,
                'image' => 'https://www.220volt.hu/img/52588/HR3705-00_altpic_5/HR3705-00.webp?time=1632235383',
                'desc' => 'Erős 800W-os motor, aprító és habverő fejjel. Krémlevesekhez, pesztóhoz, szószókhoz tökéletes választás.'
            ],
            [
                'name' => 'G3Ferrari Pizzasütő',
                'price' => 2500,
                'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQpFtmoHdurKNL1apfwZ2R5D5Or1j3AXFxwIg&s',
                'desc' => 'Érj el 400°C-ot otthon! Eredeti nápolyi pizza sütéséhez kiváló, tűzálló kővel. Gyorsan felmelegszik.'
            ],
            [
                'name' => 'Tefal XXL Air Fryer (5L)',
                'price' => 2000,
                'image' => 'https://magyal.hu/wp-content/uploads/2021/01/IMG_20210125_092755-gepketto.jpg',
                'desc' => 'Nagy kapacitású forrólevegős fritőz. Olaj nélküli sütéshez, rántott húshoz, sültkrumplihoz ideális egy egész családnak.'
            ],
            [
                'name' => 'Marcato Atlas 150 Tésztagép',
                'price' => 1500,
                'image' => 'https://kifozom.hu/wp-content/uploads/2021/11/MArcato-pastadrive-motor-atlas150-tesztagep-kifozom.png',
                'desc' => 'Eredeti olasz kézi tésztagép házi lasagne, tagliatelle és spagetti készítéséhez. Asztalhoz rögzíthető.'
            ],
            [
                'name' => 'Waring aszalógép',
                'price' => 1800,
                'image' => 'https://aszalogepek.hu/wp-content/uploads/sites/50/2025/06/aszalogep-hasznalata.jpg',
                'desc' => 'Gyümölcsök, zöldségek, gombák, húsok aszalására. 5 tálcás kivitel, állítható hőmérséklet (35-70 fok).'
            ],
            [
                'name' => 'Anova Sous-vide rúd',
                'price' => 3000,
                'image' => 'https://m.media-amazon.com/images/I/611GIDeWkML.jpg',
                'desc' => 'Professzionális sous-vide ételkészítéshez. Vízfürdőbe állítható, applikációval is vezérelhető Bluetooth-on keresztül.'
            ],
            [
                'name' => 'Öntöttvas Wok (32cm)',
                'price' => 1200,
                'image' => 'https://acdn.hu/arvar/2021/11/02/Konco-Pure-Iron-wok-cast-iron-pan-Non-coated-Pot-General-use-for-Gas-and-Induction-1.jpg',
                'desc' => 'Nehéz, kiváló hőelosztású wok serpenyő ázsiai ételekhez. Indukciós főzőlapon is tökéletesen működik.'
            ],
            [
                'name' => 'Panasonic Kenyérsütőgép',
                'price' => 2000,
                'image' => 'https://panasonic.scene7.com/is/image/Panasonic/ast-2484352-9?fmt=jpeg&wid=644&hei=644',
                'desc' => 'Többféle program (gluténmentes, teljes kiőrlésű). Magától dagaszt, keleszt és süt, időzítővel is rendelkezik.'
            ],
            [
                'name' => 'Profi Vákuumfóliázó',
                'price' => 1500,
                'image' => 'https://www.inkbird.com/cdn/shop/articles/3-best-vacuum-sealers-to-save-food-in-2025-188545_26649953-f2ee-4fc6-aa0f-d02e36d240e8.jpg?v=1747020204',
                'desc' => 'Sous-vide-hoz vagy fagyasztós tartósításhoz elengedhetetlen. Pár darab ajándék fóliatasakot is adok hozzá.'
            ],
            [
                'name' => 'Elektromos Húsdaráló',
                'price' => 2200,
                'image' => 'https://cyberbazaar.org/cdn/shop/files/rn-image_picker_lib_temp_ad0197c4-f00b-4663-83c9-a58aab490651.png?v=1748570521&width=1445',
                'desc' => 'Nagy teljesítményű húsdaráló, 3 különböző lyukméretű tárcsával és kolbásztöltő rátéttel.'
            ],
            [
                'name' => 'Crockpot Lassúfőző (Slow Cooker)',
                'price' => 1800,
                'image' => 'https://tudatosvasarlo.hu/wp-content/uploads/slowcooker_edeny.jpg',
                'desc' => 'Tedd bele a hozzávalókat reggel, és estére kész a tökéletes omlós hús. 4.7 literes kerámia tál.'
            ],
            [
                'name' => 'Tefal OptiGrill+',
                'price' => 2500,
                'image' => 'https://img.jofogas.hu/hdimages/Tefal_Optigrill_2in1_kontaktgrill_184402781913566.jpg',
                'desc' => 'Intelligens kontaktgrill, ami méri a hús vastagságát és automatikusan beállítja a sütési időt. Steakhez zseniális!'
            ],
            [
                'name' => 'Vitamix Turmixgép',
                'price' => 4500,
                'image' => 'https://pix11.com/wp-content/uploads/sites/25/2022/08/000_best-vitamix-blenders-700c4a-2.jpg?w=1280',
                'desc' => 'Ipari teljesítményű turmixgép. Magvajak, forró krémlevesek és jégkása készítésére is alkalmas.'
            ],
            [
                'name' => 'Gaggia Classic Kávéfőző',
                'price' => 5000,
                'image' => 'https://i.ytimg.com/vi/d29bPgaxzE0/maxresdefault.jpg',
                'desc' => 'Igazi olasz presszógép kávérajongóknak. Profi gőzkarral tejhabosításhoz.'
            ],
            [
                'name' => 'Gofrisütő (Belga)',
                'price' => 1000,
                'image' => 'https://cdn.getyourguide.com/image/format=auto,fit=crop,gravity=center,quality=60,width=450,height=450,dpr=2/tour_img/7c03c477b80593ff277cc3ad2457adc44707c3637479b9cce7d27c9d45751606.jpg',
                'desc' => 'Vastag, ropogós belga gofrik sütéséhez. Tapadásmentes bevonattal.'
            ],
            [
                'name' => 'Vattacukor készítő gép',
                'price' => 1500,
                'image' => 'https://www.gulliverelmenypark.hu/images/vattacukor-fullscreen8.jpg',
                'desc' => 'Szülinapi zsúrokra, gyerekzsúrokra tökéletes. Sima kristálycukorral is működik!'
            ],
            [
                'name' => 'Sajtfondü készlet',
                'price' => 1200,
                'image' => 'https://alfagrill.hu/uploads/p/600170000000000078-5.jpg',
                'desc' => 'Eredeti svájci kerámia fondü edény, 6 db villával. Gyertyával és pasztával is fűthető.'
            ],
            [
                'name' => 'Raclette Sütő (8 személyes)',
                'price' => 2000,
                'image' => 'https://a.allegroimg.com/original/110002/c99cad964b769297e2f1de67a9ee/4w1-Grill-elektryczny-stolowy-raclette-opiekacz-na-8-osob-patelni-1400w-Marka-inna',
                'desc' => 'Közösségi vacsorákhoz! Fent grillezhetsz húsokat, lent a kis lapátokon sajtot olvaszthatsz.'
            ],
            [
                'name' => 'Rizsfőző (Rice Cooker)',
                'price' => 1000,
                'image' => 'https://gammo.hu/storage/product/2694/php33G9hD',
                'desc' => 'Tökéletes, ragadásmentes rizs minden alkalommal. Melegen tartó funkcióval.'
            ],
            [
                'name' => 'Fagylaltgép (Kompresszoros)',
                'price' => 4000,
                'image' => 'https://hazravalo.hu/img/60391/FAGYIGEP_840349982298_altpic_7/Kompresszoros-fagylaltkeszito-fagylaltkeszito-2-L.webp?time=1749202825',
                'desc' => 'Készíts házi fagyit, jégkrémet, sorbet-t! Kompresszoros működés, nem kell előhűteni. 1.5 literes tál.'
            ],
            [
                'name' => 'Popcorn készítő gép',
                'price' => 1500,
                'image' => 'https://popcorngepek.hu/wp-content/uploads/sites/55/2025/06/1750788580956x527739096299184400-feature-1024x585.jpg',
                'desc' => 'Moziélmény otthon! Forrólevegős működés, olaj és zsiradék nélkül is pillanatok alatt kipattogtatja a kukoricát.'
            ],
            [
                'name' => 'Joghurtkészítő gép',
                'price' => 1200,
                'image' => 'https://img.joomcdn.net/c61ee0fdfee4d146f5b5604ed252c5d9dfff4404_original.jpeg',
                'desc' => 'Készíts házi, adalékmentes joghurtot vagy kefirt. 7 darab kis üvegpohárral, automatikus hőmérséklet-tartással.'
            ],
            [
                'name' => 'Csokoládé szökőkút',
                'price' => 2500,
                'image' => 'https://www.tchibo.hu/img/ggwG8XfC/900/image.jpeg',
                'desc' => 'Partik és családi események sztárja! 3 szintes, rozsdamentes acél torony, gyümölcsökhöz és mályvacukorhoz kiváló.'
            ],
            [
                'name' => 'Hot-dog készítő',
                'price' => 1000,
                'image' => 'https://s13emagst.akamaized.net/products/4605/4604517/images/res_af626d44500d606ab8530a8941781799.jpg',
                'desc' => 'Gőzölős kiflimelegítő tüskével és külön virslifőző tartállyal. Gyors és autentikus hot-dog élmény.'
            ],
            [
                'name' => 'Elektromos Tojásfőző',
                'price' => 800,
                'image' => 'https://tse3.mm.bing.net/th/id/OIP.g_5THMCEDhqT7KC-Bts-PAHaHa?rs=1&pid=ImgDetMain&o=7&rm=3',
                'desc' => 'Akár 7 tojáshoz. Beállítható lágy, közepes vagy kemény tojáshoz is, automatikus kikapcsolással.'
            ],
            [
                'name' => 'Kúpos Kávédaráló',
                'price' => 1500,
                'image' => 'https://tse2.mm.bing.net/th/id/OIP.t1XfqVVMPA5HBq-bHM71vwHaHa?rs=1&pid=ImgDetMain&o=7&rm=3',
                'desc' => 'Állítható őrlési finomság a durvától a porszerűig. Kerámia őrlőművel a tökéletes kávéillatért.'
            ],
            [
                'name' => 'Indukciós Tejhabosító',
                'price' => 1200,
                'image' => 'https://s13emagst.akamaized.net/products/53123/53122995/images/res_8ced24b2b941a57c16dc4a4b7f498a35.jpg',
                'desc' => 'Selymes tejhab hidegen és melegen is. Cappuccinohoz, lattéhoz vagy forró csokihoz elengedhetetlen.'
            ],
            [
                'name' => 'Zöldség spirálozó',
                'price' => 800,
                'image' => 'https://russellhobbs.shop.hu/img/74007/23475026002_altpic_3/ultimate-spiralozo.jpg?time=1629292433',
                'desc' => 'Cukkini spagetti és látványos zöldségspirálok pillanatok alatt. 3 különböző cserélhető pengével.'
            ],
            [
                'name' => 'Profi Késélező Gép',
                'price' => 1500,
                'image' => 'https://pomp.cdn.shoprenter.hu/custom/pomp/image/cache/w1719h900q100/product/CHEFS-CHOICE/2100/2100.jpg.webp?lastmod=1698650214.1686316327',
                'desc' => 'Kétfázisú élezés: csiszolás és polírozás. Minden tompa konyhai kést újra borotvaélessé tesz.'
            ],
            [
                'name' => 'Fánksütő gép',
                'price' => 1200,
                'image' => 'https://www.bing.com/images/blob?bcid=VSb2GpiwccgJQAqO-VFtuUkzs3f......xw',
                'desc' => 'Mini amerikai fánkok sütéséhez. Tapadásmentes bevonat, egyszerre 7 kis fánkot tud készíteni.'
            ],
            [
                'name' => 'Elektromos palacsintasütő',
                'price' => 1500,
                'image' => 'https://s13emagst.akamaized.net/products/25791/25790506/images/res_15a99f9a8e799b4652974d52d7707cad.jpg',
                'desc' => 'Nagy méretű (30cm) sütőlap, egyenletes hőelosztás. Jár hozzá a tésztasimító fa pálca is.'
            ],
            [
                'name' => 'Instant Pot (Multicooker)',
                'price' => 3500,
                'image' => 'https://instantpot.com/cdn/shop/products/IB_113-1066-01_RIO-Wide-Base_ATF_Square_Tile1.jpg?v=1707412045&width=1214',
                'desc' => '7 az 1-ben: kukta, lassúfőző, rizsfőző, pároló és joghurtkészítő egyben. Meggyorsítja a főzést.'
            ],
            [
                'name' => 'Profi Mandolin szeletelő',
                'price' => 1000,
                'image' => 'https://ae01.alicdn.com/kf/H3888a95f3db24aa297fa6fe0831d7d21b/Mandoline-Slicer-Manual-Vegetable-Cutter-Professional-Grater-With-Adjustable-304-Stainless-Steel-Blades-Vegetable-Kitchen.png',
                'desc' => 'Rozsdamentes acél váz, rendkívül éles pengék. Hajszálvékony szeleteléshez vagy julienne vágáshoz.'
            ],
            [
                'name' => 'Smoothie Maker (Hordozható)',
                'price' => 1500,
                'image' => 'https://jatekszallito.hu/wp-content/uploads/2025/09/Hordozhato_smoothie_mixer_es_gyumolcscentrifuga_mini_turmixgep_palackkal_friss_gyumolcslevekhez_es_shake-ekhez_HS860_BBM.png',
                'desc' => 'Közvetlenül a sportkulacsba turmixol. Csak csavard le a kést, tedd rá a kupakot és már viheted is.'
            ],
            [
                'name' => 'Digitális Precíziós Mérleg',
                'price' => 500,
                'image' => 'https://assets.expondo.com/asset/product_photos/10030141_photo_1',
                'desc' => '0.1 gramm pontosságú mérleg. Fűszerekhez, élesztőhöz vagy kávéhoz ideális.'
            ],
            [
                'name' => 'Indukciós Főzőlap (Hordozható)',
                'price' => 1800,
                'image' => 'https://media.moebelix.com/i/moebelix/PIBmTEfdoTqCXhdOdjUFonNA/?fmt=auto&%24dq%24=',
                'desc' => 'Ha kell egy extra főzőhely a konyhába vagy rendezvényre. Gyors, energiatakarékos és könnyen tisztítható.'
            ],
            [
                'name' => 'Elektromos Fűszerdaráló',
                'price' => 1000,
                'image' => 'https://s13emagst.akamaized.net/products/49680/49679213/images/res_a466993387e06013a30a1a4dcfd36ce7.jpg',
                'desc' => 'Frissen őrölt bors, tengeri só vagy kömény. Gombnyomásra működik, beépített világítással.'
            ],
            [
                'name' => 'Kenyérszeletelő gép',
                'price' => 1200,
                'image' => 'https://adukft.hu/image/cache/catalog/katkep/kenyerszeletelo-870x457.jpg',
                'desc' => 'Masszív fémházas kivitel. Állítható szeletvastagság, kenyérhez, felvágottakhoz vagy kemény sajtokhoz.'
            ],
            [
                'name' => 'Automata Teafőző',
                'price' => 3000,
                'image' => 'https://s13emagst.akamaized.net/products/8153/8152001/images/res_d8b4efb8739d5c3a3bcce6a66479190f.jpg',
                'desc' => 'Beállítható áztatási idő és hőfok. A kosár automatikusan leereszkedik és felemelkedik, ha kész a tea.'
            ],
            [
                'name' => 'Sous-vide Vízfürdő (Kombinált)',
                'price' => 4500,
                'image' => 'https://sousvidechef.hu/wp-content/uploads/2017/02/Hendi-sous-vide.jpg',
                'desc' => 'Nem csak egy rúd, hanem egy komplett hőszigetelt tartály. Még pontosabb hőmérséklet-tartás profi húsokhoz.'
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
