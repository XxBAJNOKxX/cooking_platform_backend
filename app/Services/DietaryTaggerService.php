<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\Category;

class DietaryTaggerService
{
    protected array $blacklists = [
        'Vegetáriánus' => ['hús', 'csirke', 'marha', 'sertés', 'hal', 'szalonna', 'sonka', 'kolbász'],
        'Vegán' => ['hús', 'csirke', 'marha', 'sertés', 'hal', 'szalonna', 'sonka', 'kolbász', 'tej', 'sajt', 'tojás', 'vaj', 'tejszín', 'méz'],
        'Gluténmentes' => ['búza', 'liszt', 'árpa', 'rozs', 'zsemlemorzsa', 'tészta'],
        'Laktózmentes' => ['tej', 'sajt', 'vaj', 'tejszín', 'túró', 'tejföl'],
        'Cukormentes' => ['cukor', 'méz', 'szirup', 'kristálycukor'],
    ];

    public function getManagedCategoryNames(): array
    {
        return array_keys($this->blacklists);
    }

    public function analyzeAndTag(Recipe $recipe): array
    {
        $eligibleCategoryNames = [];

        $ingredientNames = $recipe->ingredients->pluck('name')->map(function ($name) {
            return mb_strtolower($name, 'UTF-8');
        })->toArray();

        foreach ($this->blacklists as $categoryName => $blacklistWords) {
            $isEligible = true;

            foreach ($ingredientNames as $ingredientName) {
                foreach ($blacklistWords as $blacklistedWord) {
                    if (str_contains($ingredientName, mb_strtolower($blacklistedWord, 'UTF-8'))) {
                        $isEligible = false;
                        break 2;
                    }
                }
            }

            if ($isEligible) {
                $eligibleCategoryNames[] = $categoryName;
            }
        }

        $categoryIds = [];
        foreach ($eligibleCategoryNames as $name) {
            $category = Category::firstOrCreate(['name' => $name]);
            $categoryIds[] = $category->id;
        }

        return $categoryIds;
    }
}
