<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Seed factory eszközökhöz (név, kép, magyar címek katalógusával, GPS koordinátákkal).
 */
class KitchenToolFactory extends Factory
{
    /** @var array<int, array{city:string, county:string, lat:float, lng:float}>|null */
    private static ?array $placesCache = null;

    /**
     * Catalog of seed addresses shared with seeders so that multiple tools
     * belonging to the same user can live at the same address.
     *
     * @return array<int, array{city:string, county:string, lat:float, lng:float}>
     */
    public static function placesCatalog(): array
    {
        return self::$placesCache ??= [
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
    }

    /**
     * Build a single full address row (with street/number/postal code + jitter).
     * Used by both the factory and seeders — the latter so that every tool
     * belonging to one user lands at the same address.
     *
     * @return array{country:string, county:string, city:string, postal_code:string, street:string, house_number:string, address:string, latitude:float, longitude:float}
     */
    public static function pickAddress(): array
    {
        $p = fake()->randomElement(self::placesCatalog());

        $jitterLat = (mt_rand() / mt_getrandmax() - 0.5) * 0.05;
        $jitterLng = (mt_rand() / mt_getrandmax() - 0.5) * 0.05;

        $street = fake()->streetName();
        $houseNumber = (string) fake()->numberBetween(1, 150);
        $postalCode = str_pad((string) fake()->numberBetween(1000, 9999), 4, '0', STR_PAD_LEFT);

        return [
            'country'      => 'Magyarország',
            'county'       => $p['county'],
            'city'         => $p['city'],
            'postal_code'  => $postalCode,
            'street'       => $street,
            'house_number' => $houseNumber,
            'address'      => "{$p['city']}, {$street} {$houseNumber}",
            'latitude'     => round($p['lat'] + $jitterLat, 6),
            'longitude'    => round($p['lng'] + $jitterLng, 6),
        ];
    }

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
                'image' => 'https://i.ytimg.com/vi/YHJrbgvjriI/hq720.jpg?sqp=-oaymwEhCK4FEIIDSFryq4qpAxMIARUAAAAAGAElAADIQj0AgKJD&rs=AOn4CLC5D3H9j0tPKwDcv-aiN-aPOgXYiw',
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
                'image' => 'https://tse3.mm.bing.net/th/id/OIP.bu2bOlXhIAbSgiTRM-nIEQHaE8?rs=1&pid=ImgDetMain&o=7&rm=3',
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
                'image' => 'https://www.diamonddeal.hu/uploads/webshop/497/49664/more1_original.jpg',
                'desc' => 'Gőzölős kiflimelegítő tüskével és külön virslifőző tartállyal. Gyors és autentikus hot-dog élmény.'
            ],
            [
                'name' => 'Elektromos Tojásfőző',
                'price' => 800,
                'image' => 'https://cdn.tescoma.com/content/wysiwyg/product-detail/elektricky-varic-vajec-president.jpg',
                'desc' => 'Akár 7 tojáshoz. Beállítható lágy, közepes vagy kemény tojáshoz is, automatikus kikapcsolással.'
            ],
            [
                'name' => 'Kúpos Kávédaráló',
                'price' => 1500,
                'image' => 'https://s13emagst.akamaized.net/products/52924/52923335/images/res_f20654eeb62696aaf569ad6b515c5044.jpg',
                'desc' => 'Állítható őrlési finomság a durvától a porszerűig. Kerámia őrlőművel a tökéletes kávéillatért.'
            ],
            [
                'name' => 'Indukciós Tejhabosító',
                'price' => 1200,
                'image' => 'https://i.pinimg.com/736x/6f/8b/c7/6f8bc79398c71ad4949018ac8bf2ba93.jpg',
                'desc' => 'Selymes tejhab hidegen és melegen is. Cappuccinohoz, lattéhoz vagy forró csokihoz elengedhetetlen.'
            ],
            [
                'name' => 'Zöldség spirálozó',
                'price' => 800,
                'image' => 'https://kesvadasz.hu/img/3449/48000_altpic_1/MICROPLANE_zoldseg_spiralozo.jpg?time=1603114006',
                'desc' => 'Cukkini spagetti és látványos zöldségspirálok pillanatok alatt. 3 különböző cserélhető pengével.'
            ],
            [
                'name' => 'Profi Késélező Gép',
                'price' => 1500,
                'image' => 'https://bollershop.hu/img/72647/581_altpic_1/500x500/dick_rs-duo-150_keselezo_gep_2.webp?time=1698510191',
                'desc' => 'Kétfázisú élezés: csiszolás és polírozás. Minden tompa konyhai kést újra borotvaélessé tesz.'
            ],
            [
                'name' => 'Fánksütő gép',
                'price' => 1200,
                'image' => 'https://images.leadconnectorhq.com/image/f_webp/q_80/r_1200/u_https://storage.googleapis.com/msgsndr/rzFqny3aQPHCTMGPqRZP/media/67f7d6d512053d899ccfdd7e.jpeg',
                'desc' => 'Mini amerikai fánkok sütéséhez. Tapadásmentes bevonat, egyszerre 7 kis fánkot tud készíteni.'
            ],
            [
                'name' => 'Elektromos palacsintasütő',
                'price' => 1500,
                'image' => 'https://palacsintamania.hu/wp-content/uploads/2025/04/elektromos-palacsinta.jpg',
                'desc' => 'Nagy méretű (30cm) sütőlap, egyenletes hőelosztás. Jár hozzá a tésztasimító fa pálca is.'
            ],
            [
                'name' => 'Instant Pot (Multicooker)',
                'price' => 3500,
                'image' => 'https://tse1.mm.bing.net/th/id/OIP.aVDU4LH4xmR0Zs51_e7mYwHaGp?rs=1&pid=ImgDetMain&o=7&rm=3',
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
                'image' => 'https://www.schwua.net/cdn/shop/files/wireless-juicer_3cb68bf2-f066-44cd-8a98-2f9384191c23_1024x.jpg?v=1736237560',
                'desc' => 'Közvetlenül a sportkulacsba turmixol. Csak csavard le a kést, tedd rá a kupakot és már viheted is.'
            ],
            [
                'name' => 'Digitális Precíziós Mérleg',
                'price' => 500,
                'image' => 'https://aucash.hu/img/tartalom/digitalis-merlegek.jpg',
                'desc' => '0.1 gramm pontosságú mérleg. Fűszerekhez, élesztőhöz vagy kávéhoz ideális.'
            ],
            [
                'name' => 'Indukciós Főzőlap (Hordozható)',
                'price' => 1800,
                'image' => 'https://ratinglab.desigusxpro.com/wp-content/uploads/2020/03/kakuyu-vybrat-indukczionnuyu-varochnuyu-panel-800x445.png',
                'desc' => 'Ha kell egy extra főzőhely a konyhába vagy rendezvényre. Gyors, energiatakarékos és könnyen tisztítható.'
            ],
            [
                'name' => 'Elektromos Fűszerdaráló',
                'price' => 1000,
                'image' => 'https://www.lampak.hu/coleamp-mason-elektromos-fuszerdaralo-witney-classic-6xaaa-20-6-cm-img-gg471_03-fd-11.jpg',
                'desc' => 'Frissen őrölt bors, tengeri só vagy kömény. Gombnyomásra működik, beépített világítással.'
            ],
            [
                'name' => 'Kenyérszeletelő gép',
                'price' => 1200,
                'image' => 'https://kenyerszeletelogep.hu/wp-content/uploads/2022/03/automata-26-kenyer-02.jpg',
                'desc' => 'Masszív fémházas kivitel. Állítható szeletvastagság, kenyérhez, felvágottakhoz vagy kemény sajtokhoz.'
            ],
            [
                'name' => 'Automata Teafőző',
                'price' => 3000,
                'image' => 'https://teafozok.hu/wp-content/uploads/sites/29/2025/05/1746899205306x799639164204104100-feature.jpg',
                'desc' => 'Beállítható áztatási idő és hőfok. A kosár automatikusan leereszkedik és felemelkedik, ha kész a tea.'
            ],
            [
                'name' => 'Sous-vide Vízfürdő (Kombinált)',
                'price' => 4500,
                'image' => 'https://blog-content.omahasteaks.com/wp-content/uploads/2022/12/blogwp_sous-vide-king-cuts-scaled.jpg',
                'desc' => 'Nem csak egy rúd, hanem egy komplett hőszigetelt tartály. Még pontosabb hőmérséklet-tartás profi húsokhoz.'
            ]
        ];

        $tool = fake()->randomElement($realTools);

        return array_merge(self::pickAddress(), [
            'user_id' => User::factory(),
            'name' => $tool['name'],
            'description' => $tool['desc'],
            'image_url' => $tool['image'],
            'price_per_day' => $tool['price'] + fake()->randomElement([-500, -200, 0, 500, 1000]),
            'is_available' => fake()->boolean(80),
        ]);
    }
}
