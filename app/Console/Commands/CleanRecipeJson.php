<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Reads a scraped-recipes JSON and writes a canonicalised version:
 *   - Categories: only allow a curated shortlist; everything else is either
 *     remapped via alias tables or dropped. Duplicates on a single recipe
 *     are removed.
 *   - Units: normalise variants ("púpozott ek" → "ek", "szem" → "db", etc.).
 *   - Ingredients: split combined items ("só, bors" → two separate items),
 *     drop empty names, dedupe `(group, name, unit)` per recipe.
 *
 * Usage:
 *   php artisan recipes:clean-json scraped_recipes.json \
 *       --output=scraped_recipes_clean.json
 *   # or dry-run — only prints stats:
 *   php artisan recipes:clean-json scraped_recipes.json --dry-run
 *
 * Edit the CATEGORY_CANON / UNIT_ALIASES constants below to tweak the rules.
 */
class CleanRecipeJson extends Command
{
    protected $signature = 'recipes:clean-json
                            {input=scraped_recipes.json : Input JSON under storage/app}
                            {--output= : Output filename under storage/app (defaults to <input>_clean.json)}
                            {--dry-run : Print stats without writing output}';

    protected $description = 'Normalise categories, units, and ingredients in the scraped recipe JSON.';

    /**
     * Canonical category name → list of aliases / noisy names that map to it.
     * All comparisons are lowercase-trim. The canonical spelling is what ends
     * up in the output.
     */
    private const CATEGORY_CANON = [
        'Desszertek'            => ['desszert', 'desszertek', 'fantasztikus desszertek', 'gyors desszertek', 'mutatós desszertek', 'nyári desszertek'],
        'Sütemények'            => ['süti', 'sütik', 'sütemény', 'sütemények', 'megúszós sütik', 'gyors sütik', 'édes süti'],
        'Torták'                => ['torta', 'torták', 'tortadíszítés'],
        'Palacsinták'           => ['palacsinta', 'palacsinták'],
        'Pékség'                => ['pékség', 'kenyér', 'kenyerek', 'kalács', 'pogácsa', 'péksütemények', 'pizzatészta'],
        'Leveles tésztás sütik' => ['leveles tésztás sütik', 'leveles tészta'],
        'Karácsonyi desszertek' => ['karácsonyi desszertek'],
        'Levesek'               => ['leves', 'levesek'],
        'Tészták'               => ['tészta', 'tészták', 'gyors tészták', 'spagetti', 'gnocchi', 'lasagne'],
        'Saláták'               => ['saláta', 'saláták'],
        'Köretek'               => ['köret', 'köretek'],
        'Szendvicsek'           => ['szendvics', 'szendvicsek'],
        'Reggeli'               => ['reggeli', 'a legjobb reggelik', 'gyors reggelik'],
        'Italok'                => ['ital', 'italok', 'koktél', 'koktélok', 'smoothie'],
        'Húsételek'             => ['hús', 'húsok', 'húsételek', 'húsos kaják'],
        'Csirke'                => ['csirke', 'csirkemell', 'csirkehúsos ételek', 'csirkemell receptek', 'csirkecomb', 'csirkeszárny'],
        'Sertés'                => ['sertés', 'sertéshúsos ételek', 'sertéstarja receptek', 'darált sertéshús receptek', 'tarja', 'karaj', 'sertéskaraj', 'sertéscomb', 'malac'],
        'Marha'                 => ['marha', 'marhahúsos ételek', 'darált marhahús receptek', 'bélszín'],
        'Halételek'             => ['hal', 'halak', 'halételek', 'lazac', 'tonhal', 'pisztráng'],
        'Kolbászos ételek'      => ['kolbász', 'kolbászos ételek'],
        'Vegetáriánus'          => ['vega', 'vegetáriánus', 'vegetáriánus ételek'],
        'Vegán'                 => ['vegán', 'vegán receptek'],
        'Egészséges / Fitt'     => ['fitt', 'egészséges', 'egészséges / fitt'],
        'Gluténmentes'          => ['gluténmentes', 'gluténmentes receptek'],
        'Laktózmentes'          => ['laktózmentes'],
        'Cukormentes'           => ['cukormentes'],
        'Karácsonyi'            => ['karácsony', 'karácsonyi', 'karácsonyi receptek'],
        'Húsvéti'               => ['húsvét', 'húsvéti', 'húsvéti ételek'],
        'Nyári receptek'        => ['nyári', 'nyári receptek'],
        'Szezonális'            => ['szezonális', 'szezonális receptek'],
        'Születésnapi'          => ['születésnap', 'születésnapi receptek'],
        'Grillszezon'           => ['grill', 'grillezett', 'grillszezon', 'bbq'],
        'Gyors ételek'          => ['instant', 'megúszós kaják', 'okos receptek', 'gyors', 'gyors ebédek'],
        'Egytepsis ételek'      => ['egytepsis kaják', 'egytepsis'],
        'Olcsó ételek'          => ['olcsó', 'olcsó ételek és receptek', 'olcsó ebédek'],
        'Brutális kaják'        => ['brutális kaják'],
        'Street food'           => ['street food', 'burger', 'hamburger', 'pizza'],
        'Ázsiai konyha'         => ['ázsiai kaják', 'ázsiai'],
        'Mediterrán'            => ['mediterrán', 'mediterrán receptek'],
        'Magyaros konyha'       => ['magyaros', 'magyaros konyha'],
        'Krumplis ételek'       => ['krumpli', 'burgonya', 'krumplis ételek'],
        'Főzelékek'             => ['főzelék', 'főzelékek'],
        'Tízórai és Uzsonna'    => ['tízórai', 'uzsonna'],
        'Kids'                  => ['kids', 'gyerek', 'gyerekek'],
        'Alapreceptek'          => ['alapreceptek', 'alaprecept'],
    ];

    /**
     * Whitespace- and casing-normalised unit strings on the left → canonical
     * unit on the right. Everything not listed here passes through unchanged.
     */
    private const UNIT_ALIASES = [
        'púpozott ek'  => 'ek', 'csapott ek' => 'ek', 'nagy ek' => 'ek',
        'púpozott tk'  => 'tk', 'csapott tk' => 'tk', 'nagy tk' => 'tk',
        'púpozott mk'  => 'mk', 'csapott mk' => 'mk',
        'kis csokor'   => 'csokor', 'nagy csokor' => 'csokor', 'csomó' => 'csokor', 'köteg' => 'csokor',
        'kis marék'    => 'marék', 'nagy marék' => 'marék',
        'nagy csipet'  => 'csipet', 'késhegynyi' => 'csipet', 'körömnyi' => 'csipet', 'reszelésnyi' => 'csipet',
        'cm-es'        => 'cm',     'ujjnyi'    => 'cm',
        'kis konzerv'  => 'konzerv',
        'doboz'        => 'db',  'szem'  => 'db', 'lap'  => 'db', 'golyó' => 'db',
        'gömb'         => 'db',  'tucat' => 'db', 'karika' => 'db', 'diónyi' => 'db',
        'közepes'      => 'db',  'filter' => 'db', 'egész' => 'db',
        'cikk'         => 'gerezd',
    ];

    /**
     * Combined ingredient items to split into separate entries (lowercase key).
     * Each sub-item inherits the parent's quantity/unit (usually both empty).
     */
    private const INGREDIENT_SPLIT = [
        'só, bors' => ['só', 'bors'],
        'só bors'  => ['só', 'bors'],
        'só és bors' => ['só', 'bors'],
        'só-bors'  => ['só', 'bors'],
    ];

    /**
     * Canonical ingredient name → list of aliases that should be collapsed to it.
     * Covers the ~35 most common duplicate groups from the scraped data;
     * everything else passes through unchanged.
     */
    private const INGREDIENT_CANON = [
        // Staples
        'só'                      => ['kősó', 'tengeri só', 'durva tengeri só', 'nagyszemű tengeri só', 'nagy szemű tengeri só', 'durva só', 'nagyszemű só', 'szemű só', 'maldon-só', 'füstölt maldon-só', 'sópehely'],
        'bors'                    => ['fekete bors', 'őrölt bors', 'őrölt fekete bors', 'feketebors', 'frissen őrölt bors', 'frissen őrölt fekete bors', 'jó sok frissen őrölt bors', 'frissen tört feketebors', 'tört fekete bors', 'só, frissen őrölt bors', 'só, frissen őrölt durva bors', 'só, frissen őrölt fekete bors', 'só, őrölt fekete bors', 'só, bors', 'bors, só'],
        'fehér bors'              => ['őrölt fehérbors', 'fehérbors'],
        'szecsuáni bors'          => ['őrölt szecsuáni bors', 'tört szecsuáni bors', 'egész szecsuáni bors', 'durvára tört szecsuáni bors'],
        'rózsabors'               => ['őrölt rózsabors', 'frissen tört rózsabors', 'egész rózsabors'],
        'cayenne bors'            => ['cayenne-bors', 'cayanne bors', 'őrölt cayenne-bors'],
        'tarkabors'               => ['tarka bors', 'só, tarkabors', 'durva tarka bors', 'durvára őrölt tarkabors'],
        'színes bors'             => ['őrölt színes bors', 'színes tört bors', 'színes egész bors', 'tört színes bors', 'só, színes bors'],
        'finomliszt'              => ['liszt', 'búzaliszt', 'kenyérliszt', 'rétesliszt', 'fehér liszt', 'sima liszt', 'bl 80 liszt', 'bl 80-as kenyérliszt', 'bl80-as liszt', 'bl80-as kenyérliszt', 'bl55 liszt', 'sima kenyérliszt', 'prémium minőségű kenyérliszt', 'süteményliszt', 'bő rétesliszt', 'rétesliszt a kelesztéshez', 'tészta liszt', '00-ás liszt', '00-s liszt', '00-ás tésztaliszt', 'liszt, lehetőleg', 'liszt a beleforgatáshoz', 'kb. 10 g liszt'],
        'pizzaliszt'              => ['00-ás pizzaliszt', '00-s pizzaliszt'],
        'teljes kiőrlésű liszt'   => ['teljeskiőrlésű liszt', 'teljes kiőrlésű búzaliszt', 'teljes kiőrlésű tönkölybúzaliszt'],
        'cukor'                   => ['kristálycukor', 'fehér cukor', 'sütőcukor', 'ek cukor', 'ek. kristálycukor', 'teáskanál cukor', 'cukorszirup', 'ízlés szerint cukorszirup', 'cukroszirup', 'citromos cukorszirup', 'koronás szirupcukor', 'szirupcukor', 'gyöngycukor'],
        'porcukor'                => ['finomított porcukor', 'koronás porcukor', 'porcukor a forgatáshoz', 'porcukor a szóráshoz', 'porcukor a tetejére', 'a tetejére: porcukor', 'porcukor a tésztába', 'evőkanál porcukor', 'ek. porcukor', 'tk porcukor a szóráshoz', 'ízlés szerint porcukor'],
        'barna cukor'             => ['nádcukor', 'mascobado', 'sötét barna cukor', 'sötétbarna cukor', 'világos barna cukor', 'barna nádcukor', 'barna nád kristálycukor', 'barnacukor', 'barna kandiscukor'],
        'napraforgóolaj'          => ['olaj', 'étolaj', 'napraforgó olaj', 'napraforgó-étolaj', 'ek. olaj', 'liter olaj', 'olaj olaj', 'olaj a lekenéshez', 'olaj/vaj', 'bő olaj', 'bő étolaj', 'bő étolaj sütéshez', 'bő étolaj a konfitáláshoz', 'bő napraforgóolaj', 'kevés olaj', 'kevés étolaj', 'evőkanál olaj', 'olajspray', 'olajspray és liszt', 'sütőspray', 'olívaolajspray', 'sütéshez olívaolaj spray', 'olaj a kifőtt nokedlire', 'olaj a májhoz', 'olaj a bulgurhoz', 'olaj a gofrisütő kikenéséhez', 'olaj olaj', 'semleges olaj', 'semleges ízű étolaj', 'növényi olaj', 'kukoricacsíra-olaj'],
        'olívaolaj'               => ['extra szűz olívaolaj', 'extraszűz olívaolaj', 'szűz olívaolaj', 'minos görög olívaolaj', 'evőkanál olívaolaj', 'm olívaolaj', 'kb. 2 ek olívaolaj', 'pár ek olívaolaj', 'pár csepp olívaolaj', 'nem extra szűz olívaolaj', 'olívaolaj a padlizsán bedörzsöléshez', 'olívaolaj a tál kikenéséhez', 'olívaolaj a tároláshoz', 'petrezselymes olívaolaj'],
        'kókuszolaj'              => ['kókuszzsír', 'g kókuszolaj', 'felolvasztott kókuszolaj', 'lágy, szoba-hőmérsékletű kókuszzsír', 'kókuszolaj a lekenéshez', 'kókuszszír'],
        'vaj'                     => ['olvasztott vaj', 'puha vaj', 'szobahőmérsékletű vaj', 'olvadt vaj', 'lágy vaj', 'sótlan vaj', 'tisztított vaj', 'barnított vaj', 'kocka vaj', 'kevés vaj', 'csökkentett zsírtartalmú vaj', 'hideg vaj', 'márkázott vaj', 'ek. sós vaj', 'sós vaj', 'vaj a fedéshez', 'vaj a serpenyő kikenéséhez', 'vaj a tetejére', 'fagyasztott vaj', 'egészen puha vaj', 'vaj és liszt', 'vaj, felolvasztva', 'vaj, megolvasztva', 'pici vaj és liszt', 'kevés vaj és liszt', 'evőkanál vaj', 'hideg vaj kis kockákra vágva', 'kenőmargarin', 'margarin', 'lágy margarin', 'puha margarin', 'laktózmentes margarin', 'szobahőmérséklet vaj'],
        'sertészsír'              => ['lágy sertészsír', 'lágy sertészsír a kelesztéshez', 'hideg sertészsír', 'olvasztott sertészsír', 'sertés zsír', 'zsír', 'setészsír'],
        'sütőpor'                 => ['sütőpor (kálium-hidrogén-tartarát)', 'kk sütőpor', 'cs sütőpor', 'csipet sütőpor', 'fél csomag sütőpor', 'sütőport', 'mézeskalácsos sütőpor', 'sütőpor mézeskalács-fűszerkeverékkel'],
        'szódabikarbóna'          => ['szódabikarbona', 'teáskanál szódabikarbóna'],
        'vaníliás cukor'          => ['vaníliáscukor', 'cs vaníliás cukor', 'bourbon vaníliás cukor', 'vaníliás porcukor'],
        'vaníliaaroma'            => ['vanília aroma', 'vaníliakivonat', 'vanília kivonat', 'pár csepp vaníliakivonat', 'teáskanál vaníliakivonat', 'vaníliaesszencia', 'pár csepp vaníliaesszencia'],
        'vaníliarúd'              => ['rúd vanília', 'vaníliarúd kikapart magjai', 'vaníliarúd kikapart magja', 'vanília kikapart magja', 'vanília kikapart magjai', 'vaníliamag', 'fél vaníliarúd'],
        'vaníliaőrlemény'         => ['őrölt vanília', 'vaníliamag-őrlemény', 'vanília', 'vaníliaőrlemény és fahéj vegyesen'],
        'vaníliapaszta'           => ['tubus bourbon vaníliapaszta'],
        'vaníliás pudingpor'      => ['vaníliaízű pudingpor', 'vaníliapuding-por'],
        'méz'                     => ['virágméz', 'akácméz', 'olvasztott méz', 'méz/juharszirup/agave szirup', 'méz/ juharszirup/agave szirup'],
        'juharszirup'             => [],
        'aranyszirup'             => ['golden szirup', 'arany szirup'],

        // Hagymák
        'vöröshagyma'             => ['hagyma', 'vörös hagyma'],
        'lilahagyma'              => ['lila hagyma'],
        'újhagyma'                => ['új hagyma', 'zöldhagyma', 'zöld hagyma', 'újhagyma zöldje', 'sonkahagyma'],

        // Zöldségek
        'burgonya'                => ['krumpli', 'új burgonya', 'új krumpli', 'fiatal krumpli', 'főtt krumpli', 'főtt újburgonya'],
        'sárgarépa'               => ['répa', 'reszelt sárgarépa', 'bébi sárgarépa'],
        'fehérrépa'               => ['petrezselyemgyökér', 'fehér répa'],
        'paradicsom'              => ['friss paradicsom'],
        'sűrített paradicsom'     => ['paradicsompüré'],
        'passzírozott paradicsom' => ['passata', 'passata (passzírozott paradicsom)', 'paradicsom passata', 'darabolt paradicsom', 'darált paradicsom'],
        'tv-paprika'              => ['paprika (tv)', 'fehér paprika'],
        'paradicsomlé'            => [],
        'paprikakrém'             => ['darált paprika-krém', 'darált paprikakrém', 'darált paprika', 'daráltpaprika-krém', 'csípős daráltpaprika-krém', 'házi fűszeres paprikakrém', 'házi, fűszeres paprikakrém', 'darált édespaprika-krém', 'édespaprika-krém', 'erőspaprika-krém', 'darált édes paprika', 'erős darált paprika'],
        'kukorica'                => ['konzerv kukorica', 'fagyasztott kukorica', 'csöves kukorica', 'előfőzött kukorica', 'pattogatott kukorica', 'pattogtatni való kukorica'],
        'édesburgonya'            => ['főtt édesburgonya', 'fagyasztott édesburgonya'],
        'zöldborsó'               => ['fagyasztott zöldborsó', 'konzerv zöldborsó', 'zöldborsókonzerv', 'friss zöldborsó'],
        'zöldbab'                 => ['fagyasztott zöldbab', 'konzerv zöldbab'],
        'karfiol'                 => ['karfiolrózsa', 'fagyasztott karfiol'],
        'spenót'                  => ['fagyasztott spenót'],
        'brokkoli'                => [],
        'cékla'                   => ['főtt cékla', 'savanyított cékla', 'gőzben párolt céklakocka', 'sült cékla', 'céklalé'],
        'zeller'                  => ['zellergumó'],
        'szárzeller'              => [],
        'sütőtök'                 => ['főtt sütőtök', 'sült sütőtök', 'sütőtökpüré', 'hokkaidó tök', 'vajtök'],
        'cukkini'                 => [],
        'padlizsán'               => [],

        // Fűszernövények (friss → egyszerű név)
        'petrezselyem'            => ['friss petrezselyem', 'petrezselyemzöld', 'petrezselyem zöld', 'friss petrezselyem apróra vágva', 'vágott petrezselyem', 'csokor friss petrezselyem', 'csokor petrezselyem', 'csokro friss petrezselyem', 'petrezselyem aprítva', 'petrezselyem felaprítva', 'pár levél petrezselyem', 'néhány szál petrezselyemzöld', 'néhány levél petrezselyemzöld', 'néhány szál friss petrezselyemzöld', 'szárított petrezselyem', 'óriás csokor friss petrezselyem', 'fagyasztott petrezselyem'],
        'bazsalikom'              => ['friss bazsalikom', 'friss bazsalikomlevél', 'friss bazsalikomlevelek', 'friss bazsalikom levele', 'pár levél friss bazsalikom', 'bazsalikomlevél', 'bazsalikom levél', 'néhány friss bazsalikomlevél', 'pár db bazsalikomlevél', 'levél friss bazsalikom', 'thai bazsalikom', 'marék friss bazsalikom', 'maréknyi friss bazsalikom', 'kisebb marék friss bazsalikom', 'kis maréknyi friss bazsalikom', 'óriás csokor friss bazsalikom', 'csokor friss bazsalikom', 'szárított bazsalikom'],
        'kapor'                   => ['friss kapor', 'pár szál kapor', 'aprított friss kapor', 'friss aprított kapor', 'pár levél kapor', 'szárított kapor', 'csokor kapor', 'néhány kaporlevél', 'friss, aprított kapor'],
        'snidling'                => ['friss snidling', 'metélőhagyma', 'néhány szál friss snidling', 'néhány szál snidling', 'pár szál snidling', 'snidling felaprítva', 'szárított snidling', 'kb. 10 szál snidling', 'néhány szál friss snidling és petrezselyem'],
        'koriander'               => ['friss koriander', 'koriander levelei', 'friss korianderlevél', 'pár levél koriander', 'néhány levél koriander', 'csokor koriander', 'fél csokor koriander', 'kis csokor koriander', 'pici csokor koriander', 'korianderzöld'],
        'menta'                   => ['friss menta', 'mentalevél', 'levél menta', 'mentalevél apróra vágva', 'mentalevelek', 'néhány mentalevél', 'néhány levél menta', 'pár levél menta', 'pár szem mentalevél', 'menta levele', 'pár levél friss menta tálaláshoz', 'pár szem mentalevél'],
        'rozmaring'               => ['friss rozmaring', 'pár ág rozmaring', 'ág rozmaring', 'apróra vágott rozmaring', 'finomra vágott rozmaring', 'rozmaring levelei', 'friss vágott rozmaring', 'aprított rozmaring', 'friss, aprított rozmaring'],
        'kakukkfű'                => ['friss kakukkfű', 'pár ág kakukkfű', 'finomra vágott kakukkfű', 'aprított friss kakukkfű', 'aprított kakukkfű', 'apróra vágott kakukkfű', 'szárított kakukkfű', 'őrölt kakukkfű'],
        'oregánó'                 => ['friss oregánó', 'oregano', 'szárított oregánó', 'oregano', 'őrölt oregánó', 'egy kevés oregánó', 'kevés oregánó'],
        'majoránna'               => ['morzsolt majoránna', 'őrölt majoránna', 'szárított majoránna', 'majorana'],
        'tárkony'                 => ['friss tárkony', 'szárított tárkony', 'pár levél tárkony', 'morzsolt tárkony'],
        'zsálya'                  => ['zsályalevél', 'friss zsálya', 'friss zsályalevél', 'zsályalevelek', 'aprított zsályalevél', 'pár szál friss zsálya', 'pár levél zsálya', 'pár db zsályalevél', 'morzsolt zsálya', 'szárított zsálya', 'friss aprított zsálya', 'zsályavirág'],
        'lestyán'                 => ['szárított lestyán', 'morzsolt lestyán'],
        'levendula'               => ['szárított levendula'],
        'kapribogyó'              => ['kapribogyó lében', 'sóban eltett kapribogyó', 'kapribogyó aprítva', 'kaprigyümölcs'],

        // Őrölt fűszerek → alapforma
        'fahéj'                   => ['őrölt fahéj', 'fahéj a tetejére', 'fahéjas cukor a tetejére', 'pár csepp fahéj', 'pár csipet fahéj', 'rúd fahéj', 'egész fahéj', 'fahéjrúd'],
        'kömény'                  => ['őrölt kömény', 'köménymag', 'fél tk őrölt kömény', 'fűszerkömény', 'őrölt fűszerkömény', 'egész fűszerkömény'],
        'római kömény'            => ['őrölt római kömény', 'római köménymag', 'egész római köménymag'],
        'szerecsendió'            => ['őrölt szerecsendió', 'őrölt szerecsendió-virág'],
        'koriandermag'            => ['őrölt koriandermag', 'negyed tk őrölt koriandermag', 'koriander mag', 'korianderpor'],
        'gyömbér'                 => ['őrölt gyömbér', 'friss gyömbér', 'reszelt gyömbér', 'frissen reszelt gyömbér', 'cm friss gyömbér', 'cm gyömbér', 'cm friss reszelt gyömbér', 'cm frissen reszelt gyömbér', 'cm reszelt gyömbér', 'cm gyömbér reszelve', 'cm gyömbér lereszelve', 'gyömbér lereszelve', 'gyömbér reszelve', 'finomra reszelt gyömbér', 'friss reszelt gyömbér', 'hüvelyknyi gyömbér', 'nagy hüvelyknyi gyömbér', 'nagyobb gyömbér', 'gyömbérpor', 'aszalt gyömbér', 'gyömbér mix', 'gyömbérdarab', 'gyömbér apróra vágva', 'kandírozott gyömbér', 'gyömbérpaszta', 'galangálgyökérpor', 'cm-nyi friss gyömbér'],
        'szegfűszeg'              => ['őrölt szegfűszeg'],
        'szegfűbors'              => ['őrölt szegfűbors'],
        'csillagánizs'            => ['egész csillagánizs', 'őrölt csillagánizs'],
        'kardamom'                => ['őrölt kardamom', 'egész kardamom', 'zöld kardamom', 'őrölt zöld kardamom'],
        'kurkuma'                 => ['kurkumapor', 'őrölt kurkuma'],
        'szumák'                  => ['sumac', 'sumac fűszer', 'őrölt szumák'],
        'ötfűszer-keverék'        => ['kínai ötfűszer-keverék', 'sk shanghai kínai ötfűszer-keverék'],
        'garam masala'            => ['garam masala fűszerkeverék'],
        'fűszerpaprika'           => ['édes fűszerpaprika', 'pirospaprika', 'őrölt pirospaprika'],
        'füstölt fűszerpaprika'   => ['füstölt pirospapirka', 'őrölt füstölt paprika', 'őrölt, füstölt pirospaprika'],
        'chilipehely'             => ['cayenne-chilipehely', 'édes chilipehely', 'pár csipet chilipehely', 'ízlés szerint chilipehely', 'frissen őrölt chilipehely', 'szárított chilipehely', 'füstölt chipotlepehely', 'chipotle-pehely', 'chipotlepehely', 'morzsolt chili', 'koreai chilipehely', 'csípőspaprika-pehely', 'kevés szárított chili', 'hosszú szárított chili', 'szárított chili', 'száraz chili'],
        'chilipor'                => ['csípőspaprika-por', 'őrölt chili', 'őrölt chilli', 'őrölt chilipaprika'],

        // Sajt-variációk ("X sajt" → "X")
        'parmezán'                => ['parmezán sajt', 'frissen reszelt parmezán', 'reszelt parmezán', 'parmigiano', 'parmigiano reggiano', 'reszelt parmezán sajt', 'őrölt parmezán', 'korong parmezánchips', 'parmezán héja', 'parmezánhéj', 'parmezánforgács', 'grana padano', 'grana padano sajt'],
        'mozzarella'              => ['mozzarella sajt', 'friss mozzarella', 'minimozzarella', 'mini mozzarella', 'mozarella', 'bufala mozzarella', 'bivalymozzarella', 'pizzamozzarella', 'reszelt pizzamozzarella', 'light reszelt mozzarella', 'light mozzarella', 'mozarellagolyó', 'mozzarellagolyó', 'mini mozzarellagolyó', 'light mini mozzarellagolyó', 'light mozzarellagolyó', 'kemény mozzarella', 'kemény mozzarella sajt', 'mozzarella sajt snack', 'reszelhető mozzarella sajt', 'reszelhető tömb mozzarella', 'tömb mozzarella', 'szeletelt mozzarella', 'zsírszegény mozzarella', 'zsírszegény reszelt mozzarella', 'vizes mozzarella', 'vizes mozzarella sajt', 'reszelt mozzarella', 'reszelt mozzarella sajt', 'szarvasi mozzarella chilis grillsajt', 'chilis grill mozzarella', 'chilis grillmozzarella'],
        'trappista'               => ['trappista sajt', 'reszelt trappista', 'reszelt trappista sajt', 'szeletelt trappista', 'szeletelt trappista sajt', 'light trappista', 'light trappista sajt', 'reszelt trappista sajt'],
        'cheddar'                 => ['cheddar sajt', 'fehér cheddar', 'fehér cheddar sajt', 'érlelt fehér cheddar', 'sárga cheddar', 'sárga cheddar sajt', 'vörös cheddar', 'vörös cheddar sajt', 'reszelt vörös cheddar', 'reszelt vörös cheddar sajt', 'reszelt sárga cheddar', 'szeletelt sárga cheddar sajt', 'szeletelt cheddar sajt', 'reszelt cheddar', 'reszelt cheddar sajt', 'cheddar a tetejére', 'cheddar ízű toast sajt', 'cheddar lapkasajt'],
        'gouda'                   => ['gouda sajt', 'laktózmentes gouda', 'laktózmentes gouda sajt', 'reszelt gouda sajt'],
        'mascarpone'              => ['mascarpone sajt', 'mascaporne', 'hideg mascarpone', 'light mascarpone', 'zsírszegény mascarpone', 'laktózmentes mascarpone'],
        'ricotta'                 => ['ricotta sajt'],
        'feta'                    => ['feta sajt', 'fetasajt', 'krémes feta', 'keményebb feta', 'morzsolt feta sajt', 'darab feta sajt', 'db feta'],
        'kecskesajt'              => ['krémes kecskesajt', 'lágy kecskesajt', 'lágy, formázható kecskesajt', 'kecskekrémsajt', 'félkemény kecskesajt', 'keményebb kecskesajt', 'penészes kecskesajt', 'gomolya kecskesajt', 'zöldfűszeres kecskesajt', 'kerek kecskesajt kettévágva', 'grillezhető kecskesajt'],
        'camembert'               => ['camembert sajt', 'natúr camembert', 'natúr camembert sajt', 'grillcamembert', 'grillezni való camembert', 'grillezni való camembert sajt', 'grill camembert sajt', 'grill camembert áfonyaszósszal', 'chilis camembert sajt', 'tihany camembert sajt', 'tihany natúr camembert', '80 g-os grillezni való camembert', 'zöldborsos camembert sajt', 'zöldfűszeres camembert'],
        'krémsajt'                => ['natúr krémsajt', 'light natúr krémsajt', 'hideg krémsajt', 'tömlős sajtkrém', 'snidlinges krémsajt', 'laktózmentes krémsajt', 'light sajtkrém', 'philadelphia krémsajt', 'krémfehér sajt', 'krémfehérsajt', 'tömlős krémsajt'],
        'ementáli sajt'           => ['szeletelt ementáli sajt', 'ementáli'],
        'gorgonzola'              => ['gorgonzola sajt', 'gorgonzola dolce'],
        'pecorino sajt'           => ['pecorino', 'pecorino romano', 'pecorino romano sajt', 'reszelt pecorino sajt'],
        'edami sajt'              => ['edami', 'füstölt edami sajt'],
        'füstölt sajt'            => ['reszelt füstölt sajt', 'tömlős füstölt sajt'],

        // Tej és tejtermék
        'tej'                     => ['laktózmentes tej', 'langyos tej', 'meleg tej', 'hideg tej', 'hideg laktózmentes tej', 'uht tej', '1,5%-os tej', '3,5%-os langyos tej', 'zsíros tej', 'zsírszegény tej', 'sovány tej', 'min. 2.8%-os tej', 'langyos zsírszegény tej', 'kevés tej', 'forró tej', 'tej az áztatáshoz', 'tej részletekben adagolva', 'ml tej'],
        'növényi tej'             => ['zsíros növényi tej', 'langyos növényi tej', 'növényi alapú tejszín-alternatíva'],
        'kókusztej'               => ['konzerv kókusztej', 'konzerves kókusztej', 'konzerv light kókusztej', 'cukormentes kókusztej', 'zsíros kókusztej', 'sűrű kókusztej', 'jól behűtött kókusztej', 'meleg kókusztej', 'light kókusztej', 'kókusztejital', 'kókusztejkonzerv', 'konzerv light kókusztej'],
        'kókusztejszín'           => ['zsíros kókusztejszín-konzerv', 'konzerv kókusztejszín', 'zsíros kókuszkonzerv'],
        'mandulatej'              => ['cukormentes mandulaital', 'mandulaital'],
        'rizstej'                 => ['vaníliás rizstej'],
        'sűrített tej'            => ['édesítetlen sűrített tej', 'cukrozatlan sűrített tej', 'cukrozott sűrített tej', 'sűrített tartós kávétej'],
        'tejszín'                 => ['30%-os tejszín', '35%-os tejszín', 'forró tejszín', 'hideg tejszín', 'zsíros tejszín', 'tejszín a tetejére', 'rizstejszín', 'vegán tejszín'],
        'habtejszín'              => ['habtejszín (30%)', 'cukrászhab', '30%-os cukrozatlan habtejszín', 'cukrozatlan habtejszín', 'cukrozatlan hideg habtejszín', 'hideg cukrozatlan habtejszín', 'hideg habtejszín', 'hideg, cukrozatlan habtejszín', 'light habtejszín', 'féltartós habtejszín', 'növényi habtejszín', 'ml habtejszín', 'tejszínhab a tetejére', 'tejszínhab', 'cukrozatlan tejszínhab', 'tubus tejszínhab', 'növényi tejszínhab', 'flakon bolti növényi tejszínhab', 'flakon bolti tejszínhab'],
        'főzőtejszín'             => ['főzőtejszín (20%)', 'főzőhab', '20%-os főzőtejszín', 'laktózmentes főzőtejszín', 'növényi főzőtejszín'],
        'tejföl'                  => ['zsíros tejföl', 'cukros tejföl', 'élőflórás tejföl', 'fél ek tejföl', 'hideg tejföl', 'kb. 50 g tejföl', 'pohár tejföl', 'kis pohár tejföl', 'doboz tejföl', 'nagy doboz tejföl', 'pár ek tejföl', 'fokhagymás tejföl', 'laktózmentes tejföl'],
        'vegán tejföl'            => ['vegán "tejföl"', 'vegán tejföl alternatíva', 'növényi tejföl', 'növényi alapú tejföl-alternatíva'],
        'görög joghurt'           => ['sűrű görög joghurt', 'light görög joghurt', 'zsírszegény görög joghurt', 'zsíros görög joghurt', 'laktózmentes görög joghurt', 'magas zsírtartalmú görög joghurt', 'zsíros, natúr görög joghurt', 'ek görög joghurt'],
        'natúr joghurt'           => ['zsírszegény natúr joghurt', 'laktózmentes joghurt', 'krémes joghurt', 'light joghurt', 'zsírosabb joghurt', 'zsírszegény joghurt', 'joghurt'],
        'túró'                    => ['tehéntúró', 'krémes tehéntúró', 'krémes túró', 'zsíros túró', 'zsírszegény túró', 'sovány túró', 'sovány tehéntúró', 'zsírszegény tehéntúró', 'félzsíros túró', 'félzsíros poharas túró', 'rögös túró', 'nem rögös túró', 'laktózmentes túró', 'krémtúró'],
        'tojás'                   => ['m-es tojás', 'nagyobb tojás', 'felvert tojás', 'fél tojás', 'tojás felverve', 'tojás a lekenéshez', 'tojás a tészta kenéséhez', 'tojás a vendégek száma szerint', 'tojás kettéválasztva', 'tojás pár csepp vízzel elkeverve', 'tojás, szétválasztva', 'tojás 1 csipet sóval', 'szoba-hőmérsékletű tojás'],
        'tojásfehérje'            => ['tojásfehére'],
        'tojássárgája'            => ['tojás sárgája', 'tojássárgája a lekenéshez'],
        'keménytojás'             => ['főtt kemény tojás', 'keményre főtt tojás', 'főtt tojás', 'perces főtt tojás', '5 perces főtt tojás'],

        // Csokoládé
        'étcsokoládé'             => ['étcsoki', 'étcsoki csepp', 'étcsokicsepp', 'étcsokichips', 'étcsokiforgács', 'étcsokoládé csepp', 'étcsokoládé pasztilla', 'étcsoki pasztilla', 'étcsokipasztilla', 'étcsokoládé-pasztilla', 'aprított étcsokoládé', 'hűtőhideg étcsokoládé', 'cukormentes étcsoki', 'cukormentes étcsokoládé', 'apróra vágott cukormentes étcsoki', 'min. 60%-os étcsoki', 'min. 70%-os étcsoki', '60%-os étcsokoládé', '70%-os étcsokoládé', '80%-os étcsokoládé', '60-70%-os étcsokoládé', 'cukor- és laktózmentes étcsoki', 'magas kakaótartalmú étcsoki', 'cukrozatlan étcsoki min. 70% kakaóvaj-tartalommal', 'jó minőségű min. 50%-os étcsoki', 'étcsoki a tetejére', 'csokoládé', 'csoki', 'minőségi csoki', 'reszelt étcsoki', 'reszelt csoki', 'fehér csoki apróra törve', 'néhány kocka csoki', 'tábla étcsoki', 'apróra vágott étcsoki', 'vegán étcsoki'],
        'fehércsoki'              => ['fehér csokoládé', 'fehér csoki', 'fehércsoki-pasztilla', 'fehércsoki forgács', 'cukormentes fehércsoki-pasztilla', 'cukormentes fehér csoki', 'olvasztott fehércsokoládé', 'apróra vágott fehércsoki', 'fehércsokoládé'],
        'tejcsoki'                => ['tejcsokoládé', 'tejcsoki pasztilla', 'tejcsokipasztilla', 'karamellás kekszes tejcsoki', 'cukormentes tejcsoki'],
        'csokipasztilla'          => ['csokicsepp', 'csokidara', 'csokoládédara', 'csokoládé csepp', 'csokireszelék', 'csokiforgács', 'pár szem csokipasztilla', 'egy marék csokipasztilla'],
        'csokiöntet'              => ['csokoládészósz', 'csokoládékrém'],

        // Lekvár
        'baracklekvár'            => ['sárgabaracklekvár', 'cukormentes sárgabaracklekvár'],
        'meggylekvár'             => ['cukormentes meggylekvár', 'meggybefőtt', 'meggybefőttlé'],
        'szilvalekvár'            => ['sűrű szilvalekvár'],
        'eperlekvár'              => ['eperdzsem', 'szamócalekvár'],
        'málnalekvár'             => [],
        'áfonyalekvár'            => ['vörösáfonya-lekvár'],
        'narancslekvár'           => ['keserű narancslekvár'],
        'körtelekvár'             => [],
        'almalekvár'              => [],
        'cseresznyelekvár'        => [],
        'fügelekvár'              => [],
        'ribizlilekvár'           => [],
        'lekvár'                  => ['sütésálló lekvár', 'cukormentes lekvár'],

        // Fűszerkeverékek
        'curry fűszerkeverék'     => ['curry-fűszerkeverék', 'currypor', 'currypaszta', 'curry paszta', 'madras curry fűszerkeverék', 'madras currypor', 'sárga currypaszta', 'sárga currypor', 'japán currypor', 'csirkecurry-fűszerkeverék'],
        'tikka masala fűszerkeverék' => ['sótlan tikka masala fűszerkeverék'],
        'mézeskalács fűszerkeverék'  => ['mézeskalácsfűszer', 'pumpkin spice fűszerkeverék', 'sk mézeskalács fűszerkeverék'],
        'gyros fűszerkeverék'     => ['gyros-fűszerkeverék'],
        'bbq fűszerkeverék'       => ['bbq-szósz', 'bbq szósz', 'barbecue szósz', 'csomag juharszirupos bbq tarja', 'füstös texas bbq fűszerkeverék', 'miami bbq fűszerkeverék', 'narancsos bbq szósz', 'light bbq szósz', 'szárnyas fűszerkeverék', 'sültcsirke-fűszerkeverék'],
        'mexikói fűszerkeverék'   => ['sk mexikói fűszerkeverék'],
        'tex-mex fűszerkeverék'   => ['sk tijuana tex-mex fűszerkeverék', 'street kitchen tijuana tex-mex fűszerkeverék'],
        'taco fűszerkeverék'      => ['tacofűszer', 'taco-fűszerkeverék', 'evőkanál taco-fűszerkeverék'],
        'olasz fűszerkeverék'     => ['olaszos fűszerkeverék', 'toscana/olasz fűszerkeverék'],
        'provence-i fűszerkeverék' => ['provance-i fűszerkeverék', 'provence fűszerkeverék', 'provence-i', 'provence-i zöldfűszerkeverék'],

        // Cereáliák
        'zabpehely'               => ['apró szemű zabpehely', 'apróbb szemű zabpehely', 'finomszemű zabpehely', 'finom szemű zabpehely', 'nagy szemű zabpehely', 'gluténmentes zabpehely', 'gluténmentes, apró szemű zabpehely', 'gluténmentes apró szemű zabpehely', 'nagyon apró szemű zabpehely', 'egész zabpehely', 'olvadós babazabpehely', 'hántolt zab', 'zab'],
        'zabliszt'                => ['darált zabpehely', 'gluténmentes zabliszt', 'gluténmentes zabpehelyliszt', 'teljes kiőrlésű zabpehelyliszt'],

        // Rizs
        'jázminrizs'              => ['jázmin rizs', 'főtt jázminrizs', 'párolt jázminrizs', 'főtt jázmin rizs', 'adag főtt jázminrizs'],
        'basmati rizs'            => ['tasakos basmati rizs'],
        'barna rizs'              => ['főtt barna rizs', 'előfőzött barna rizs', 'előgőzölt barna rizs'],
        'rizottórizs'             => ['arborio rizs', 'arborio rizottórizs', 'rizottó rizs'],
        'sushirizs'               => ['sushi rizs', 'főtt sushirizs'],
        'rizs'                    => ['hosszú szemű rizs', 'kerekszemű rizs', 'apró szemű rizs', 'tasak előfőzött zacskós rizs', 'tasak instant rizs', 'előfőzött rizs', 'b minőségű rizs', 'b típusú rizs', 'maradék főtt rizs', 'főtt rizs', 'sótlan főtt rizs', 'főtt fehér rizs', 'pirított hagymás rizs', 'maradék zöldséges rizs', 'egy nagy adag főtt rizs', 'kukoricás rizs', 'előfőzött mexikói ízesítésű rizs', 'paradicsomos rizottó', 'ragacsos rizs', 'indián rizs', 'rizibizi', 'petrezselymes párolt rizs', 'rizskása', 'bulgur rizibizi'],

        // Tészta
        'lasagne'                 => ['lasagne tészta', 'lasagnelap', 'lasagnetésztalap', 'lasagne tésztalap', 'száraz lasagnelap', 'lasagne durum száraztészta', 'friss lasagne tészta', 'előfőzés nélkül készíthető lasagnetészta'],
        'spagetti'                => ['spaghetti', 'spagetti tészta', 'spagettitészta', 'teljes kiőrlésű spagetti', 'durum spagetti', 'durumspagetti'],
        'penne'                   => ['penne tészta', 'mini penne', 'durum penne', 'durumpenne', 'háromszínű penne', 'gyermelyi mini penne', 'lencsepenne', 'vöröslencse-penne', 'zöldségpenne', 'durum orsótészta'],
        'fusilli'                 => ['fusilli tészta', 'mini fusilli', 'hosszú fusilli', 'expressz fusilli', 'csicseriborsó-fusilli', 'főtt fusilli tészta', 'teljes kiőrlésű fusilli', 'gemelli tészta'],
        'tagliatelle'             => ['friss tagliatelle', 'tojásmentes tagliatelle', 'durum tagliatelle', 'gyermelyi tagliatelle'],
        'pappardelle'             => ['pappardelle tészta', 'száraz papardelle tészta'],
        'linguine'                => ['linguini', 'linguini tészta', 'linguine tészta', 'linguine száraztészta'],
        'makaróni'                => ['makaróni tészta', 'makaróni durum tészta', 'maccheroni tészta', 'maccheroni'],
        'rizstészta'              => ['thai rizstészta', 'pad thai rizstészta', 'vermicelli rizstészta', 'széles metélt rizstészta'],
        'üvegtészta'              => ['üvegtészta cérnametélt', 'vermicelli üvegtészta'],
        'farfalle'                => ['farfalle tészta', 'masni tészta', 'masnitészta'],
        'csőtészta'               => ['rövid csőtészta'],
        'szarvacska tészta'       => ['szarvacska', 'kisméretű szarvacska tészta', 'apró szemű szarvacska', 'főtt szarvacskatészta'],
        'tarhonya'                => ['száraz tarhonya', 'gépi tarhonya', 'dörzstarhonya', 'rusztikus reszelt tarhonya', 'maradék főtt tarhonya'],
        'udon tészta'             => ['friss udon tészta', 'előfőzött udon tészta'],
        'ramen tészta'            => ['ramentészta', 'ramen leves alap', 'friss ramentészta', 'instant tészta', 'instant tésztaleves', 'instant tésztás leves'],
        'réteslap'                => ['rétestészta', 'darab réteslap', 'réteg réteslap'],
        'tortillalap'             => ['tortilla lap', 'tortillalapok', 'méretű tortillalap', 'átmérőjű tortillalap', 'darab tortillalap', 'búza tortillalap', 'kukoricás tortillalap', 'búzatortillalap', 'teljes kiőrlésű tortilla', 'teljes kiőrlésű tortillalap', 'nagyméretű tortillalap', 'tortilla'],
        'tortillachips'           => ['tortilla chips', 'sós tortillachips', 'egyenes tortillachips', 'sajtos tortillachips', 'tortillachips megtörve', 'csomag tortillachips'],

        // Kenyerek
        'kenyér'                  => ['szikkadt kenyér', 'enyhén szikkadt kenyér', 'friss kenyér', 'fehér kenyér', 'friss fehér kenyér', 'szelet kenyér', 'szeletelt kenyér', 'pár szelet fehér kenyér', 'szénhidrátcsökkentett kenyér', 'szénhidrátcsökkentett fitt kenyér', 'szelet szénhidrátcsökkentett kenyér', 'magos kenyér', 'barna toastkenyér'],
        'kovászos kenyér'         => ['friss kovászos kenyér', 'rusztikus kovászos kenyér', 'rusztikus barna kovászos kenyér', 'kovászos cipó', 'kovászos vekni', 'rusztikus, kovászos kenyér'],
        'rozskenyér'              => ['maradék rozskenyér', 'rozsos kenyér'],
        'toast kenyér'            => ['toastkenyér', 'amerikai toast kenyér', 'amerikai toastkenyér', 'fehér toastkenyér'],
        'zsemlemorzsa'            => ['zsemlemorzsa a tetejére', 'zsemlemorzsa a panírozáshoz', 'zsemlemorzsa kb', 'háztartási kekszmorzsa', 'kalácsmorzsa', 'kenyérmorzsa', 'gluténmentes zsemlemorzsa', 'gluténmentes kenyérmorzsa', 'teljes kiőrlésű zsemlemorzsa', 'rusztikus zsemlemorzsa', 'panírmorzsa', 'panko morzsa'],

        // Mogyoró/dió
        'földimogyoró'            => ['sós földimogyoró', 'sótlan földimogyoró', 'pirított földimogyoró', 'sós pirított földimogyoró', 'sós, pörkölt földimogyoró', 'pirított sós földimogyoró', 'pirított, sós földimogyoró', 'pirított, sótlan földimogyoró', 'pirított sótlan földimogyoró', 'sótlan pirított földimogyoró', 'sótlan, pirított földimogyoró', 'pörkölt földimogyoró', 'pörkölt, sótlan földimogyoró', 'pörkölt, natúr földimogyoró', 'sótlan, pörkölt mogyoró', 'pörkölt sótlan mogyoró', 'sótlan pörkölt mogyoró', 'sótlan mogyoró', 'sós mogyoró', 'pörkölt sós mogyoró', 'pörkölt mogyoró', 'pörkölt földimogyoró', 'pörkölt sótlan földimogyoró', 'natúr földimogyoró', 'aprított földimogyoró', 'aprított sós földimogyoró', 'aprított sótlan földimogyoró', 'pirított mogyoró', 'pirított, sós mogyoró', 'sótlan pirított mogyoró', 'egy marék sótlan földimogyoró', 'mogyoró'],
        'törökmogyoró'            => ['tört törökmogyoró', 'pirított törökmogyoró', 'aprított törökmogyoró', 'aprított török mogyoró', 'apróra vágott törökmogyoró', 'apróra vágott pirított törökmogyoró', 'pirított török mogyoró', 'egész törökmogyoró', 'darált törökmogyoró', 'darált török mogyoró', 'tört, pirított mogyoró', 'tört mogyoró', 'tört török mogyoró', 'törökmogyoró-krém'],
        'mandula'                 => ['hámozott mandula', 'héjas mandula', 'egész mandula', 'nyers, szeletelt mandula', 'darált mandula', 'szeletelt mandula', 'mandulaforgács', 'mandulalapocka', 'szeletelt mandulalapocka', 'mandulaszirom', 'mandulapehely', 'mandulahasáb', 'mandulatöret', 'mandulachips', 'pirított mandulaforgács', 'pirított szeletelt mandula', 'pirított egész mandula', 'pirított mandulaszirom', 'pirított mandula', 'pirított, sós mandula', 'sótlan pirított mandula', 'pirított, sótlan mandula', 'csíkozott mandula', 'durvára vágott mandula', 'vágott/szeletelt mandula', 'blansírozott mandula', 'blansírozott, darált mandula', 'blansírozott, pirított mandula', 'szeletelt mandula a szóráshoz', 'szeletelt mandula pirítva', 'pirított gyalult mandula', 'gyalult mandula', 'pár szem mandula'],
        'mandulaliszt'            => ['mandulaliszt / darált mandula'],
        'pisztácia'               => ['natúr pisztácia', 'sós pisztácia', 'sótlan pisztácia', 'hámozott pisztácia', 'vágott, natúr pisztácia', 'pirítatlan pisztácia', 'durvára vágott, natúr pisztácia', 'tisztított pisztácia', 'pirított pisztácia', 'hántolt, pirított pisztácia', 'tört pisztácia', 'darált pisztácia', 'apróra tört, pirített pisztácia', 'apróra tört pirított pisztácia', 'pár szem pisztácia'],
        'dió'                     => ['dióbél', 'egész dióbél', 'darált dió', 'pirított dió', 'diómorzsa'],
        'mák'                     => ['darált mák', 'szemes mák', 'mákszem', 'egész mákszem', 'cukrozatlan darált mák'],
        'szezámmag'               => ['fehér szezámmag', 'fekete szezámmag', 'natúr szezámmag', 'pirítatlan szezámmag', 'pirított szezámmag', 'pirított fehér szezámmag', 'pirított fekete szezámmag', 'pirított fehér és fekete szezámmag', 'szezámmag a tetejére', 'szezámmag a szóráshoz', 'vegyes szezámmag', 'ez szezámmag'],

        // Gyümölcsök
        'alma'                    => ['reszelt alma', 'zöld alma', 'érett alma'],
        'banán'                   => ['érett banán', 'fagyasztott banán', 'főzőbanán'],
        'eper'                    => ['fagyasztott eper', 'eperpüré', 'liofilizált eperpor'],
        'málna'                   => ['fagyasztott málna', 'liofilizált málna'],
        'meggy'                   => ['fagyasztott meggy', 'amaréna meggy', 'aszalt meggy'],
        'áfonya'                  => ['fagyasztott áfonya', 'fagyasztott tőzegáfonya', 'aszalt vörös áfonya', 'vörös áfonya'],
        'körte'                   => ['körtelé'],
        'szilva'                  => ['fagyasztott szilva', 'ringlószilva'],
        'barack'                  => ['sárgabarack', 'őszibarack', 'őszibarackbefőtt', 'őszibaracklé', 'fagyasztott sárgabarack', 'nektarin'],
        'narancs'                 => ['bionarancs', 'biocitrom', 'lédús narancs', 'kezeletlen héjú narancs', 'narancs filézett belseje', 'mandarin', 'tisztított narancs'],
        'lime'                    => ['bio lime', 'szép zöld lime', 'lime szeletelve'],
        'gránátalma'              => ['gránátalmamag', 'gránátalmalé', 'gránátalmaszörp', 'gránátalmaszósz'],
        'aszalt szilva'           => [],
        'aszalt sárgabarack'      => [],
        'aszalt gyümölcs'         => ['vegyes aszalt gyümölcs', 'aszaltgyümölcs-keverék', 'aszalt gyümölcs vegyesen', 'diákcsemege'],
        'mazsola'                 => ['arany mazsola', 'aranymazsola'],
        'datolya'                 => ['aszalt datolya', 'magozott, aszalt datolya', 'magozott aszalt datolya', 'puha datolya'],

        // Vegyes
        'olívabogyó'              => ['fekete olívabogyó', 'magozott olívabogyó', 'zöld olívabogyó', 'magozott zöld olívabogyó', 'magozott zöld olajbogyó', 'kalamata olívabogyó', 'szeletelt fekete olivabogyó', 'pár szem fekete és zöld olajbogyó', 'fekete olajbogyó felszeletelve', 'fekete, magozott olívabogyó', 'fekete, magozott, szeletelt olívabogyó'],
        'szójaszósz'              => ['sötét szójaszósz', 'világos szójaszósz', 'alacsony sótartalmú szójaszósz', 'csökkentett sótartalmú szójaszósz', 'gluténmentes szójaszósz', 'tamari szójaszósz', 'ponzu', 'ponzu citrusos szójaszósz'],
        'mustár'                  => ['dijoni mustár', 'magos mustár', 'magos dijoni mustár', 'mézes dijoni mustár', 'mézes mustár', 'édes mustár', 'édes magos mustár', 'tk. dijoni mustár', 'csípős mustár', 'sima mustár', 'szemes mustár', 'durva szemes mustár', 'sárga mustár', 'angol mustár', 'mustárpor', 'mustármagpor'],
        'mustármag'               => ['őrölt, sárga mustármag', 'őrölt fehér mustármag', 'szemes mustár', 'fekete mustármag'],
        'majonéz'                 => ['light majonéz', 'japán majonéz', 'házi majonéz', 'házi vegán majonéz', 'majonézes kukoricasaláta', 'majonézes padlizsánsaláta', 'csípős majonéz', 'csípős majonézes torma', 'majonézes torma', 'csípős daráltpaprika-krémes majonéz', 'fekete fokhagymás majonéz'],
        'ketchup'                 => ['cukormentes ketchup', 'extra csípős ketchup', 'csípős ketchup', 'light ketchup'],
        'mogyoróvaj'              => ['cukrozatlan mogyoróvaj', 'natúr mogyoróvaj', 'natúr mogyoróvaj *', 'natúr, krémes mogyoróvaj', 'krémes mogyoróvaj', 'mogyoróvajkrém'],

        // Likőrök / alkohol
        'rum'                     => ['barna rum', 'fehér rum', 'sötét rum', 'fűszeres barna rum', 'sütőrum', '80%-os rum', 'rumos dió ízű jegeskávé', 'rumaroma', 'kupak rumaroma', 'pár csepp rumaroma'],
        'whisky'                  => ['whiskey', 'bourbon whisky', 'bourbon whiskey', 'barackos whiskey', 'monkey shoulder whisky', 'kentucky bourbon whisky'],

        // Kávé
        'eszpresszó'              => ['espresso', 'espresso kávé', 'eszpresszó kávé', 'presszó kávé', 'csésze eszpresszó', 'frissen elkészített eszpresszó', 'friss eszpresszó', 'lefőzött, kihűtött presszó kávé', 'presszókávé'],
        'instant kávé'            => ['instant kávépor'],
        'kávé'                    => ['erős kávé', 'hosszú kávé', 'koffeinmentes kávé', 'arabica kávé', 'frissen őrölt kávé', 'őrölt kávé', 'kávészemek', 'néhány kávészem', 'csokis kávészemek', 'cikóriakávé', 'kávézacc'],
        'kakaópor'                => ['cukrozatlan kakaópor', 'cukrozott kakaópor', 'zsírszegény kakaópor', 'holland kakaópor', 'cukrozatlan 20%-os kakaópor', 'kakaópor a külsejére', 'kakaópor a tetejére', 'kakaópor ízlés szerint a tetejére', 'holland kakaópor a szóráshoz', 'holland kakaópor a tetejére', 'cukrozatlan zsírszegény kakaópor', 'evőkanál kakaópor', 'holland kakaó', 'kakaó', 'kakópor'],

        // Citromfélék (bővítve)
        'citromlé'                => ['citrom leve', 'friss citromlé', 'frissen facsart citromlé', 'pár csepp citromlé'],
        'citromhéj'               => ['citrom reszelt héja', 'citrom héja', 'reszelt citromhéj', 'biocitrom reszelt héja'],
        'lime leve'               => ['lime lé', 'limelé', 'lime kifacsart leve', 'lime facsart leve', 'lime héja és leve', 'lime leve és reszelt héja', 'lime reszelt héja, a felének a leve', 'friss limelé', 'lime-lé', 'pár csepp lime-lé'],
        'limehéj'                 => ['lime reszelt héja', 'lime héja', 'limekarika'],
        'narancs leve'            => ['narancslé', '100%-os narancslé', '100%-os, szűrt narancslé', 'narancs kifacsart leve', 'frissen facsart narancslé', 'bio narancs leve', 'bionarancslé', 'narancs leve és héja', 'narancs reszelt héja és frissen facsart leve', 'narancs reszelt héja és facsart leve', 'narancs reszelt héja és kifacsart leve', 'narancs leve és reszelt héja', 'narancs héja és leve', 'narancs leve**'],
        'narancshéj'              => ['narancs héja', 'narancs reszelt héja', 'bio narancs reszelt héja', 'bionarancs héja', 'reszelt narancshéj', 'narancs héja nagyobb darabokban', 'kezeletlen héjú narancs héja'],

        // Élesztő
        'élesztő'                 => ['friss élesztő', 'élesztő (friss)'],
        'szárított élesztő'       => ['instant élesztő', 'expressz élesztő'],

        // Elírások és szótöredékek, amik más csoporthoz nem tartoznak
        'xilit'                   => ['xillit'],
        'zabpehelyliszt'          => ['zabphelyliszt'],
        'worcestershire szósz'    => ['worchester-szósz', 'worchester szósz', 'worchestershire szósz', 'worchestershire-szósz', 'worcester szósz', 'worcester szósz'],
        'grahamliszt'             => ['graham liszt', 'graham-liszt'],
    ];

    // ── Stats counters ────────────────────────────────────────────────────────
    private array $stats = [
        'recipes'            => 0,
        'categories_in'      => 0,
        'categories_out'     => 0,
        'categories_remapped'=> 0,
        'categories_dropped' => 0,
        'categories_deduped' => 0,
        'units_remapped'     => 0,
        'ings_in'            => 0,
        'ings_split'         => 0,
        'ings_sanitized'     => 0,
        'ings_remapped'      => 0,
        'ings_dropped_empty' => 0,
        'ings_deduped'       => 0,
        'ings_out'           => 0,
    ];

    public function handle(): int
    {
        $disk  = Storage::disk('local');
        $input = $this->argument('input');

        if (!$disk->exists($input)) {
            $this->error("Input file not found under storage/app: {$input}");
            return self::FAILURE;
        }

        $this->info("Reading {$input}…");
        $recipes = json_decode($disk->get($input), true);

        if (!is_array($recipes)) {
            $this->error('Input is not a valid JSON array.');
            return self::FAILURE;
        }

        $categoryAlias = $this->buildAliasMap(self::CATEGORY_CANON);
        $ingredientAlias = $this->buildAliasMap(self::INGREDIENT_CANON);

        $bar = $this->output->createProgressBar(count($recipes));
        $bar->start();

        $cleaned = [];
        foreach ($recipes as $recipe) {
            $cleaned[] = $this->cleanRecipe($recipe, $categoryAlias, $ingredientAlias);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->printStats();

        if ($this->option('dry-run')) {
            $this->warn('Dry run — output not written.');
            return self::SUCCESS;
        }

        $output = $this->option('output') ?: $this->defaultOutputName($input);
        $disk->put($output, json_encode($cleaned, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->info("Wrote cleaned JSON to storage/app/{$output}");

        return self::SUCCESS;
    }

    /**
     * Flatten a CANON-shape array (canonical => [aliases]) into a flat
     * lowercase-alias => canonical lookup. Keys include both the aliases and
     * each canonical name itself (normalised) so that exact matches map to
     * themselves without triggering a rename.
     *
     * @param  array<string, array<int, string>> $canon
     * @return array<string, string>
     */
    private function buildAliasMap(array $canon): array
    {
        $map = [];
        foreach ($canon as $canonicalName => $aliases) {
            $map[$this->norm($canonicalName)] = $canonicalName;
            foreach ($aliases as $a) {
                $map[$this->norm($a)] = $canonicalName;
            }
        }
        return $map;
    }

    /**
     * @param array<string, mixed>     $recipe
     * @param array<string, string>    $categoryAlias
     * @param array<string, string>    $ingredientAlias
     * @return array<string, mixed>
     */
    private function cleanRecipe(array $recipe, array $categoryAlias, array $ingredientAlias): array
    {
        $this->stats['recipes']++;

        // ── Categories ────────────────────────────────────────────────────────
        $inCats  = $recipe['categories'] ?? [];
        $outCats = [];
        $seen    = [];
        foreach ($inCats as $raw) {
            $this->stats['categories_in']++;
            $normalized = $this->norm($raw);
            if (!isset($categoryAlias[$normalized])) {
                $this->stats['categories_dropped']++;
                continue;
            }
            $canon = $categoryAlias[$normalized];
            if (isset($seen[$canon])) {
                $this->stats['categories_deduped']++;
                continue;
            }
            if ($this->norm($raw) !== $this->norm($canon)) {
                $this->stats['categories_remapped']++;
            }
            $seen[$canon] = true;
            $outCats[] = $canon;
            $this->stats['categories_out']++;
        }
        $recipe['categories'] = $outCats;

        // ── Ingredients ──────────────────────────────────────────────────────
        $cleanGroups = [];
        foreach ($recipe['ingredients'] ?? [] as $group) {
            $groupName = $group['group'] ?? '';
            $cleanItems = [];
            $seenKeys = [];

            foreach ($group['items'] ?? [] as $item) {
                $this->stats['ings_in']++;
                $rawName = trim((string) ($item['name'] ?? ''));
                $name = $this->sanitizeIngredientName($rawName);
                if ($name !== $rawName) {
                    $this->stats['ings_sanitized']++;
                }
                if ($name === '') {
                    $this->stats['ings_dropped_empty']++;
                    continue;
                }

                $unit = $this->cleanUnit($item['unit'] ?? '');
                $quantity = $item['quantity'] ?? '';

                // Split "só, bors"-like combined names first, then alias each part.
                $splitInto = self::INGREDIENT_SPLIT[$this->norm($name)] ?? null;
                if ($splitInto !== null) {
                    foreach ($splitInto as $subName) {
                        $this->stats['ings_split']++;
                        $this->pushDedupedIngredient(
                            $cleanItems, $seenKeys,
                            $this->canonIngredient($subName, $ingredientAlias),
                            $quantity, $unit,
                        );
                    }
                    continue;
                }

                $this->pushDedupedIngredient(
                    $cleanItems, $seenKeys,
                    $this->canonIngredient($name, $ingredientAlias),
                    $quantity, $unit,
                );
            }

            if (!empty($cleanItems)) {
                $cleanGroups[] = ['group' => $groupName, 'items' => $cleanItems];
            }
        }
        $recipe['ingredients'] = $cleanGroups;

        return $recipe;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @param array<string, true>              $seenKeys
     */
    private function pushDedupedIngredient(
        array &$items,
        array &$seenKeys,
        string $name,
        mixed $quantity,
        string $unit,
    ): void {
        $key = $this->norm($name) . '|' . $unit;
        if (isset($seenKeys[$key])) {
            $this->stats['ings_deduped']++;
            return;
        }
        $seenKeys[$key] = true;
        $items[] = ['name' => $name, 'quantity' => (string) $quantity, 'unit' => $unit];
        $this->stats['ings_out']++;
    }

    /**
     * Strip scraper-noise from a raw ingredient name so that 1-2-recipe
     * long-tail variants collapse together. Handles:
     *   - parenthetical notes: "vaníliás cukor (12 g)" → "vaníliás cukor"
     *   - "+ ..." instructions: "porcukor + a főzővízbe" → "porcukor"
     *   - ", ha ..." / ", opcionális" conditionals
     *   - trailing "ízlés szerint"
     *   - "X vagy Y" alternatives → keep X
     *   - purpose clauses "víz a formázáshoz" → "víz"
     *   - leading "szobahőmérsékletű" state prefix
     *   - scraper garbage rows starting with "x 200 g …" / "y alakú …"
     * Returns '' for garbage rows that should be dropped.
     */
    private function sanitizeIngredientName(string $name): string
    {
        $name = trim($name);
        if ($name === '') return '';

        // 1. Strip leading bullet-like symbols, quotes, dashes so "- 1 ek" / "· X" / "„c" all lose their prefix.
        $name = preg_replace('/^[\-\*\·•–—"„"\'\'‘’\s]+/u', '', $name);
        $name = trim($name);
        if ($name === '') return '';

        $lower = mb_strtolower($name, 'UTF-8');

        // 2. Obvious scraper garbage: "x 200 g ...", "y alakú ..."
        if (preg_match('/^[xy]\s+\d/u', $lower)) return '';

        // 3. Recipe-internal references — "a dresszingből", "a fűszerkeverék ⅓-a",
        //    "a félretett X", "a borsó főzővizéből", "a csokis krémből".
        //    These aren't real ingredients; drop them entirely.
        if (preg_match('/^(a|az)\s+(félretett|maradék|elkészített|megmaradt|megmaradó|félretéve)/iu', $name)) return '';
        if (preg_match('/^(a|az)\s+.+(ből|ból|jéből|vizéből|levéből|alapjából)\s*$/iu', $name)) return '';
        if (preg_match('/^(a|az)\s+(dresszing|öntet|pác|fűszerkeverék|szósz|krém|marinád|alaplé|főzővíz|főzőlé|szirup|tészta|massza|tejföl)/iu', $name)) return '';
        if (preg_match('/^(a|az)\s+.+(\s+[⅓⅔¼½¾⅕⅖⅗⅘⅙⅚]-?a|\s+fele|\s+harmada|\s+negyede)\s*$/iu', $name)) return '';

        // 4. "-ban megvásárolható X" → "X"
        $name = preg_replace('/^[\-]?\w*ban\s+megvásárolható\s+/iu', '', $name);

        // 5. Parenthetical notes: "vaníliás cukor (12 g)" → "vaníliás cukor"
        $name = preg_replace('/\s*\([^)]*\)\s*/u', ' ', $name);

        // 6. Drop "+ ..." instruction tail.
        $name = preg_replace('/\s*\+\s*.+$/u', '', $name);

        // 7. ", ha ..." / ", opcionális" conditionals.
        $name = preg_replace('/,\s*(ha|amennyiben|opcionális)\b.*$/iu', '', $name);

        // 8. Trailing "ízlés szerint".
        $name = preg_replace('/\s+ízlés\s+szerint\s*$/iu', '', $name);

        // 9. "X vagy Y" alternatives → keep X.
        $name = preg_replace('/\s+vagy\s+.+$/iu', '', $name);

        // 10. Purpose clauses: "víz a formázáshoz" → "víz"
        $name = preg_replace(
            '/\s+a\s+(tepsi\w*|form\w+|nyújt\w+|tál\w+|ken\w+|főző\w+|süt\w+|habar\w+|díszít\w+|megken\w+|töltelékhez|bevonáshoz|kivajazáshoz|lisztezéshez|pácoláshoz|fűszerezéshez)\b.*$/iu',
            '', $name,
        );

        // 11. Leading "szobahőmérsékletű".
        $name = preg_replace('/^\s*szoba[\s\-]?hőmérsékletű\s+/iu', '', $name);

        // 12. Strip quantity+unit prefix: "1 ek holland kakaópor" / "½ bögre étolaj" / "2-3 csipet só".
        $qty  = '(?:\d+(?:[,.]\d+)?|[½⅓¼¾⅔⅕⅖⅗⅘⅙⅚⅛⅜⅝⅞]|\d+\s*\/\s*\d+)';
        $unit = '(?:ek|tk|mk|kk|g|kg|mg|ml|dl|cl|l|db|csipet|csokor|fej|gerezd|szelet|rúd|bögre|csomag|szem|lap|ág|marék|kocka|szál|konzerv|cikk|fürt|gombóc|pohár|pár|üveg|zacskó|doboz|karika|kis\s+csokor|nagy\s+csokor|kis\s+marék|nagy\s+marék|nagy\s+csipet|púpozott\s+(?:ek|tk|mk)|csapott\s+(?:ek|tk|mk))';
        $name = preg_replace("/^\s*{$qty}(?:\s*[\-–]\s*{$qty})?\s+{$unit}\s+(?:őrölt\s+)?/iu", '', $name);

        // 13. Percentage prefix: "20%-os ecet" / "1,5%-os tej" / "60-70%-os étcsokoládé".
        $name = preg_replace('/^\s*\d+(?:[,.]\d+)?(?:\s*[\-–]\s*\d+)?\s*%[\s\-]*(?:os|ös)?\s+/iu', '', $name);

        // 14. Size prefix: "100 g-os karaj" / "24 cm-es tortillalap" / "150 g-os filé".
        $name = preg_replace('/^\s*\d+(?:[,.]\d+)?(?:\s*[\-–]\s*\d+)?\s*(?:g|kg|ml|dl|l|cm|mm)[\s\-]*(?:[eé]s|os|ös)?\s+/iu', '', $name);

        // 15. Leftover lone numeric prefix ("3 hal filézett húsa" → "hal filézett húsa").
        $name = preg_replace("/^\s*{$qty}\s+/u", '', $name);

        // 16. State-prefix that only describes how the cook should prep the
        //     ingredient, not the ingredient itself ("apróra vágott petrezselyem"
        //     → "petrezselyem"). Applied after quantity-stripping so inputs like
        //     "2 ek aprított zsálya" collapse cleanly to "zsálya".
        $statePrefix = '(?:apróra\s+vágott|apróra\s+vágva|aprított|aprítva|felaprítva|felkockázott|kockázott|kockára\s+vágott|kockára\s+vágva|felvert|felverve|felszeletelve|szeletelve|morzsolt|morzsolva|felolvasztott|felolvasztva|megolvasztva|olvasztott|olvadt|lereszelve|reszelve|pucolt|pucolva|beáztatott|lecsepegtetett|lecsepegtetve|hámozott|hántolt|durvára\s+vágott|finomra\s+vágott|felszeletelt|pirítatlan)';
        $name = preg_replace("/^{$statePrefix}\s+/iu", '', $name);

        // 17. Same thing as a trailing participle — "lime kifacsart leve" kept in
        //     canon; these are the "bazsalikomlevél aprítva" / "tojás felverve" style.
        $stateSuffix = '(?:aprítva|felaprítva|kockázva|kockára\s+vágva|reszelve|lereszelve|szeletelve|felverve|megolvasztva|darabolva|szétválasztva|pirítva)';
        $name = preg_replace("/\s+{$stateSuffix}\s*$/iu", '', $name);

        // 18. Size / granularity prefix: "kis csokor koriander" → "csokor koriander",
        //     "apró szemű zabpehely" → "zabpehely", "nagyobb bagett" → "bagett".
        //     Skipped for a few specific phrases where the prefix is part of the
        //     canonical name (handled by INGREDIENT_CANON separately).
        $sizePrefix = '(?:kis(?:ebb)?|nagy(?:obb)?|közepes|mini|apró(?:\s+szemű)?|nagy\s+szemű|óriás|finom(?:ra|\s+szemű)?|durva(?:\s+szemű)?|durvára)';
        $name = preg_replace("/^{$sizePrefix}\s+/iu", '', $name);

        // 19. Store-type qualifier: "bolti pesztó" → "pesztó".
        $name = preg_replace('/^bolti\s+/iu', '', $name);

        // 20. "egész X" where whole-form isn't species-level different.
        $name = preg_replace('/^egész\s+/iu', '', $name);

        // 21. Collapse whitespace + trim punctuation.
        $name = trim(preg_replace('/\s+/u', ' ', $name), " \t\n\r\0\x0B,-.");

        // 22. Sanity: too short / numeric-only / a bare article is garbage.
        if (mb_strlen($name) < 2) return '';
        if (preg_match('/^\d+$/u', $name)) return '';
        if (preg_match('/^(a|az)$/iu', $name)) return '';

        return $name;
    }

    /**
     * Map an ingredient name onto its canonical spelling if an alias exists,
     * otherwise pass through. Increments the remap counter when it applies.
     *
     * @param array<string, string> $alias
     */
    private function canonIngredient(string $name, array $alias): string
    {
        $norm = $this->norm($name);
        if (!isset($alias[$norm])) return $name;
        $canon = $alias[$norm];
        if ($this->norm($canon) !== $norm) {
            $this->stats['ings_remapped']++;
        }
        return $canon;
    }

    private function cleanUnit(mixed $raw): string
    {
        $norm = $this->norm((string) $raw);
        if ($norm === '') return '';
        $canon = self::UNIT_ALIASES[$norm] ?? $norm;
        if ($canon !== $norm) {
            $this->stats['units_remapped']++;
        }
        return $canon;
    }

    private function norm(string $s): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)), 'UTF-8');
    }

    private function defaultOutputName(string $input): string
    {
        $dot = strrpos($input, '.');
        return $dot === false
            ? $input . '_clean'
            : substr($input, 0, $dot) . '_clean' . substr($input, $dot);
    }

    private function printStats(): void
    {
        $s = $this->stats;
        $this->table(['Metric', 'Count'], [
            ['Recipes processed',       $s['recipes']],
            ['Categories in',           $s['categories_in']],
            ['Categories out',          $s['categories_out']],
            ['Categories remapped',     $s['categories_remapped']],
            ['Categories dropped',      $s['categories_dropped']],
            ['Categories deduped',      $s['categories_deduped']],
            ['Units remapped',          $s['units_remapped']],
            ['Ingredients in',          $s['ings_in']],
            ['Ingredients out',         $s['ings_out']],
            ['Ingredients split',       $s['ings_split']],
            ['Ingredients sanitized',   $s['ings_sanitized']],
            ['Ingredients remapped (alias)', $s['ings_remapped']],
            ['Ingredients dropped (empty name)', $s['ings_dropped_empty']],
            ['Ingredients deduped',     $s['ings_deduped']],
        ]);
    }
}
