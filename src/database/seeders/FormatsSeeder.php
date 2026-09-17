<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class FormatsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Format1 = Yarm\Yarm\Models\Format::create([
            'name' => 'MODS',
            'enabled' => 'true',
            'order' => 'A160',
        ]);
        $Format2 = Yarm\Yarm\Models\Format::create([
            'name' => 'Text (CSV)',
            'enabled' => 'false',
            'order' => 'B105',
        ]);
        $Format3 = Yarm\Yarm\Models\Format::create([
            'name' => 'BIBTEX',
            'enabled' => 'true',
            'order' => 'A010',
        ]);
        $Format4 = Yarm\Yarm\Models\Format::create([
            'name' => 'ENDNOTE',
            'enabled' => 'true',
            'order' => 'A040',
        ]);
        $Format5 = Yarm\Yarm\Models\Format::create([
            'name' => 'Endnote XML',
            'enabled' => 'true',
            'order' => 'A045',
        ]);
        $Format6 = Yarm\Yarm\Models\Format::create([
            'name' => 'Pubmed Medline',
            'enabled' => 'false',
            'order' => 'A060',
        ]);
        $Format7 = Yarm\Yarm\Models\Format::create([
            'name' => 'Pubmed XML',
            'enabled' => 'false',
            'order' => 'A065',
        ]);
        $Format8 = Yarm\Yarm\Models\Format::create([
            'name' => 'RIS',
            'enabled' => 'true',
            'order' => 'A080',
        ]);
        $Format9 = Yarm\Yarm\Models\Format::create([
            'name' => 'ISI',
            'enabled' => 'true',
            'order' => 'A050',
        ]);
        $Format10 = Yarm\Yarm\Models\Format::create([
            'name' => 'CSA',
            'enabled' => 'false',
            'order' => 'A030',
        ]);
        $Format11 = Yarm\Yarm\Models\Format::create([
            'name' => 'Copac',
            'enabled' => 'false',
            'order' => 'A020',
        ]);
        $Format12 = Yarm\Yarm\Models\Format::create([
            'name' => 'SRW_MODS XML',
            'enabled' => 'false',
            'order' => 'B195',
        ]);
        $Format13 = Yarm\Yarm\Models\Format::create([
            'name' => 'ODF XML',
            'enabled' => 'false',
            'order' => 'B180',
        ]);
        $Format14 = Yarm\Yarm\Models\Format::create([
            'name' => 'Atom XML',
            'enabled' => 'false',
            'order' => 'B140',
        ]);
        $Format15 = Yarm\Yarm\Models\Format::create([
            'name' => 'HTML',
            'enabled' => 'true',
            'order' => 'C010',
        ]);
        $Format16 = Yarm\Yarm\Models\Format::create([
            'name' => 'RTF',
            'enabled' => 'false',
            'order' => 'C020',
        ]);
        $Format17 = Yarm\Yarm\Models\Format::create([
            'name' => 'PDF',
            'enabled' => 'true',
            'order' => 'C030',
        ]);
        $Format18 = Yarm\Yarm\Models\Format::create([
            'name' => 'LaTeX',
            'enabled' => 'false',
            'order' => 'C040',
        ]);
        $Format19 = Yarm\Yarm\Models\Format::create([
            'name' => 'Markdown',
            'enabled' => 'false',
            'order' => 'C050',
        ]);
        $Format20 = Yarm\Yarm\Models\Format::create([
            'name' => 'ASCII',
            'enabled' => 'false',
            'order' => 'C060',
        ]);
        $Format21 = Yarm\Yarm\Models\Format::create([
            'name' => 'RefWorks',
            'enabled' => 'false',
            'order' => 'A070',
        ]);
        $Format22 = Yarm\Yarm\Models\Format::create([
            'name' => 'SciFinder',
            'enabled' => 'false',
            'order' => 'A090',
        ]);
        $Format23 = Yarm\Yarm\Models\Format::create([
            'name' => 'WORD',
            'enabled' => 'true',
            'order' => 'B200',
        ]);
        $Format24 = Yarm\Yarm\Models\Format::create([
            'name' => 'LaTeX .bbl',
            'enabled' => 'false',
            'order' => 'C045',
        ]);
        $Format25 = Yarm\Yarm\Models\Format::create([
            'name' => 'Text (Tab-Delimited)',
            'enabled' => 'false',
            'order' => 'A100',
        ]);
        $Format26 = Yarm\Yarm\Models\Format::create([
            'name' => 'CrossRef XML',
            'enabled' => 'false',
            'order' => 'A150',
        ]);
        $Format27 = Yarm\Yarm\Models\Format::create([
            'name' => 'OAI_DC XML',
            'enabled' => 'false',
            'order' => 'B170',
        ]);
        $Format28 = Yarm\Yarm\Models\Format::create([
            'name' => 'SRW_DC XML',
            'enabled' => 'false',
            'order' => 'B190',
        ]);
        $Format29 = Yarm\Yarm\Models\Format::create([
            'name' => 'ADS',
            'enabled' => 'false',
            'order' => 'B005',
        ]);
        $Format30 = Yarm\Yarm\Models\Format::create([
            'name' => 'arXiv XML',
            'enabled' => 'false',
            'order' => 'A130',
        ]);
        $Format31 = Yarm\Yarm\Models\Format::create([
            'name' => 'XML',
            'enabled' => 'false',
            'order' => '',
        ]);
        $Format32 = Yarm\Yarm\Models\Format::create([
            'name' => 'MARC',
            'enabled' => 'false',
            'order' => '',
        ]);
        $Format33 = Yarm\Yarm\Models\Format::create([
            'name' => 'CSV',
            'enabled' => 'false',
            'order' => 'A160',
        ]);
        $Format23 = Yarm\Yarm\Models\Format::create([
            'name' => 'ODT',
            'enabled' => 'true',
            'order' => '',
        ]);
    }
}
