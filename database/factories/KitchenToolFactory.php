<?php

namespace Database\Factories;

use App\Models\KitchenTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitchenTool>
 */
class KitchenToolFactory extends Factory
{
    public function definition(): array
    {
        // A handful of real HU cities with roughly correct coordinates so the
        // seeded data clusters naturally on the map.
        $places = [
            ['city' => 'Budapest',  'county' => 'Pest',                  'lat' => 47.4979, 'lng' => 19.0402],
            ['city' => 'Debrecen',  'county' => 'Hajdú-Bihar',           'lat' => 47.5316, 'lng' => 21.6273],
            ['city' => 'Szeged',    'county' => 'Csongrád-Csanád',       'lat' => 46.2530, 'lng' => 20.1414],
            ['city' => 'Pécs',      'county' => 'Baranya',               'lat' => 46.0727, 'lng' => 18.2323],
            ['city' => 'Győr',      'county' => 'Győr-Moson-Sopron',     'lat' => 47.6875, 'lng' => 17.6504],
            ['city' => 'Miskolc',   'county' => 'Borsod-Abaúj-Zemplén',  'lat' => 48.1035, 'lng' => 20.7784],
            ['city' => 'Eger',      'county' => 'Heves',                 'lat' => 47.9025, 'lng' => 20.3772],
            ['city' => 'Veszprém',  'county' => 'Veszprém',              'lat' => 47.0931, 'lng' => 17.9093],
        ];

        $p = $places[array_rand($places)];

        // Scatter inside city by ~±4km so seeded tools don't sit on the exact
        // same pixel but still read as "this city".
        $jitterLat = (mt_rand() / mt_getrandmax() - 0.5) * 0.06;
        $jitterLng = (mt_rand() / mt_getrandmax() - 0.5) * 0.09;

        $street = fake()->streetName();
        $houseNumber = (string) fake()->numberBetween(1, 180);
        $postalCode = str_pad((string) fake()->numberBetween(1000, 9999), 4, '0', STR_PAD_LEFT);

        $tools = [
            'Kenyérsütő gép', 'Sous-vide készülék', 'Húsdaráló', 'Tésztagép',
            'Kézi robotgép', 'Dehidrátor', 'Fagyigép', 'Főzőedény szett',
            'Kerámia wok', 'Pizzasütő kő', 'Waffelsütő', 'Gőzpároló',
            'Répareszelő', 'Serpenyő szett',
        ];

        return [
            'user_id'       => User::factory(),
            'name'          => fake()->randomElement($tools),
            'description'   => fake()->sentence(12),
            'price_per_day' => fake()->randomFloat(0, 500, 4500),

            'country'       => 'Magyarország',
            'county'        => $p['county'],
            'city'          => $p['city'],
            'postal_code'   => $postalCode,
            'street'        => $street,
            'house_number'  => $houseNumber,
            'address'       => "{$p['city']}, {$street} {$houseNumber}",

            'latitude'      => round($p['lat'] + $jitterLat, 6),
            'longitude'     => round($p['lng'] + $jitterLng, 6),

            'is_available'  => fake()->boolean(80),
        ];
    }
}
