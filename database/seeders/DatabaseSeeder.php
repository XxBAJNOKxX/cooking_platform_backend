<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\KitchenTool;
use App\Models\MealPlan;
use App\Models\Message;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use App\Models\Unit;
use Database\Factories\KitchenToolFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fő seeder — teszt-fiókok + random receptek/eszközök/üzenetek feltöltése egy tranzakcióban.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // 1. Tesztfelhasználó + admin
            $this->command->info("1. TesztElek, admin és felhasználók létrehozása...");
            $mainUser = User::factory()->create([
                'username' => 'TesztElek',
                'email' => 'test@test.com',
                'password' => bcrypt('password'),
                'bio' => 'Imádok főzni, gyere nézd meg a receptjeimet!',
                'is_admin' => false,
            ]);

            $adminUser = User::factory()->create([
                'username' => 'admin',
                'email' => 'admin@test.com',
                'password' => bcrypt('admin'),
                'bio' => 'Adminisztrátor.',
                'is_admin' => true,
            ]);

            // Név adatbázis
            $firstNamesM = ['Péter', 'Gábor', 'László', 'Zoltán', 'Tamás', 'Dávid', 'Máté', 'Bence', 'Balázs', 'Attila', 'Márton', 'Levente', 'Ádám', 'Milán', 'Dominik', 'Marcell', 'Bálint', 'Krisztián', 'András', 'Csaba', 'Norbert', 'Roland', 'István', 'Sándor', 'Gergő', 'Viktor'];
            $firstNamesF = ['Anna', 'Zsófia', 'Katalin', 'Eszter', 'Viktória', 'Réka', 'Dóra', 'Boglárka', 'Lilla', 'Nóra', 'Laura', 'Janka', 'Fanni', 'Vivien', 'Zita', 'Petra', 'Orsolya', 'Tímea', 'Anita', 'Andrea', 'Mária', 'Éva', 'Judit', 'Ildikó', 'Ágnes', 'Gabriella', 'Erika'];
            $lastNames = ['Kovács', 'Szabó', 'Tóth', 'Farkas', 'Nagy', 'Kiss', 'Molnár', 'Horváth', 'Varga', 'Balogh', 'Papp', 'Takács', 'Juhász', 'Mészáros', 'Németh', 'Simon', 'Rácz', 'Fekete', 'Szilágyi', 'Török', 'Fehér', 'Balázs', 'Gál', 'Pintér'];

            $bios = [
                'Hobbikonyhás vagyok, leginkább magyaros ételeket készítek.',
                'Szenvedélyem a sütés, imádom a desszerteket!',
                'Csak gyorsan, finomat. Ez az én mottóm.',
                'Szeretek kísérletezni az ázsiai konyhával.',
                'Vegán életmódot folytatok, itt osztom meg a kedvenc receptjeimet.',
                'A nagymamám receptjeit gyűjtöm digitális formában.',
                'Grillmester a hátsó kertből.',
                'Minden, ami olasz konyha!',
                '',
                '',
                '' // Néha üres bio
            ];

            $users = collect([$mainUser]);

            for ($i = 0; $i < 60; $i++) {
                $isMale = rand(0, 1);
                $first = $isMale ? fake()->randomElement($firstNamesM) : fake()->randomElement($firstNamesF);
                $last = fake()->randomElement($lastNames);

                // Változatos felhasználónevek (pl. KovacsPeti, GastroNora89, SzGabor)
                $usernameFormats = [
                    Str::slug($last . $first, ''),
                    Str::slug($last . $first, '') . rand(70, 99),
                    Str::slug(substr($last, 0, 2) . $first, ''),
                    'Gastro' . Str::slug($first, ''),
                    'Chef' . Str::slug($last, '')
                ];

                $users->push(User::factory()->create([
                    'username' => fake()->randomElement($usernameFormats) . rand(10, 99), // egyediség garantálása
                    'email' => fake()->unique()->safeEmail(),
                    'password' => bcrypt('password'),
                    'bio' => fake()->randomElement($bios),
                ]));
            }

            // 2. Receptek beolvasása
            $this->command->info("2. Receptek beolvasása a JSON fájlból...");
            $filePath = 'scraped_recipes_clean.json';

            if (!Storage::disk('local')->exists($filePath)) {
                $this->command->error("Hiba: {$filePath} nem található!");
                return;
            }

            $recipesData = json_decode(Storage::disk('local')->get($filePath), true);
            $allRecipes = collect();

            if (!empty($recipesData)) {
                $total = count($recipesData);
                $this->command->info("{$total} recept beolvasva. Importálás folyamatban:");

                $bar = $this->command->getOutput()->createProgressBar("{$total}");
                $bar->start();

                foreach ($recipesData as $data) {
                    $randomUser = $users->random();
                    $recipe = Recipe::create([
                        'user_id'     => $randomUser->id,
                        'title'       => $data['title'],
                        'description' => $data['description'] ?? '',
                        'steps'       => $data['steps'] ?? '',
                        'prep_time'   => $data['prep_time'] ?? rand(15, 90),
                        'servings'    => $data['servings'] ?? rand(2, 6),
                        'difficulty'  => $data['difficulty'] ?? 'Közepes',
                        'image_url'   => $data['image_url'] ?? null,
                    ]);
                    $allRecipes->push($recipe);

                    // Kategóriák szinkronizálása
                    if (!empty($data['categories'])) {
                        $categoryIds = [];
                        foreach ($data['categories'] as $catName) {
                            $category = Category::firstOrCreate(['name' => trim($catName)]);
                            $categoryIds[] = $category->id;
                        }
                        $recipe->categories()->sync($categoryIds);
                    }

                    // Hozzávalók szinkronizálása
                    if (!empty($data['ingredients'])) {
                        $pos = 0;
                        foreach ($data['ingredients'] as $group) {
                            $items = isset($group['items']) ? $group['items'] : [$group];
                            $groupName = $group['group'] ?? null;
                            foreach ($items as $ing) {
                                $unit = trim($ing['unit'] ?? '');
                                if ($unit) {
                                    $collectedUnits[] = mb_strtolower($unit, 'UTF-8');
                                }

                                if ($pivot = $this->buildIngredientPivot($ing, $groupName, $pos)) {
                                    $recipe->ingredients()->attach($pivot['ingredient_id'], $pivot['pivot']);
                                    $pos++;
                                }
                            }
                        }
                    }

                    $bar->advance();
                }

                $bar->finish();
                $this->command->info("\nReceptek sikeresen importálva!");



                $uniqueUnits = array_values(array_unique($collectedUnits));
                $unitsToInsert = [];
                foreach ($uniqueUnits as $unitName) {
                    if ($unitName) {
                        $unitsToInsert[] = ['name' => $unitName];
                    }
                }
                if (!empty($unitsToInsert)) {
                    Unit::upsert($unitsToInsert, ['name'], ['name']);
                }
            }

            // 3. Eszközök generálása
            $this->command->info("3. Eszközpiac feltöltése...");
            foreach ($users as $user) {
                // kb a felhasználók 70%-a ad bérbe 1-4 eszközt — egy felhasználó
                // minden eszköze ugyanarra a címre kerüljön.
                if (rand(1, 100) <= 70) {
                    $address = KitchenToolFactory::pickAddress();
                    KitchenTool::factory(rand(1, 4))->create(array_merge($address, [
                        'user_id' => $user->id,
                    ]));
                }
            }
            $allTools = KitchenTool::all();

            // 4. Értékelések és Naptár
            $this->command->info("4. Értékelések és naptárbejegyzések szimulálása...");

            $reviewComments = [
                'Nagyon finom lett, a család is imádta!',
                'Könnyű volt elkészíteni, a leírás tökéletes.',
                'Kicsit több sót raktam bele, de így is szuper.',
                'Köszönöm a receptet, bekerült a kedvencek közé!',
                'Hétvégén megcsináltam, vendégvárónak is tökéletes.',
                'Egy kis extrával megbolondítottam, de az alap recept is hibátlan.',
                'Zseniális! Életem legjobbja lett.',
                'Soha nem gondoltam volna, hogy ez ilyen egyszerű.',
                'Köszi a megosztást, tegnap ez volt a vacsora.',
                'Nálunk állandó szereplő lett a vasárnapi asztalon.'
            ];

            foreach ($users as $user) {
                // Vélemények (Userenként 5-15 db)
                if ($allRecipes->count() > 0) {
                    for ($i = 0; $i < rand(5, 15); $i++) {
                        $recipe = $allRecipes->random();
                        if ($recipe->user_id !== $user->id) {
                            Review::firstOrCreate(
                                ['user_id' => $user->id, 'recipe_id' => $recipe->id],
                                [
                                    'rating' => rand(3, 5),
                                    'comment' => fake()->boolean(80) ? fake()->randomElement($reviewComments) : null,
                                ]
                            );
                            if (rand(0, 1)) $user->favorites()->firstOrCreate(['recipe_id' => $recipe->id]);
                        }
                    }

                    // Naptár
                    for ($i = 0; $i < rand(8, 20); $i++) {
                        MealPlan::create([
                            'user_id' => $user->id,
                            'recipe_id' => $allRecipes->random()->id,
                            'planned_date' => fake()->dateTimeBetween('-2 weeks', '+2 weeks')->format('Y-m-d'),
                            'meal_type' => fake()->randomElement(['Reggeli', 'Ebéd', 'Vacsora', 'Tízórai', 'Uzsonna']),
                            'servings' => rand(1, 6)
                        ]);
                    }
                }
            }

            // 5. Chat
            $this->command->info("5. Chat üzenetek írása...");

            for ($i = 0; $i < 60; $i++) {
                $tool = $allTools->random();
                $renter = $users->where('id', '!=', $tool->user_id)->random();
                $owner_id = $tool->user_id;

                // 1. Bérlő ír (3-14 napja)
                $time1 = now()->subDays(rand(3, 14))->subHours(rand(1, 20));
                Message::create([
                    'sender_id' => $renter->id,
                    'receiver_id' => $owner_id,
                    'tool_id' => $tool->id,
                    'content' => fake()->randomElement([
                        "Szia! Érdeklődnék a {$tool->name} iránt. Hétvégére kölcsön tudnám kérni?",
                        "Üdv! Megvan még a {$tool->name}? Jövő héten kedden elhoznám, ha lehetséges.",
                        "Szia! A {$tool->name} érdekelne 2 napra. Mikor tudnék érte menni?",
                        "Jó napot! Szeretném kibérelni a {$tool->name}-t. Szabad még a hétvégére?"
                    ]),
                    'is_read' => true,
                    'created_at' => $time1
                ]);

                // 2. Tulaj válaszol (az 1. üzenet után 1-5 órával) - 85% eséllyel
                if (rand(1, 100) <= 85) {
                    $time2 = (clone $time1)->addHours(rand(1, 5))->addMinutes(rand(5, 45));
                    Message::create([
                        'sender_id' => $owner_id,
                        'receiver_id' => $renter->id,
                        'tool_id' => $tool->id,
                        'content' => fake()->randomElement([
                            "Szia! Persze, nyugodtan jöhetsz érte. Délután 5 után vagyok otthon.",
                            "Üdv! Igen, szabad. Holnap délelőtt át tudod venni a megadott címen.",
                            "Szia! Sajnos erre a hétvégére már lefoglalták, de utána viheted.",
                            "Rendben, megoldható! Hívj fel kérlek ezen a számon: +36 30 123 4567"
                        ]),
                        'is_read' => true,
                        'created_at' => $time2
                    ]);

                    // 3. Bérlő reagál (A 2. üzenet után 2-30 perccel) - 60% eséllyel
                    if (rand(1, 100) <= 60) {
                        $time3 = (clone $time2)->addMinutes(rand(2, 30));
                        $isRead = fake()->boolean(80); // Lehet, hogy még nem olvasta az owner
                        Message::create([
                            'sender_id' => $renter->id,
                            'receiver_id' => $owner_id,
                            'tool_id' => $tool->id,
                            'content' => fake()->randomElement([
                                "Szuper, köszi! Akkor 5 körül érkezem.",
                                "Tökéletes, holnap délelőtt ott vagyok.",
                                "Kár, akkor majd jövő héten kereslek! Köszi!",
                                "Rendben, holnap délelőtt hívlak az egyeztetés miatt."
                            ]),
                            'is_read' => $isRead,
                            'created_at' => $time3
                        ]);
                    }
                }
            }

            $this->command->info("Kész! Az adatbázis sikeresen fel lett töltve adatokkal.");
        });
    }

    private function buildIngredientPivot(array $ing, ?string $groupName, int $position): ?array
    {
        $name = trim($ing['name'] ?? '');
        if (empty($name)) return null;

        $ingredient = Ingredient::firstOrCreate(['name' => mb_strtolower($name, 'UTF-8')]);
        $qty = str_replace(',', '.', (string) ($ing['quantity'] ?? ''));

        $finalQty = null;
        if (str_contains($qty, '/')) {
            $parts = explode('/', $qty);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]) && $parts[1] > 0) {
                $finalQty = round($parts[0] / $parts[1], 2);
            }
        } elseif (preg_match('/([\d\.]+)/', $qty, $matches)) {
            $finalQty = (float) $matches[1];
        }

        return [
            'ingredient_id' => $ingredient->id,
            'pivot' => [
                'quantity'   => $finalQty == 0 ? null : $finalQty,
                'unit'       => !empty(trim($ing['unit'] ?? '')) ? trim($ing['unit']) : null,
                'group_name' => $groupName,
                'position'   => $position,
            ],
        ];
    }
}
