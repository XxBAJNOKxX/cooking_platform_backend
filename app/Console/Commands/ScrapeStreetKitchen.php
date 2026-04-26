<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Street Kitchen receptek scrape-elése és JSON-be mentése (dev seed forrás).
 */
class ScrapeStreetKitchen extends Command
{
    // 'input' lehet egy URL vagy egy txt fájl elérési útja
    protected $signature = 'scrape:sk {input} {--force}';

    protected $description = 'Scrapes recipe(s) from Street Kitchen (URL or TXT file) and saves to a JSON file';

    // Scrape-ből kihagyott (nem valós) kategóriák
    private const CATEGORY_BLACKLIST =[
        'friss',
        'kids',
        'videó',
        'videók',
        'video',
    ];

    // A parancs futtatása: input feloldása URL listára, majd egyenkénti feldolgozás
    public function handle()
    {
        $input = $this->argument('input');
        $force = $this->option('force');
        $filePath = 'scraped_recipes.json';

        $urls = $this->resolveUrls($input);

        if (empty($urls)) {
            $this->error("Nem található érvényes URL a bemenetben, vagy a fájl nem létezik.");
            return;
        }

        $existingData =[];
        if (Storage::disk('local')->exists($filePath)) {
            $existingData = json_decode(Storage::disk('local')->get($filePath), true) ??[];
        }

        $this->info(count($urls) . " URL feldolgozása indul...");

        foreach ($urls as $url) {
            $this->processUrl($url, $existingData, $filePath, $force);
        }

        $this->info("Minden feldolgozás befejeződött!");
    }

    // Bemenet feloldása URL listára (egyetlen URL vagy soronkénti URL-eket tartalmazó fájl)
    private function resolveUrls(string $input): array
    {
        $urls =[];

        if (is_file($input) && file_exists($input)) {
            $this->info("Fájl beolvasása: {$input}");
            $lines = file($input, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if (filter_var($line, FILTER_VALIDATE_URL)) {
                    $urls[] = $line;
                }
            }
        }
        // Ha a bemenet egy érvényes URL
        elseif (filter_var($input, FILTER_VALIDATE_URL)) {
            $urls[] = $input;
        }

        return array_values(array_unique($urls));
    }

    // Egyetlen URL letöltése, parsing-ja és JSON-be mentése
    private function processUrl(string $url, array &$existingData, string $filePath, bool $force)
    {
        $this->info("Scraping: {$url}");

        if (!$force) {
            foreach ($existingData as $index => $recipe) {
                if (isset($recipe['source_url']) && $recipe['source_url'] === $url) {
                    $rowNumber = $index + 1;
                    $this->warn("Ez a recept már szerepel a JSON fájlban a(z) {$rowNumber}. elemként (Skipping).");
                    return;
                }
            }
        }

        $response = Http::get($url);

        if (!$response->successful()) {
            $this->error("Failed to fetch the URL: {$url}");
            return;
        }

        $html = $response->body();

        $dom = new \DOMDocument();
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        $xpath = new \DOMXPath($dom);

        $jsonLdData = $this->extractJsonLd($xpath);

        $recipeData =[
            'source_url'  => $url,
            'title'       => $this->cleanText($jsonLdData['name'] ?? $this->getNodeText($xpath->query('//h1[contains(@class, "entry-title")]'))),
            'description' => $this->cleanText($jsonLdData['description'] ?? $this->getNodeText($xpath->query('//div[contains(@class, "entry-lead")]'))),
            'prep_time'   => $this->parseTime($jsonLdData['totalTime'] ?? $jsonLdData['cookTime'] ?? ''),
            'servings'    => $this->parseServings($jsonLdData['recipeYield'] ?? ''),
            'difficulty'  => $this->extractDifficulty($xpath),
            'image_url'   => $this->extractImage($jsonLdData, $xpath, $html),
            'ingredients' => $this->extractIngredients($xpath),
            'steps'       => $this->extractSteps($xpath),
            'categories'  => $this->extractCategories($xpath),
        ];

        // Cím tisztítása a "| Street Kitchen" suffixtől
        $recipeData['title'] = preg_replace('/\s*\|\s*Street Kitchen\s*$/i', '', $recipeData['title']);

        if (empty($recipeData['title'])) {
            $this->error("Could not extract recipe title. Skipping.");
            return;
        }

        $existingData[] = $recipeData;
        Storage::disk('local')->put($filePath, json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Successfully scraped and saved: {$recipeData['title']}");
    }

    // JSON-LD strukturált adatok kinyerése a HTML-ből
    private function extractJsonLd(\DOMXPath $xpath)
    {
        $scripts = $xpath->query('//script[@type="application/ld+json"]');
        foreach ($scripts as $script) {
            $data = json_decode($script->nodeValue, true);
            if (!$data) continue;
            if (isset($data['@type']) && $data['@type'] === 'Recipe') return $data;
            if (isset($data['@graph'])) {
                foreach ($data['@graph'] as $graphItem) {
                    if (isset($graphItem['@type']) && $graphItem['@type'] === 'Recipe') return $graphItem;
                }
            }
        }
        return[];
    }

    private function cleanText($text)
    {
        return trim(html_entity_decode((string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function getNodeText(\DOMNodeList $nodeList, $default = '')
    {
        return ($nodeList->length > 0) ? trim($nodeList->item(0)->nodeValue) : $default;
    }

    // ISO 8601 időtartam (pl. "PT45M") percekre alakítása
    private function parseTime($timeStr)
    {
        if (preg_match('/PT(\d+)M/', $timeStr, $matches)) return (int) $matches[1];
        if (preg_match('/PT(\d+)H(\d+)M/', $timeStr, $matches)) return ((int)$matches[1] * 60) + (int)$matches[2];
        if (preg_match('/(\d+)/', $timeStr, $matches)) return (int) $matches[1];
        return 0;
    }

    private function parseServings($yield)
    {
        if (is_array($yield)) $yield = implode(' ', $yield);
        if (preg_match('/(\d+)/', $yield, $matches)) return (int) $matches[1];
        return 1;
    }

    // Nehézség heurisztikus felismerése a tag-ekből (Könnyű/Közepes/Nehéz)
    private function extractDifficulty(\DOMXPath $xpath)
    {
        $tags = $xpath->query('//div[contains(@class, "article-tags")]//a | //div[contains(@class, "swiper-slide")]//a');
        foreach ($tags as $tag) {
            $text = mb_strtolower($tag->nodeValue);
            if (str_contains($text, 'megúszós') || str_contains($text, 'könnyű')) return 'Könnyű';
            if (str_contains($text, 'haladó')) return 'Nehéz';
        }
        return 'Közepes';
    }

    // Recept-kép URL kinyerése (CSS background, og:image meta, vagy inline style)
    private function extractImage($jsonLd, \DOMXPath $xpath, $rawHtml)
    {
        if (preg_match('/background:\s*url\((.*?)\)/i', $rawHtml, $matches)) {
            $url = html_entity_decode($matches[1]);
            $url = str_replace(['&quot;', '"', "'"], '', $url);
            $url = trim($url);
            if (!empty($url)) {
                if (str_starts_with($url, '//')) $url = "https:" . $url;
                return $url;
            }
        }

        $metaImage = $xpath->query('//meta[contains(@property, "og:image")]/@content | //meta[contains(@name, "twitter:image")]/@content');
        if ($metaImage->length > 0) {
            $url = $metaImage->item(0)->nodeValue;
            if (!empty($url)) return $url;
        }

        $divs = $xpath->query('//div[contains(@style, "background")]');
        foreach ($divs as $div) {
            $style = $div->getAttribute('style');
            if (preg_match('/url\((.*?)\)/i', $style, $matches)) {
                $url = str_replace(['&quot;', '"', "'"], '', $matches[1]);
                $url = trim($url);
                if (!empty($url)) {
                    if (str_starts_with($url, '//')) $url = "https:" . $url;
                    return $url;
                }
            }
        }

        return '';
    }

    // Hozzávalók kinyerése csoportosítva (h5 group + tételek)
    private function extractIngredients(\DOMXPath $xpath)
    {
        $groups = [];
        $grid = $xpath->query('//div[contains(@class, "grid grid-cols-1 gap-2 pb-5")]');
        if ($grid->length === 0) return[];

        $container = $grid->item(0);
        $h5s = $xpath->query('.//h5', $container);

        if ($h5s->length === 0) {
            $items = $this->extractIngredientsFromContainer($xpath, $container);
            if (!empty($items)) {
                $groups[] =['group' => null, 'items' => $items];
            }
        } else {
            foreach ($h5s as $h5) {
                $groupName = trim($h5->nodeValue);
                $groupDiv = $h5->parentNode;
                $items = $this->extractIngredientsFromContainer($xpath, $groupDiv);

                $groups[] =[
                    'group' => !empty($groupName) ? $groupName : null,
                    'items' => $items,
                ];
            }
        }

        return $groups;
    }

    // Egy hozzávaló-csoport feldolgozása: név, mennyiség, egység szétválasztása
    private function extractIngredientsFromContainer(\DOMXPath $xpath, \DOMNode $container)
    {
        $ingredients = [];
        $checkboxes = $xpath->query('.//input[@type="checkbox"]', $container);

        foreach ($checkboxes as $checkbox) {
            $row = $checkbox->parentNode;
            if (!$row) continue;

            $innerContainer = $xpath->query('.//div[contains(@class, "flex") and contains(@class, "gap")]', $row);
            if ($innerContainer->length === 0) {
                $innerContainer = $xpath->query('.//div[contains(@class, "items-center")]', $row);
            }

            $target = $innerContainer->length > 0 ? $innerContainer->item(0) : $row;

            $nameNode = $xpath->query('.//div[contains(@class, "font-bold")]', $target);
            if ($nameNode->length === 0) continue;

            $rawName = $this->cleanText($nameNode->item(0)->nodeValue);
            if (empty($rawName) || strlen($rawName) > 80) continue;

            $qtyUnitDiv = $xpath->query('./div[1]', $target);
            $rawQtyUnit = '';
            if ($qtyUnitDiv->length > 0 && $qtyUnitDiv->item(0) !== $nameNode->item(0)) {
                $rawQtyUnit = $qtyUnitDiv->item(0)->nodeValue;
                $rawQtyUnit = preg_replace('/<!--.*?-->/', ' ', $rawQtyUnit);
                $rawQtyUnit = trim(preg_replace('/\s+/', ' ', $rawQtyUnit));
            }

            $qty = '';
            $unit = '';

            if (empty($rawQtyUnit)) {
                if (preg_match('/\bsó\b|\bbors\b/ui', $rawName)) {
                    $unit = 'ízlés szerint';
                }
            } elseif (preg_match('/^([\d\.,\/]+)\s*(.*)$/u', $rawQtyUnit, $matches)) {
                $qty = $matches[1];
                $unit = trim($matches[2]);
            } else {
                $unit = $rawQtyUnit;
            }

            $key = strtolower($rawName);
            if (!isset($ingredients[$key])) {
                $ingredients[$key] =[
                    'name'     => $rawName,
                    'quantity' => $qty,
                    'unit'     => $unit,
                ];
            }
        }

        return array_values($ingredients);
    }

    // Elkészítési lépések kinyerése (lista elemek vagy bekezdések)
    private function extractSteps(\DOMXPath $xpath)
    {
        $steps = [];
        $nodes = $xpath->query('//ol//li[contains(@class, "pl-4")] | //ul[contains(@class, "recipe-steps")]/li');

        foreach ($nodes as $node) {
            $text = $this->cleanText($node->nodeValue);
            if (!empty($text) && strlen($text) > 5) $steps[] = $text;
        }

        if (empty($steps)) {
            $nodes = $xpath->query('//div[contains(@class, "article-content")]//p');
            foreach ($nodes as $node) {
                $text = $this->cleanText($node->nodeValue);
                if (!empty($text) && strlen($text) > 20) $steps[] = $text;
            }
        }

        return implode("\n\n", array_unique($steps));
    }

    // Kategória tag-ek kinyerése (blacklist szűréssel és kapitalizálással)
    private function extractCategories(\DOMXPath $xpath)
    {
        $categories = [];
        $nodes = $xpath->query('//div[contains(@class, "article-tags")]//a | //div[contains(@class, "swiper-slide")]//a');
        foreach ($nodes as $node) {
            $text = $this->cleanText($node->nodeValue);
            if (empty($text)) continue;

            if (in_array(mb_strtolower($text, 'UTF-8'), self::CATEGORY_BLACKLIST)) continue;

            $text = mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
                        $categories[] = $text;
        }
        return array_values(array_unique($categories));
    }
}
