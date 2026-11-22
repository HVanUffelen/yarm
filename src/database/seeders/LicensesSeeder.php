<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class LicensesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $License1 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'All rights reserved',
            'link' => 'All rights reserved',
            'enabled' => 'true'
        ]);
        $License2 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by/2.0/at/',
            'enabled' => 'false'
        ]);
        $License3 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc/2.0/at/',
            'enabled' => 'false'
        ]);
        $License4 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-ND 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/2.0/at/',
            'enabled' => 'false'
        ]);
        $License5 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-SA 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/2.0/at/',
            'enabled' => 'false'
        ]);
        $License6 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-ND 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nd/2.0/at/',
            'enabled' => 'false'
        ]);
        $License7 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-SA 2.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-sa/2.0/at/',
            'enabled' => 'false'
        ]);
        $License8 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'GNU-License',
            'link' => '',
            'enabled' => 'false'
        ]);
        $License9 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by/3.0/at/',
            'enabled' => 'false'
        ]);
        $License10 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc/3.0/at/',
            'enabled' => 'false'
        ]);
        $License11 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-ND 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/3.0/at/',
            'enabled' => 'false'
        ]);
        $License12 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-SA 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/3.0/at/',
            'enabled' => 'false'
        ]);
        $License13 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-ND 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-nd/3.0/at/',
            'enabled' => 'false'
        ]);
        $License14 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-SA 3.0 AT',
            'link' => 'http://creativecommons.org/licenses/by-sa/3.0/at/',
            'enabled' => 'false'
        ]);
        $License15 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'Public Domain Mark 1.0',
            'link' => 'http://creativecommons.org/publicdomain/mark/1.0/',
            'enabled' => 'false'
        ]);
        $License16 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY 4.0',
            'link' => 'http://creativecommons.org/licenses/by/4.0/',
            'enabled' => 'true'
        ]);
        $License17 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nc/4.0/',
            'enabled' => 'false'
        ]);
        $License18 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-ND 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/4.0/',
            'enabled' => 'false'
        ]);
        $License19 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-SA 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/4.0/',
            'enabled' => 'false'
        ]);
        $License20 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-ND 4.0',
            'link' => 'http://creativecommons.org/licenses/by-nd/4.0/',
            'enabled' => 'false'
        ]);
        $License21 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-SA 4.0',
            'link' => 'http://creativecommons.org/licenses/by-sa/4.0/',
            'enabled' => 'false'
        ]);
        $License22 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by/2.0/',
            'enabled' => 'false'
        ]);
        $License23 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-SA 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-sa/2.0/',
            'enabled' => 'false'
        ]);
        $License24 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nc/2.0/',
            'enabled' => 'false'
        ]);
        $License25 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-ND 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nd/2.0/',
            'enabled' => 'false'
        ]);
        $License26 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-SA 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/2.0/',
            'enabled' => 'false'
        ]);
        $License27 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-ND 2.0 Generic',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/2.0/',
            'enabled' => 'false'
        ]);
        $License28 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by/3.0/',
            'enabled' => 'false'
        ]);
        $License29 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-SA 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-sa/3.0/',
            'enabled' => 'false'
        ]);
        $License30 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nc/3.0/',
            'enabled' => 'false'
        ]);
        $License31 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-ND 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nd/3.0/',
            'enabled' => 'false'
        ]);
        $License32 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-SA 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nc-sa/3.0/',
            'enabled' => 'false'
        ]);
        $License33 = $this->firstOrCreate(Yarm\Yarm\Models\License::class, [
            'name' => 'CC BY-NC-ND 3.0 Unported',
            'link' => 'http://creativecommons.org/licenses/by-nc-nd/3.0/',
            'enabled' => 'false'
        ]);
    }
}
