<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class LicensesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $License1 = Yarm\Yarm\Models\License::create([
            'name' => 'All rights reserved',
            'link' => 'All rights reserved',
            'enabled' => 'true'
        ]);
        $License2 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by/2.0/at/',
            'enabled' => 'false'
        ]);
        $License3 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc/2.0/at/',
            'enabled' => 'false'
        ]);
        $License4 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-ND 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/2.0/at/',
            'enabled' => 'false'
        ]);
        $License5 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-SA 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/2.0/at/',
            'enabled' => 'false'
        ]);
        $License6 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-ND 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nd/2.0/at/',
            'enabled' => 'false'
        ]);
        $License7 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-SA 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-sa/2.0/at/',
            'enabled' => 'false'
        ]);
        $License8 = Yarm\Yarm\Models\License::create([
            'name' => 'GNU-License',
            'link' => '',
            'enabled' => 'false'
        ]);
        $License9 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by/3.0/at/',
            'enabled' => 'false'
        ]);
        $License10 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc/3.0/at/',
            'enabled' => 'false'
        ]);
        $License11 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-ND 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/3.0/at/',
            'enabled' => 'false'
        ]);
        $License12 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-SA 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/3.0/at/',
            'enabled' => 'false'
        ]);
        $License13 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-ND 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nd/3.0/at/',
            'enabled' => 'false'
        ]);
        $License14 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-SA 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-sa/3.0/at/',
            'enabled' => 'false'
        ]);
        $License15 = Yarm\Yarm\Models\License::create([
            'name' => 'Public Domain Mark 1.0',
            'link' => 'http://creativecommons.org/publicdomain/mark/1.0/',
            'enabled' => 'false'
        ]);
        $License16 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY 4.0',
            'link' => 'http://creativecommons.org/licenses/by/4.0/',
            'enabled' => 'true'
        ]);
        $License17 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nc/4.0/',
            'enabled' => 'false'
        ]);
        $License18 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-ND 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/4.0/',
            'enabled' => 'false'
        ]);
        $License19 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-SA 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/4.0/',
            'enabled' => 'false'
        ]);
        $License20 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-ND 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nd/4.0/',
            'enabled' => 'false'
        ]);
        $License21 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-SA 4.0',
            'link' => 'http://creativecommons.org/licenses/by-sa/4.0/',
            'enabled' => 'false'
        ]);
        $License22 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by/2.0/',
            'enabled' => 'false'
        ]);
        $License23 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-SA 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-sa/2.0/',
            'enabled' => 'false'
        ]);
        $License24 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nc/2.0/',
            'enabled' => 'false'
        ]);
        $License25 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-ND 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nd/2.0/',
            'enabled' => 'false'
        ]);
        $License26 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-SA 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/2.0/',
            'enabled' => 'false'
        ]);
        $License27 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-ND 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/2.0/',
            'enabled' => 'false'
        ]);
        $License28 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by/3.0/',
            'enabled' => 'false'
        ]);
        $License29 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-SA 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-sa/3.0/',
            'enabled' => 'false'
        ]);
        $License30 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nc/3.0/',
            'enabled' => 'false'
        ]);
        $License31 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-ND 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nd/3.0/',
            'enabled' => 'false'
        ]);
        $License32 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-SA 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/3.0/',
            'enabled' => 'false'
        ]);
        $License33 = Yarm\Yarm\Models\License::create([
            'name' => 'CC BY-NC-ND 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/3.0/',
            'enabled' => 'false'
        ]);
    }
}
