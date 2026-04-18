<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ScrapeStreetKitchen extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:sk {url} {--force}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrapes a recipe from Street Kitchen and saves it to a JSON file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $url = $this->argument('url');
        $this->info("Scraping: {$url}");

        $filePath = 'scraped_recipes.json';
        $existingData = [];

        if (Storage::disk('local')->exists($filePath)) {
            $existingData = json_decode(Storage::disk('local')->get($filePath), true) ?? [];
        }

        // Check if URL already exists
        if (!$this->option('force')) {
            foreach ($existingData as $index => $recipe) {
                if (isset($recipe['source_url']) && $recipe['source_url'] === $url) {
                    $rowNumber = $index + 1;
                    $this->warn("Ez a recept már szerepel a JSON fájlban a(z) {$rowNumber}. elemként.");
                    $this->info("Használd a --force kapcsolót, ha mégis le akarod menteni.");
                    return;
                }
            }
        }

        $response = Http::get($url);

        if (!$response->successful()) {
            $this->error("Failed to fetch the URL.");
            return;
        }

        $html = $response->body();

        $dom = new \DOMDocument();
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        $xpath = new \DOMXPath($dom);

        // 1. Extract JSON-LD
        $jsonLdData = $this->extractJsonLd($xpath);

        // 2. Extract Data
        $recipeData = [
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

        // Cleanup title
        $recipeData['title'] = preg_replace('/\s*\|\s*Street Kitchen\s*$/i', '', $recipeData['title']);

        if (empty($recipeData['title'])) {
            $this->error("Could not extract recipe title.");
            return;
        }

        $existingData[] = $recipeData;
        Storage::disk('local')->put($filePath, json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Successfully scraped and saved: {$recipeData['title']}");
    }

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
        return [];
    }

    private function cleanText($text)
    {
        return trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function getNodeText(\DOMNodeList $nodeList, $default = '')
    {
        return ($nodeList->length > 0) ? trim($nodeList->item(0)->nodeValue) : $default;
    }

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

    private function extractImage($jsonLd, \DOMXPath $xpath, $rawHtml)
    {
        // 1. Regex fallback on raw HTML - MOST RELIABLE for SK's background-image
        if (preg_match('/background:\s*url\((.*?)\)/i', $rawHtml, $matches)) {
            $url = html_entity_decode($matches[1]);
            $url = str_replace(['&quot;', '"', "'"], '', $url);
            $url = trim($url);
            if (!empty($url)) {
                if (str_starts_with($url, '//')) $url = "https:" . $url;
                return $url;
            }
        }

        // 2. Meta Tags (Og:image)
        $metaImage = $xpath->query('//meta[contains(@property, "og:image")]/@content | //meta[contains(@name, "twitter:image")]/@content');
        if ($metaImage->length > 0) {
            $url = $metaImage->item(0)->nodeValue;
            if (!empty($url)) return $url;
        }

        // 3. Custom SK Style Attribute extraction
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

    private function extractIngredients(\DOMXPath $xpath)
    {
        $ingredients = [];
        // Only target rows that have an actual checkbox
        $checkboxes = $xpath->query('//input[@type="checkbox"]');

        foreach ($checkboxes as $checkbox) {
            // Find the closest ancestor div that contains both qty and name
            // Looking at the structure: div (outer) -> input + div (inner with qty and name)
            $innerContainer = $xpath->query('..//div[contains(@class, "flex") or contains(@class, "gap-2")]', $checkbox);

            if ($innerContainer->length > 0) {
                $container = $innerContainer->item(0);

                $nameNode = $xpath->query('.//div[contains(@class, "font-bold")]', $container);
                $qtyUnitDiv = $xpath->query('./div[1]', $container);

                if ($nameNode->length > 0) {
                    $rawName = $this->cleanText($nameNode->item(0)->nodeValue);
                    if (empty($rawName) || strlen($rawName) > 60) continue;

                    $rawQtyUnit = '';
                    if ($qtyUnitDiv->length > 0 && $qtyUnitDiv->item(0) !== $nameNode->item(0)) {
                        $rawQtyUnit = $qtyUnitDiv->item(0)->nodeValue;
                        $rawQtyUnit = preg_replace('/<!--.*?-->/', ' ', $rawQtyUnit);
                        $rawQtyUnit = trim(preg_replace('/\s+/', ' ', $rawQtyUnit));
                    }

                    $qty = '';
                    $unit = '';

                    if (empty($rawQtyUnit)) {
                        if (preg_match('/só|bors/ui', $rawName)) {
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
                        $ingredients[$key] = [
                            'name'     => $rawName,
                            'quantity' => $qty,
                            'unit'     => $unit,
                        ];
                    }
                }
            }
        }

        return array_values($ingredients);
    }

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

    private function extractCategories(\DOMXPath $xpath)
    {
        $categories = [];
        $nodes = $xpath->query('//div[contains(@class, "article-tags")]//a | //div[contains(@class, "swiper-slide")]//a');
        foreach ($nodes as $node) {
            $text = $this->cleanText($node->nodeValue);
            if (!empty($text)) {
                // Csak az első betűt nagyítsuk, a többit ne bántsuk
                $text = mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
                $categories[] = $text;
            }
        }
        return array_values(array_unique($categories));
    }
}
