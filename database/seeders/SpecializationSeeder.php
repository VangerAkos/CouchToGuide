<?php
 
namespace Database\Seeders;
 
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
 
class SpecializationSeeder extends Seeder
{
    public function run(): void
    {
        $specializations = [
            'History & Culture'  => 'Walking tours of historic sites, museums and old towns.',
            'Food & Drink'       => 'Local cuisine, markets, street food and tastings.',
            'Nature & Hiking'    => 'Guided hikes, national parks and scenic viewpoints.',
            'Art & Architecture' => 'Galleries, street art and notable buildings.',
            'Nightlife'          => 'Bars, clubs and live music in the evening.',
            'Adventure Sports'   => 'Rafting, climbing, cycling and other active trips.',
            'Religious Heritage' => 'Churches, monasteries, mosques and synagogues.',
            'Family Friendly'    => 'Tours designed for children and mixed-age groups.',
            'Photography'        => 'Tours focused on the best photo spots and timing.',
            'Wine & Rakija'      => null, // description is nullable, so test a null one
        ];
 
        foreach ($specializations as $name => $description) {
            DB::table('specializations')->updateOrInsert(
                ['name' => $name],
                [
                    'description' => $description,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]
            );
        }
    }
}
 