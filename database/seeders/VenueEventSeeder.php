<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VenueEventSeeder extends Seeder
{
    /**
     * Real places per city slug: [name, description, address or area, lat, lng].
     * Coordinates are approximate.
     */
    private const VENUES = [
        'belgrade' => [
            ['Kalemegdan Fortress', 'Historic fortress and park at the meeting point of the Sava and Danube rivers.', 'Kalemegdan Park, Belgrade', 44.8231, 20.4504],
            ['Skadarlija', 'Cobbled bohemian street in the old town, known for traditional restaurants and live music.', 'Skadarska, Belgrade', 44.8184, 20.4640],
            ['Church of Saint Sava', 'One of the largest Orthodox churches in the world, standing on the Vračar plateau.', 'Vračar, Belgrade', 44.7981, 20.4686],
            ['Nikola Tesla Museum', 'Museum dedicated to the life and work of the inventor Nikola Tesla.', 'Krunska 51, Belgrade', 44.8052, 20.4693],
        ],
        'novi-sad' => [
            ['Petrovaradin Fortress', 'Large fortress on the right bank of the Danube, with a clock tower and views over the city.', 'Petrovaradin, Novi Sad', 45.2517, 19.8627],
            ['Liberty Square', 'The main square of the old centre, surrounded by the City Hall and the Name of Mary Church.', 'Trg slobode, Novi Sad', 45.2551, 19.8451],
            ['Dunavska Street', 'Pedestrian street in the old centre lined with cafés and historic buildings.', 'Dunavska, Novi Sad', 45.2576, 19.8483],
            ['Danube Park', 'Central city park close to the old town, with shaded paths and a pond.', 'Dunavski park, Novi Sad', 45.2593, 19.8479],
        ],
        'nis' => [
            ['Niš Fortress', 'Ottoman-era fortress on the bank of the Nišava river, now a large park with gates and old walls.', 'Tvrđava, Niš', 43.3236, 21.8998],
            ['Skull Tower', 'Monument built from the skulls of Serbian fighters after the Battle of Čegar in 1809.', 'Ćele Kula, Niš', 43.3118, 21.9171],
            ['Mediana', 'Archaeological site of a Roman villa complex from the age of Emperor Constantine.', 'Mediana, Niš', 43.3050, 21.9315],
            ['Kazandžijsko Sokače', 'Small pedestrian lane near the fortress that recalls the old coppersmiths\' quarter.', 'Near Niš Fortress, Niš', 43.3225, 21.8975],
        ],
        'sarajevo' => [
            ['Baščaršija', 'The historic bazaar and old centre of Sarajevo, with the Sebilj fountain and craft shops.', 'Baščaršija, Sarajevo', 43.8597, 18.4310],
            ['Gazi Husrev-beg Mosque', 'The main mosque of the city, completed in the 16th century.', 'Sarači, Sarajevo', 43.8587, 18.4294],
            ['Latin Bridge', 'Stone bridge over the Miljacka river, near the spot where the events of 1914 took place.', 'Obala Kulina bana, Sarajevo', 43.8579, 18.4302],
            ['Vijećnica (City Hall)', 'Pseudo-Moorish former city hall on the Miljacka, today a library and cultural venue.', 'Obala Kulina bana, Sarajevo', 43.8589, 18.4339],
        ],
        'mostar' => [
            ['Stari Most', 'The Old Bridge over the Neretva, a single-arch stone bridge and symbol of the city.', 'Stari Grad, Mostar', 43.3372, 17.8150],
            ['Kujundžiluk', 'Old bazaar street with cobblestones and small shops selling copperware and souvenirs.', 'Stari Grad, Mostar', 43.3376, 17.8154],
            ['Koski Mehmed Pasha Mosque', 'Ottoman-era mosque beside the Neretva with a minaret open to visitors.', 'Mala Tepa, Mostar', 43.3377, 17.8160],
            ['Crooked Bridge (Kriva Ćuprija)', 'Small stone bridge over the Radobolja stream, older than the Old Bridge.', 'Stari Grad, Mostar', 43.3380, 17.8140],
        ],
        'zagreb' => [
            ['Ban Jelačić Square', 'The central square of Zagreb, a meeting place between the Upper and Lower Town.', 'Trg bana Jelačića, Zagreb', 45.8130, 15.9772],
            ['Dolac Market', 'Open-air farmers\' market above the main square, known for its red umbrellas.', 'Dolac, Zagreb', 45.8143, 15.9786],
            ['Zagreb Cathedral', 'Twin-spired Gothic-style cathedral and one of the best-known landmarks of the city.', 'Kaptol, Zagreb', 45.8147, 15.9795],
            ['St. Mark\'s Church', 'Church in the Upper Town with a colourfully tiled roof showing the coats of arms of Croatia and Zagreb.', 'Trg svetog Marka, Zagreb', 45.8165, 15.9731],
        ],
        'split' => [
            ['Diocletian\'s Palace', 'Roman palace from the 4th century that forms the heart of the old town of Split.', 'Old Town, Split', 43.5081, 16.4402],
            ['Riva Promenade', 'Palm-lined seafront promenade in front of the palace walls, lined with cafés.', 'Obala hrvatskog narodnog preporoda, Split', 43.5070, 16.4405],
            ['Marjan Hill', 'Forested hill and nature park on the western edge of the city, with trails and viewpoints.', 'Marjan, Split', 43.5113, 16.4244],
            ['Peristyle and Cathedral of Saint Domnius', 'The central courtyard of the palace and the cathedral with its bell tower.', 'Peristil, Split', 43.5082, 16.4403],
        ],
        'dubrovnik' => [
            ['City Walls', 'Stone walls that encircle the Old Town and can be walked along for views over the city and sea.', 'Old Town, Dubrovnik', 42.6420, 18.1090],
            ['Stradun', 'The main limestone-paved street through the Old Town, running between Pile Gate and the Old Port.', 'Old Town, Dubrovnik', 42.6411, 18.1100],
            ['Rector\'s Palace', 'Gothic and Renaissance palace that once housed the head of the Republic of Ragusa, now a museum.', 'Pred Dvorom 3, Dubrovnik', 42.6401, 18.1102],
            ['Lovrijenac Fortress', 'Fortress on a rock outside the western walls of the Old Town.', 'Pile, Dubrovnik', 42.6414, 18.1042],
        ],
        'ljubljana' => [
            ['Ljubljana Castle', 'Medieval castle on the hill above the old centre, reachable on foot or by funicular.', 'Grajska planota 1, Ljubljana', 46.0488, 14.5086],
            ['Triple Bridge', 'Three connected bridges over the Ljubljanica river, designed by Jože Plečnik.', 'Tromostovje, Ljubljana', 46.0509, 14.5062],
            ['Central Market', 'Open-air and covered market along the river, with arcades designed by Plečnik.', 'Vodnikov trg, Ljubljana', 46.0510, 14.5083],
            ['Prešeren Square', 'Central square named after the poet France Prešeren, in front of the Franciscan Church.', 'Prešernov trg, Ljubljana', 46.0514, 14.5060],
        ],
        'kotor' => [
            ['Kotor Old Town', 'Walled medieval town of lanes, squares and churches, part of a UNESCO World Heritage Site.', 'Stari Grad, Kotor', 42.4249, 18.7710],
            ['San Giovanni Fortress', 'Fortress high above the Old Town, reached by a long stairway along the walls.', 'Above the Old Town, Kotor', 42.4238, 18.7684],
            ['Cathedral of Saint Tryphon', 'Romanesque cathedral from the 12th century, dedicated to the patron saint of Kotor.', 'Trg svetog Tripuna, Kotor', 42.4244, 18.7708],
            ['Sea Gate', 'The main entrance to the Old Town from the bay side.', 'Old Town, Kotor', 42.4254, 18.7700],
        ],
        'podgorica' => [
            ['Millennium Bridge', 'Modern cable-stayed bridge over the Morača river, one of the symbols of the capital.', 'Morača river, Podgorica', 42.4399, 19.2486],
            ['Stara Varoš', 'The old Ottoman-era quarter of Podgorica, with narrow streets and a clock tower.', 'Stara Varoš, Podgorica', 42.4440, 19.2640],
            ['Cathedral of the Resurrection of Christ', 'Large Serbian Orthodox cathedral in the city centre, completed in the 2010s.', 'Podgorica', 42.4380, 19.2520],
            ['Gorica Hill', 'Wooded park hill near the centre with walking paths and views over the city.', 'Gorica, Podgorica', 42.4437, 19.2646],
        ],
        'skopje' => [
            ['Stone Bridge', 'Historic stone bridge over the Vardar river linking the old bazaar with the main square.', 'Vardar river, Skopje', 41.9965, 21.4337],
            ['Old Bazaar', 'One of the largest Ottoman-era bazaars in the Balkans, with mosques, inns and craft shops.', 'Čaršija, Skopje', 42.0000, 21.4360],
            ['Kale Fortress', 'Hilltop fortress above the old bazaar with views over the city and the Vardar valley.', 'Kale, Skopje', 42.0004, 21.4388],
            ['Macedonia Square', 'The main square of the city centre, next to the Stone Bridge.', 'Plostad Makedonija, Skopje', 41.9961, 21.4317],
        ],
        'ohrid' => [
            ['Church of St. John at Kaneo', 'Small medieval church on a cliff above Lake Ohrid, one of the most photographed sights in the town.', 'Kaneo, Ohrid', 41.1099, 20.7887],
            ['Samuel\'s Fortress', 'Hilltop fortress with long stone walls overlooking the old town and the lake.', 'Old Town, Ohrid', 41.1171, 20.7950],
            ['Ancient Theatre of Ohrid', 'Hellenistic theatre in the old town, still used for concerts in summer.', 'Old Town, Ohrid', 41.1166, 20.7980],
            ['Church of St. Sophia', 'Medieval church in the old town with well-preserved frescoes, also used as a concert venue.', 'Old Town, Ohrid', 41.1171, 20.8010],
        ],
        'tirana' => [
            ['Skanderbeg Square', 'The central square of Tirana, named after the national hero Skanderbeg.', 'Sheshi Skënderbej, Tirana', 41.3275, 19.8187],
            ['Et\'hem Bey Mosque', 'Early 19th-century mosque on the main square, known for its interior frescoes.', 'Sheshi Skënderbej, Tirana', 41.3281, 19.8196],
            ['Blloku', 'Former restricted neighbourhood of the communist era, now full of cafés, restaurants and bars.', 'Blloku, Tirana', 41.3190, 19.8120],
            ['Pyramid of Tirana', 'Landmark building from 1988 that has served as a museum and is now a cultural and tech space.', 'Bulevardi Dëshmorët e Kombit, Tirana', 41.3198, 19.8236],
        ],
        'sofia' => [
            ['Alexander Nevsky Cathedral', 'Golden-domed Orthodox cathedral, one of the largest in the Balkans and a symbol of Sofia.', 'Square Alexander Nevsky, Sofia', 42.6958, 23.3328],
            ['Church of St. George Rotunda', 'Small brick rotunda from the Roman period, hidden in a courtyard in the city centre.', 'Central Sofia', 42.6965, 23.3215],
            ['Vitosha Boulevard', 'Main pedestrian street with shops and cafés, with Vitosha mountain at its end.', 'Vitosha Blvd, Sofia', 42.6925, 23.3200],
            ['Central Sofia Market Hall', 'Neo-Renaissance covered market from the early 20th century, with food stalls and shops.', 'Maria Luiza Blvd, Sofia', 42.7011, 23.3226],
        ],
    ];

    /**
     * Recurring events per city slug: [name, description, typical month, typical length in days].
     * The month only appears in the description, actual dates are relative to now().
     */
    private const EVENTS = [
        'belgrade' => [
            ['Belgrade Beer Fest', 'Open-air beer and music festival on the riverbank. Held every August.', 8, 4],
            ['Belgrade Jazz Festival', 'Jazz concerts by Serbian and international artists in venues around the city. Held every October.', 10, 4],
        ],
        'novi-sad' => [
            ['EXIT Festival', 'Music festival founded in 2000 and long associated with Petrovaradin Fortress. Traditionally a July event.', 7, 4],
            ['Christmas Market', 'Wooden stalls with food, hot drinks and handmade gifts in the city centre. Held every December.', 12, 20],
        ],
        'nis' => [
            ['Nišville Jazz Festival', 'International jazz festival held in the Niš Fortress. Held every August.', 8, 4],
            ['Old Town Summer Nights', 'Open-air evening programme of music and local food around the fortress. Held in summer.', 7, 3],
        ],
        'sarajevo' => [
            ['Sarajevo Film Festival', 'International film festival with screenings across the city. Held every August.', 8, 8],
            ['Sarajevo Jazz Festival', 'Concerts by regional and international jazz musicians. Held every November.', 11, 4],
        ],
        'mostar' => [
            ['Old Bridge Diving Competition', 'Traditional diving competition from Stari Most into the Neretva. Held every July.', 7, 1],
            ['Old Town Summer Nights', 'Evening walks, live music and local food around the old bazaar. Held in summer.', 8, 3],
        ],
        'zagreb' => [
            ['Advent in Zagreb', 'Christmas market and open-air events in squares and parks across the city. Held every December.', 12, 30],
            ['INMUSIC Festival', 'Multi-day open-air music festival on Lake Jarun. Held every June.', 6, 3],
        ],
        'split' => [
            ['Ultra Europe', 'Electronic music festival that that has taken place in the Split area in July.', 7, 3],
            ['Split Summer Festival', 'Summer programme of theatre, opera and concerts in squares and courtyards. Held every summer.', 7, 30],
        ],
        'dubrovnik' => [
            ['Dubrovnik Summer Festival', 'Long-running festival of theatre, music and dance in the Old Town. Held every July and August.', 7, 45],
            ['Feast of Saint Blaise', 'Procession and celebration for the patron saint of Dubrovnik. Held every February.', 2, 2],
        ],
        'ljubljana' => [
            ['Ljubljana Jazz Festival', 'Jazz concerts in the city centre. Held every summer.', 6, 4],
            ['Christmas Market', 'Festive stalls with food, drinks and crafts along the river. Held every December.', 12, 25],
        ],
        'kotor' => [
            ['KotorArt', 'Summer festival of music, theatre and dance in the Old Town. Held every July.', 7, 30],
            ['Bokeljska Noć', 'Evening of Boka Kotorska traditions with a boat parade and folk dances. Held every August.', 8, 1],
        ],
        'podgorica' => [
            ['Podgorica Christmas Market', 'Holiday stalls and open-air events in the city centre. Held every December.', 12, 20],
            ['Riverside Summer Nights', 'Open-air evening programme along the Morača river. Held in summer.', 7, 3],
        ],
        'skopje' => [
            ['Skopje Jazz Festival', 'Jazz festival with international artists. Held every October.', 10, 4],
            ['Skopje Summer Festival', 'Summer programme of concerts, theatre and dance. Held every July.', 7, 30],
        ],
        'ohrid' => [
            ['Ohrid Summer Festival', 'Classical music, theatre and dance in historic venues of the old town. Held every July and August.', 7, 40],
            ['Old Town Summer Nights', 'Evening music and food along the lakeside and old town lanes. Held in summer.', 8, 3],
        ],
        'tirana' => [
            ['Tirana International Film Festival', 'Annual film festival with screenings in the capital. Held in the second half of the year.', 11, 7],
            ['Winter Holiday Market', 'Seasonal stalls and festive events around the main square. Held every December.', 12, 20],
        ],
        'sofia' => [
            ['Sofia Film Fest', 'International film festival with screenings across the city. Held every March.', 3, 10],
            ['Sofia Music Weeks', 'International festival of classical and contemporary music. Held every early summer.', 6, 21],
        ],
    ];

    public function run(): void
    {
        foreach (DB::table('cities')->orderBy('id')->get() as $index => $city) {
            $venues = self::VENUES[$city->slug] ?? [];
            $events = self::EVENTS[$city->slug] ?? [];

            // 4 real venues per city, the first one featured in featured cities
            foreach ($venues as $i => [$name, $description, $address, $lat, $lng]) {
                $this->insert($city, 'venue', $name, $description, $address, $lat, $lng, null, null, $city->is_featured && $i === 0);
            }

            // 2 events per city: one upcoming, one past (odd cities) or upcoming (even cities)
            $center = $this->venueCenter($venues);

            foreach ($events as $i => [$name, $description, , $length]) {
                $start = $i === 1 && $index % 2 === 1
                    ? now()->subDays(fake()->numberBetween(30, 60))  // already over
                    : now()->addDays(fake()->numberBetween(5, 90));
                $end = $start->copy()->addDays(max(0, $length - 1));

                $this->insert($city, 'event', $name, $description, $city->name, $center[0], $center[1], $start->toDateString(), $end->toDateString(), $i === 0);
            }
        }
    }

    /** Events take place near the first venue of the city (the old town in most cases). */
    private function venueCenter(array $venues): array
    {
        return isset($venues[0]) ? [$venues[0][3], $venues[0][4]] : [null, null];
    }

    private function insert(object $city, string $type, string $name, string $description, string $address, ?float $lat, ?float $lng, ?string $start, ?string $end, bool $featured): void
    {
        DB::table('venues_events')->insert([
            'city_id'     => $city->id,
            'type'        => $type,
            'name'        => $name,
            'description' => $description,
            'address'     => $address,
            'latitude'    => $lat,
            'longitude'   => $lng,
            'start_date'  => $start,
            'end_date'    => $end,
            'image_url'   => 'https://picsum.photos/seed/' . md5($city->slug . $name) . '/1200/800',
            'is_featured' => $featured,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }
}
