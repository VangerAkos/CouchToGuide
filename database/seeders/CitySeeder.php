<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    /** City centre coordinates, also used by VenueEventSeeder. */
    public const CITIES = [
        [
            'name' => 'Belgrade', 'country' => 'Serbia', 'slug' => 'belgrade', 'lat' => 44.8176, 'lng' => 20.4569, 'featured' => true,
            'description' => 'Belgrade stands where the Sava meets the Danube, and its old fortress at Kalemegdan looks out over both rivers. The city is known for its lively cafés, riverside floating clubs and the bohemian cobbled street of Skadarlija. Its architecture ranges from Habsburg-era townhouses to socialist-era landmarks.',
        ],
        [
            'name' => 'Novi Sad', 'country' => 'Serbia', 'slug' => 'novi-sad', 'lat' => 45.2671, 'lng' => 19.8335, 'featured' => false,
            'description' => 'Novi Sad sits on the left bank of the Danube, facing the large Petrovaradin Fortress on the opposite shore. Its relaxed centre of pastel Central European facades, pedestrian streets and cafés makes it easy to explore on foot. The city is also a gateway to the monasteries and wine villages of nearby Fruška Gora.',
        ],
        [
            'name' => 'Niš', 'country' => 'Serbia', 'slug' => 'nis', 'lat' => 43.3209, 'lng' => 21.8958, 'featured' => false,
            'description' => 'Niš is one of the oldest cities in the Balkans and the birthplace of the Roman emperor Constantine the Great. A large Ottoman-era fortress on the Nišava river anchors the centre, and the Roman site of Mediana lies a short ride away. It is a good base for travellers who want history without the crowds.',
        ],
        [
            'name' => 'Sarajevo', 'country' => 'Bosnia and Herzegovina', 'slug' => 'sarajevo', 'lat' => 43.8563, 'lng' => 18.4131, 'featured' => true,
            'description' => 'Sarajevo is a city where Ottoman and Austro-Hungarian architecture stand within a few minutes\' walk of each other. The old bazaar of Baščaršija is full of coppersmiths, coffee houses and small restaurants serving ćevapi and burek. Mountains surround the valley, so green hillsides and viewpoints are never far from the centre.',
        ],
        [
            'name' => 'Mostar', 'country' => 'Bosnia and Herzegovina', 'slug' => 'mostar', 'lat' => 43.3438, 'lng' => 17.8078, 'featured' => false,
            'description' => 'Mostar is built around the Neretva river and the famous single-arch Stari Most, the Old Bridge. The cobbled old town on both banks has stone houses, mosques and craft shops, and local divers still jump from the bridge in summer. Waterfalls, villages and monasteries make popular day trips from the city.',
        ],
        [
            'name' => 'Zagreb', 'country' => 'Croatia', 'slug' => 'zagreb', 'lat' => 45.8150, 'lng' => 15.9819, 'featured' => true,
            'description' => 'Zagreb is Croatia\'s capital and is split into the medieval Upper Town on the hill and the Habsburg-era Lower Town with its green squares. Dolac market, street-side coffee culture and a large number of small museums give the city a relaxed, local feel. In December the Advent season fills the squares with food and music.',
        ],
        [
            'name' => 'Split', 'country' => 'Croatia', 'slug' => 'split', 'lat' => 43.5081, 'lng' => 16.4402, 'featured' => true,
            'description' => 'Split grew inside the walls of the Roman emperor Diocletian\'s palace, and people still live and work among its ancient stone streets. The Riva waterfront is the city\'s living room, and the forested Marjan hill offers walking trails and sea views. Ferries from the harbour connect to the Dalmatian islands.',
        ],
        [
            'name' => 'Dubrovnik', 'country' => 'Croatia', 'slug' => 'dubrovnik', 'lat' => 42.6507, 'lng' => 18.0944, 'featured' => true,
            'description' => 'Dubrovnik is a walled city on the southern Dalmatian coast, and its Old Town is a UNESCO World Heritage Site. A walk along the city walls gives views over terracotta roofs and the Adriatic. It was an independent maritime republic for centuries, a history that shapes its architecture and traditions.',
        ],
        [
            'name' => 'Ljubljana', 'country' => 'Slovenia', 'slug' => 'ljubljana', 'lat' => 46.0569, 'lng' => 14.5058, 'featured' => false,
            'description' => 'Ljubljana is Slovenia\'s compact, green capital, with a car-free old centre along the Ljubljanica river. Architect Jože Plečnik left his mark on the bridges, market colonnades and riverbanks, and a castle overlooks the rooftops. The city is a convenient starting point for trips to lakes and mountains.',
        ],
        [
            'name' => 'Kotor', 'country' => 'Montenegro', 'slug' => 'kotor', 'lat' => 42.4247, 'lng' => 18.7712, 'featured' => true,
            'description' => 'Kotor lies at the end of the Bay of Kotor, a winding bay on the Adriatic, beneath steep limestone mountains. Its walled medieval Old Town is a maze of squares, churches and stone lanes, listed as a UNESCO World Heritage Site. A stairway climbs the hillside to a fortress with views over the whole bay.',
        ],
        [
            'name' => 'Podgorica', 'country' => 'Montenegro', 'slug' => 'podgorica', 'lat' => 42.4304, 'lng' => 19.2594, 'featured' => false,
            'description' => 'Podgorica is the capital of Montenegro and sits where the Ribnica and Morača rivers meet. It is a modern, easygoing city with riverside paths, café terraces and a small Ottoman-era old quarter. Its position makes it a handy base for Skadar Lake, the canyons and the coast.',
        ],
        [
            'name' => 'Skopje', 'country' => 'North Macedonia', 'slug' => 'skopje', 'lat' => 41.9981, 'lng' => 21.4254, 'featured' => false,
            'description' => 'Skopje is the capital of North Macedonia and lies along the Vardar river. The centre combines the Ottoman-era Old Bazaar and the Stone Bridge with many statues and buildings added in recent years. Kale Fortress overlooks the old town, and Matka Canyon is a short trip away.',
        ],
        [
            'name' => 'Ohrid', 'country' => 'North Macedonia', 'slug' => 'ohrid', 'lat' => 41.1231, 'lng' => 20.8016, 'featured' => true,
            'description' => 'Ohrid rises from the shore of Lake Ohrid, one of the oldest and deepest lakes in Europe. The town and lake region are a UNESCO World Heritage Site, known for their many Byzantine churches and monasteries. Narrow lanes lead from the lakeside to Samuel\'s Fortress on the hill above.',
        ],
        [
            'name' => 'Tirana', 'country' => 'Albania', 'slug' => 'tirana', 'lat' => 41.3275, 'lng' => 19.8187, 'featured' => false,
            'description' => 'Tirana is Albania\'s capital and a city of colourful facades, busy cafés and wide squares. The Blloku district was closed to ordinary citizens during the communist period and is now one of the liveliest areas for food and nightlife. Cold War bunkers and museums tell the story of the 20th century, and Dajti mountain rises just beyond the city.',
        ],
        [
            'name' => 'Sofia', 'country' => 'Bulgaria', 'slug' => 'sofia', 'lat' => 42.6977, 'lng' => 23.3219, 'featured' => true,
            'description' => 'Sofia is one of the oldest capitals in Europe, with Roman, Byzantine, Ottoman and Soviet-era layers visible in a single walk. The golden-domed Alexander Nevsky Cathedral dominates the centre, while Vitosha mountain rises right behind the city. Cafés, galleries and a lively food scene make it an easy city to enjoy at a slow pace.',
        ],
    ];

    public function run(): void
    {
        foreach (self::CITIES as $city) {
            DB::table('cities')->updateOrInsert(
                ['slug' => $city['slug']],
                [
                    'name'           => $city['name'],
                    'country'        => $city['country'],
                    'description'    => $city['description'],
                    'hero_image_url' => "https://picsum.photos/seed/{$city['slug']}/1600/600",
                    'is_featured'    => $city['featured'],
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]
            );
        }
    }
}
