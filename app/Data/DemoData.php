<?php

namespace App\Data;

class DemoData
{
    public static function cities(): array
    {
        return [
            [
                'id' => 'budapest',
                'name' => 'Budapest',
                'country' => 'Hungary',
                'tagline' => 'Thermal bathhouses, Danube bridges, and ruin courtyards',
                'guide_count' => 28,
                'starting_price_per_hour' => 32,
                'image_url' => 'https://picsum.photos/seed/ctg-budapest/960/720',
            ],
            [
                'id' => 'vienna',
                'name' => 'Vienna',
                'country' => 'Austria',
                'tagline' => 'Imperial concert halls, coffeehouse salons, and modernist courtyards',
                'guide_count' => 24,
                'starting_price_per_hour' => 40,
                'image_url' => 'https://picsum.photos/seed/ctg-vienna/960/720',
            ],
            [
                'id' => 'prague',
                'name' => 'Prague',
                'country' => 'Czechia',
                'tagline' => 'Gothic spires, cobbled passages, and quiet Vltava riverbanks',
                'guide_count' => 22,
                'starting_price_per_hour' => 30,
                'image_url' => 'https://picsum.photos/seed/ctg-prague/960/720',
            ],
            [
                'id' => 'rome',
                'name' => 'Rome',
                'country' => 'Italy',
                'tagline' => 'Layered ruins, neighborhood bakeries, and twilight piazzas',
                'guide_count' => 34,
                'starting_price_per_hour' => 44,
                'image_url' => 'https://picsum.photos/seed/ctg-rome/960/720',
            ],
            [
                'id' => 'barcelona',
                'name' => 'Barcelona',
                'country' => 'Spain',
                'tagline' => 'Modernista facades, seaside promenades, and Catalan markets',
                'guide_count' => 31,
                'starting_price_per_hour' => 38,
                'image_url' => 'https://picsum.photos/seed/ctg-barcelona/960/720',
            ],
            [
                'id' => 'lisbon',
                'name' => 'Lisbon',
                'country' => 'Portugal',
                'tagline' => 'Tiled hillsides, Atlantic light, and intimate fado houses',
                'guide_count' => 26,
                'starting_price_per_hour' => 34,
                'image_url' => 'https://picsum.photos/seed/ctg-lisbon/960/720',
            ],
        ];
    }

    public static function eventsVenues(): array
    {
        return [
            [
                'id' => 'szechenyi-baths-night',
                'title' => 'Széchenyi Thermal Bath Evening Session',
                'kind' => 'Venue',
                'city_name' => 'Budapest',
                'date_label' => 'Daily · 18:00 – 22:00',
                'starting_price' => 96,
                'rating' => 4.9,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-szechenyi/960/720',
            ],
            [
                'id' => 'danube-sunset-architecture',
                'title' => 'Danube Promenade & Parliament Twilight Walk',
                'kind' => 'Event',
                'city_name' => 'Budapest',
                'date_label' => 'Tue, Thu, Sat · 17:30',
                'starting_price' => 82,
                'rating' => 4.9,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-danube/960/720',
            ],
            [
                'id' => 'vienna-state-opera-evening',
                'title' => 'Vienna State Opera House & Curtain Prelude',
                'kind' => 'Venue',
                'city_name' => 'Vienna',
                'date_label' => 'Wed – Sun · 17:00',
                'starting_price' => 95,
                'rating' => 4.95,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-opera/960/720',
            ],
            [
                'id' => 'prague-astronomical-hour',
                'title' => 'Prague Astronomical Clock & Old Town Passages',
                'kind' => 'Venue',
                'city_name' => 'Prague',
                'date_label' => 'Daily · 08:30 & 16:00',
                'starting_price' => 75,
                'rating' => 4.88,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-prague-clock/960/720',
            ],
            [
                'id' => 'colosseum-underground-forum',
                'title' => 'Colosseum Arena & Roman Forum Morning Walk',
                'kind' => 'Venue',
                'city_name' => 'Rome',
                'date_label' => 'Daily · 09:00',
                'starting_price' => 132,
                'rating' => 4.94,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-colosseum/960/720',
            ],
            [
                'id' => 'sagrada-familia-morning-light',
                'title' => 'Sagrada Família Morning Light & Eixample Walk',
                'kind' => 'Venue',
                'city_name' => 'Barcelona',
                'date_label' => 'Mon – Sat · 09:30',
                'starting_price' => 110,
                'rating' => 4.92,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-sagrada/960/720',
            ],
            [
                'id' => 'palau-musica-concert',
                'title' => 'Palau de la Música Catalana Acoustic Visit',
                'kind' => 'Event',
                'city_name' => 'Barcelona',
                'date_label' => 'Thu & Fri · 18:00',
                'starting_price' => 92,
                'rating' => 4.89,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-palau/960/720',
            ],
            [
                'id' => 'alfama-fado-evening',
                'title' => 'Alfama Miradouros & Intimate Fado House Night',
                'kind' => 'Event',
                'city_name' => 'Lisbon',
                'date_label' => 'Wed – Sun · 19:00',
                'starting_price' => 102,
                'rating' => 4.96,
                'guide_count' => 2,
                'image_url' => 'https://picsum.photos/seed/ctg-alfama/960/720',
            ],
        ];
    }

    public static function guides(): array
    {
        return [
            self::guide('guide-1', 'Eszter Kovács', 'Budapest', ['English', 'Hungarian', 'German'], 4.96, 134, 36, true, true,
                'Architectural historian raised in Buda who leads calm walks through Secessionist apartment courtyards, Danube embankments, and historic thermal bathhouses.'),
            self::guide('guide-2', 'Márton Szabó', 'Budapest', ['English', 'Hungarian', 'French'], 4.89, 89, 32, true, false,
                'Chef turned cultural host focused on Budapest market halls, Jewish Quarter bakeries, and quiet wine bars tucked inside nineteenth-century courtyards.'),
            self::guide('guide-3', 'Klara Hofstätter', 'Vienna', ['English', 'German', 'Italian'], 4.97, 162, 45, true, true,
                'Classical violinist and licensed Vienna guide offering in-person musical walks around the State Opera, Musikverein, and composers’ residences.'),
            self::guide('guide-4', 'Lukas Berger', 'Vienna', ['English', 'German'], 4.85, 64, 40, false, false,
                'Urban planner exploring Viennese social housing, Otto Wagner stations, and independent design studios in Neubau and Josefstadt.'),
            self::guide('guide-5', 'Tereza Nováková', 'Prague', ['English', 'Czech', 'Spanish'], 4.93, 147, 34, true, true,
                'Bookbinder and Prague native who specializes in Old Town hidden passageways, medieval astronomical science, and quiet Malá Strana gardens.'),
            self::guide('guide-6', 'Jakub Dvořák', 'Prague', ['English', 'Czech', 'German'], 4.84, 72, 30, true, false,
                'Documentary photographer guiding early-morning castle walks, riverside routes, and neighborhood brewery conversations in Vinohrady.'),
            self::guide('guide-7', 'Giulia Conti', 'Rome', ['English', 'Italian', 'French'], 4.95, 204, 48, true, true,
                'Field archaeologist and licensed Rome guide bringing deep historical clarity to the Colosseum, Roman Forum, and Renaissance stonework.'),
            self::guide('guide-8', 'Matteo Ferraro', 'Rome', ['English', 'Italian', 'Spanish'], 4.91, 119, 44, true, false,
                'Testaccio food writer leading unhurried market tastings, wood-fired bakery stops, and twilight piazza strolls across Trastevere.'),
            self::guide('guide-9', 'Marta Soler', 'Barcelona', ['English', 'Spanish', 'Catalan'], 4.94, 178, 42, true, true,
                'Architect practicing in Eixample who guides small groups through Sagrada Família, Modernista facades, and Palau de la Música Catalana.'),
            self::guide('guide-10', 'Oriol Puig', 'Barcelona', ['English', 'Spanish', 'Catalan', 'French'], 4.86, 81, 38, false, false,
                'Sommelier and El Born resident sharing neighborhood vermouth cellars, seafront history, and Santa Caterina market traditions.'),
            self::guide('guide-11', 'Inês Ferreira', 'Lisbon', ['English', 'Portuguese', 'Spanish'], 4.98, 193, 36, true, true,
                'Ethnomusicologist and Alfama local connecting travelers with authentic fado musicians, azulejo workshops, and hilltop miradouros.'),
            self::guide('guide-12', 'Tiago Almeida', 'Lisbon', ['English', 'Portuguese', 'French'], 4.88, 95, 34, true, false,
                'Maritime historian leading slow mornings along the Tagus from Cais do Sodré to Belém, stopping at family bakeries and bookshops.'),
        ];
    }

    public static function reviews(): array
    {
        return [
            [
                'id' => 'rev-1',
                'author_name' => 'Nora Varga',
                'author_origin' => 'Zurich, Switzerland',
                'city_name' => 'Budapest',
                'guide_id' => 'guide-1',
                'rating' => 5,
                'date' => 'November 2026',
                'title' => 'Calm pacing and architectural depth',
                'comment' => 'Meeting Eszter right at the Széchenyi rotunda took all the guesswork out of navigating the bathhouse. We spent an hour reading the 1913 stonework before ever stepping into the water.',
            ],
            [
                'id' => 'rev-2',
                'author_name' => 'Arthur Bennett',
                'author_origin' => 'Bristol, UK',
                'city_name' => 'Vienna',
                'guide_id' => 'guide-3',
                'rating' => 5,
                'date' => 'October 2026',
                'title' => 'Like walking the Ringstraße with a friend at the conservatory',
                'comment' => 'Klara met us under the arcade and explained the State Opera acoustics and rehearsal habits in a way no audio guide ever could. Completely changed how we heard the evening performance.',
            ],
            [
                'id' => 'rev-3',
                'author_name' => 'Camille Laurent',
                'author_origin' => 'Lyon, France',
                'city_name' => 'Lisbon',
                'guide_id' => 'guide-11',
                'rating' => 5,
                'date' => 'October 2026',
                'title' => 'Real neighborhood fado without the coach crowds',
                'comment' => 'Inês introduced us to the owner and guitarist personally before the set started. Two hours in Alfama felt genuinely human and unhurried.',
            ],
            [
                'id' => 'rev-4',
                'author_name' => 'David Park',
                'author_origin' => 'Toronto, Canada',
                'city_name' => 'Rome',
                'guide_id' => 'guide-7',
                'rating' => 5,
                'date' => 'September 2026',
                'title' => 'Archaeological clarity at 9:00 in the morning',
                'comment' => 'Giulia connected tiny masonry clues in the Roman Forum to daily life in the first century. No umbrella flags, no rushed script—just thoughtful conversation.',
            ],
        ];
    }

    private static function guide(
        string $id,
        string $name,
        string $cityName,
        array $languages,
        float $rating,
        int $reviewCount,
        int $pricePerHour,
        bool $verified,
        bool $adminVerified,
        string $bio,
    ): array {
        $number = substr($id, strlen('guide-'));

        return [
            'id' => $id,
            'name' => $name,
            'city_name' => $cityName,
            'languages' => $languages,
            'rating' => $rating,
            'review_count' => $reviewCount,
            'price_per_hour' => $pricePerHour,
            'verified' => $verified,
            'admin_verified' => $adminVerified,
            'bio' => $bio,
            'avatar_url' => "https://picsum.photos/seed/ctg-g{$number}/320/320",
            'cover_url' => "https://picsum.photos/seed/ctg-gc{$number}/960/640",
        ];
    }
}
