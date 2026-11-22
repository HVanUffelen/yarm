<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class FormatsSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Format1 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'MODS',
            'enabled' => 'true',
            'order' => 'A160',
        ]);
        $Format2 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Text (CSV)',
            'enabled' => 'false',
            'order' => 'B105',
        ]);
        $Format3 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'BIBTEX',
            'enabled' => 'true',
            'order' => 'A010',
        ]);
        $Format4 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'ENDNOTE',
            'enabled' => 'true',
            'order' => 'A040',
        ]);
        $Format5 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Endnote XML',
            'enabled' => 'true',
            'order' => 'A045',
        ]);
        $Format6 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Pubmed Medline',
            'enabled' => 'false',
            'order' => 'A060',
        ]);
        $Format7 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Pubmed XML',
            'enabled' => 'false',
            'order' => 'A065',
        ]);
        $Format8 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'RIS',
            'enabled' => 'true',
            'order' => 'A080',
        ]);
        $Format9 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'ISI',
            'enabled' => 'true',
            'order' => 'A050',
        ]);
        $Format10 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'CSA',
            'enabled' => 'false',
            'order' => 'A030',
        ]);
        $Format11 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Copac',
            'enabled' => 'false',
            'order' => 'A020',
        ]);
        $Format12 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'SRW_MODS XML',
            'enabled' => 'false',
            'order' => 'B195',
        ]);
        $Format13 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'ODF XML',
            'enabled' => 'false',
            'order' => 'B180',
        ]);
        $Format14 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Atom XML',
            'enabled' => 'false',
            'order' => 'B140',
        ]);
        $Format15 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'HTML',
            'enabled' => 'true',
            'order' => 'C010',
        ]);
        $Format16 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'RTF',
            'enabled' => 'false',
            'order' => 'C020',
        ]);
        $Format17 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'PDF',
            'enabled' => 'true',
            'order' => 'C030',
        ]);
        $Format18 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'LaTeX',
            'enabled' => 'false',
            'order' => 'C040',
        ]);
        $Format19 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Markdown',
            'enabled' => 'false',
            'order' => 'C050',
        ]);
        $Format20 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'ASCII',
            'enabled' => 'false',
            'order' => 'C060',
        ]);
        $Format21 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'RefWorks',
            'enabled' => 'false',
            'order' => 'A070',
        ]);
        $Format22 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'SciFinder',
            'enabled' => 'false',
            'order' => 'A090',
        ]);
        $Format23 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'WORD',
            'enabled' => 'true',
            'order' => 'B200',
        ]);
        $Format24 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'LaTeX .bbl',
            'enabled' => 'false',
            'order' => 'C045',
        ]);
        $Format25 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'Text (Tab-Delimited)',
            'enabled' => 'false',
            'order' => 'A100',
        ]);
        $Format26 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'CrossRef XML',
            'enabled' => 'false',
            'order' => 'A150',
        ]);
        $Format27 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'OAI_DC XML',
            'enabled' => 'false',
            'order' => 'B170',
        ]);
        $Format28 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'SRW_DC XML',
            'enabled' => 'false',
            'order' => 'B190',
        ]);
        $Format29 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'ADS',
            'enabled' => 'false',
            'order' => 'B005',
        ]);
        $Format30 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'arXiv XML',
            'enabled' => 'false',
            'order' => 'A130',
        ]);
        $Format31 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'XML',
            'enabled' => 'false',
            'order' => '',
        ]);
        $Format32 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'MARC',
            'enabled' => 'false',
            'order' => '',
        ]);
        $Format33 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'CSV',
            'enabled' => 'false',
            'order' => 'A160',
        ]);
        $Format23 = $this->firstOrCreate(Yarm\Yarm\Models\Format::class, [
            'name' => 'ODT',
            'enabled' => 'true',
            'order' => '',
        ]);
    }
}
