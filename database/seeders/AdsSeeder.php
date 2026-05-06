<?php

namespace Database\Seeders;

use App\Models\Ads;
use Illuminate\Database\Seeder;

class AdsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $titles = [
            'desktop-top',
            'desktop-bottom',
            'mobile-top',
            'mobile-bottom',
            'book1',
            'book2',
            'book3'
        ];
        foreach ($titles as $title) {
            Ads::create([
                'title' => $title
            ]);
        }

    }
}
