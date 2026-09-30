<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class LanguagesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Language1 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Afrikaans', 'code' => 'afr', 'enabled' => 'false']);
        $Language2 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Albanian', 'code' => 'alb', 'enabled' => 'false']);
        $Language3 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'All', 'code' => '', 'enabled' => 'false']);
        $Language4 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Arabic', 'code' => 'ara', 'enabled' => 'false']);
        $Language5 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Armenian', 'code' => 'arm', 'enabled' => 'false']);
        $Language6 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Assamese', 'code' => 'asm', 'enabled' => 'false']);
        $Language7 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Azeri', 'code' => 'aze', 'enabled' => 'false']);
        $Language8 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Basque', 'code' => 'baq', 'enabled' => 'false']);
        $Language9 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Belarussian', 'code' => 'bel', 'enabled' => 'false']);
        $Language10 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Bengali', 'code' => 'ben', 'enabled' => 'false']);
        $Language11 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Bosnian', 'code' => 'bos', 'enabled' => 'false']);
        $Language11b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Breton', 'code' => 'bre', 'enabled' => 'false']);
        $Language12 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Bulgarian', 'code' => 'bul', 'enabled' => 'false']);
        $Language13 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Catalan', 'code' => 'cat', 'enabled' => 'false']);
        $Language14 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Chinese', 'code' => 'chi', 'enabled' => 'false']);
        $Language14b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Coptic', 'code' => 'cop', 'enabled' => 'false']);
        $Language15 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Croatian', 'code' => 'hrv', 'enabled' => 'false']);
        $Language16 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Czech', 'code' => 'cze', 'enabled' => 'true']);
        $Language17 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Danish', 'code' => 'dan', 'enabled' => 'false']);
        $Language18 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Dutch', 'code' => 'dut', 'enabled' => 'true']);
        $Language18b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Dutch (Suriname)', 'code' => 'dut', 'enabled' => 'false']);
        $Language19 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'English', 'code' => 'eng', 'enabled' => 'true']);
        $Language20 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Esperanto', 'code' => 'epo', 'enabled' => 'false']);
        $Language21 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Estonian', 'code' => 'est', 'enabled' => 'false']);
        $Language22 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Farsi', 'code' => 'fas', 'enabled' => 'false']);
        $Language23 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Finnish', 'code' => 'fin', 'enabled' => 'false']);
        $Language24 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'French', 'code' => 'fre', 'enabled' => 'true']);
        $Language25 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Frisian', 'code' => 'fry', 'enabled' => 'false']);
        $Language26 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Galician', 'code' => 'glg', 'enabled' => 'false']);
        $Language27 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Georgian', 'code' => 'geo', 'enabled' => 'false']);
        $Language28 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'German', 'code' => 'ger', 'enabled' => 'true']);
        $Language29 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Greek', 'code' => 'gre', 'enabled' => 'false']);
        $Language29b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Gothic', 'code' => 'got', 'enabled' => 'false']);
        $Language30 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Hebrew', 'code' => 'heb', 'enabled' => 'false']);
        $Language31 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Hindi', 'code' => 'hin', 'enabled' => 'false']);
        $Language32 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Hungarian', 'code' => 'hun', 'enabled' => 'true']);
        $Language33 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Icelandic', 'code' => 'isl', 'enabled' => 'false']);
        $Language33b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Igbo', 'code' => 'ibo', 'enabled' => 'false']);
        $Language34 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Indian', 'code' => 'cai', 'enabled' => 'false']);
        $Language35 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Indonesian', 'code' => 'ind', 'enabled' => 'false']);
        $Language36 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Irish', 'code' => 'gle', 'enabled' => 'false']);
        $Language37 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Italian', 'code' => 'ita', 'enabled' => 'true']);
        $Language38 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Japanese', 'code' => 'jpn', 'enabled' => 'false']);
        $Language39 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Korean', 'code' => 'kor', 'enabled' => 'false']);
        $Language40 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Kurdish', 'code' => 'kur', 'enabled' => 'false']);
        $Language41 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Latin', 'code' => 'lat', 'enabled' => 'false']);
        $Language42 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Latvian', 'code' => 'lav', 'enabled' => 'false']);
        $Language43 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Lithuanian', 'code' => 'lit', 'enabled' => 'false']);
        $Language44 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Macedonian', 'code' => 'mac', 'enabled' => 'false']);
        $Language45 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Malay', 'code' => 'msa', 'enabled' => 'false']);
        $Language46 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Marathi', 'code' => 'mar', 'enabled' => 'false']);
        $Language47 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Middle Dutch', 'code' => 'dum', 'enabled' => 'false']);
        $Language48 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Norwegian', 'code' => 'nor', 'enabled' => 'false']);
        $Language49 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Papiamento (Aruba)', 'code' => 'pap', 'enabled' => 'false']);
        $Language49b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Papiamentu (Curaçao/Bonaire)', 'code' => 'pap', 'enabled' => 'false']);
        $Language50 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Persian', 'code' => 'per', 'enabled' => 'false']);
        $Language51 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Polish', 'code' => 'pol', 'enabled' => 'true']);
        $Language52 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Portuguese', 'code' => 'por', 'enabled' => 'false']);
        $Language53 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Romanian', 'code' => 'rum', 'enabled' => 'true']);
        $Language54 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Russian', 'code' => 'rus', 'enabled' => 'false']);
        $Language55 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Serbian', 'code' => 'srp', 'enabled' => 'true']);
        $Language55b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Syriac', 'code' => 'syr', 'enabled' => 'false']);
        $Language56 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Slovak', 'code' => 'slo', 'enabled' => 'true']);
        $Language57 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Slovenian', 'code' => 'slv', 'enabled' => 'false']);
        $Language58 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Spanish', 'code' => 'spa', 'enabled' => 'true']);
        $Language59 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Swedish', 'code' => 'swe', 'enabled' => 'true']);
        $Language60 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Turkish', 'code' => 'tur', 'enabled' => 'false']);
        $Language61 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Ukrainian', 'code' => 'ukr', 'enabled' => 'false']);
        $Language62 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Urdu', 'code' => 'urd', 'enabled' => 'false']);
        $Language63 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Vietnamese', 'code' => 'vie', 'enabled' => 'false']);
        $Language64 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Volapk', 'code' => 'vol', 'enabled' => 'false']);
        $Language65 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Welsh', 'code' => 'wel', 'enabled' => 'false']);
        $Language66 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Yiddish', 'code' => 'yid', 'enabled' => 'false']);
        $Language67 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Serbo-Croatian', 'code' => 'hbs', 'enabled' => 'false']);
        $Language68 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Greek (ancient)', 'code' => 'grc', 'enabled' => 'false']);
        $Language69 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Kashubian ', 'code' => 'csb', 'enabled' => 'false']);
        $Language70 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Hausa', 'code' => 'hau', 'enabled' => 'false']);
        $Language70b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Old Church Slavonic', 'code' => 'chu', 'enabled' => 'false']);
        $Language71 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Sanskrit', 'code' => 'san', 'enabled' => 'false']);
        $Language72 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Ottoman', 'code' => 'ota', 'enabled' => 'false']);
        $Language73 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Tibetan', 'code' => 'tib', 'enabled' => 'false']);
        $Language74 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'French (old)', 'code' => 'fro', 'enabled' => 'false']);
        $Language75 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'German (Althochdeutsch)', 'code' => 'goh', 'enabled' => 'false']);
        $Language76 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'German (Mittelhochdeutsch)', 'code' => 'gmh', 'enabled' => 'false']);
        $Language77 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Amharic', 'code' => 'amh', 'enabled' => 'false']);
        $Language78 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Berber', 'code' => 'ber', 'enabled' => 'false']);
        $Language79 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Faroese', 'code' => 'fao', 'enabled' => 'false']);
        $Language80 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Friulian', 'code' => 'fur', 'enabled' => 'false']);
        $Language81 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Gaelic', 'code' => 'gla', 'enabled' => 'false']);
        $Language83 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Twi', 'code' => 'twi', 'enabled' => 'false']);
        $Language84 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Gujarati', 'code' => 'guj', 'enabled' => 'false']);
        $Language85 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Akan', 'code' => 'aka', 'enabled' => 'false']);
        $Language86 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Inari Sami', 'code' => 'smn', 'enabled' => 'false']);
        $Language87 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Ladino', 'code' => 'lad', 'enabled' => 'false']);
        $Language88 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Luxembourgish', 'code' => 'ltz', 'enabled' => 'false']);
        $Language89 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Malayalam', 'code' => 'mal', 'enabled' => 'false']);
        $Language90 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Maori', 'code' => 'mao', 'enabled' => 'false']);
        $Language91 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Mongolian', 'code' => 'mon', 'enabled' => 'false']);
        $Language92 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Nepali', 'code' => 'nep', 'enabled' => 'false']);
        $Language93 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Northern Sotho', 'code' => 'nso', 'enabled' => 'false']);
        $Language94 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Oriya', 'code' => 'ori', 'enabled' => 'false']);
        $Language95 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Uzbek', 'code' => 'uzb', 'enabled' => 'false']);
        $Language97 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Fulah', 'code' => 'ful', 'enabled' => 'false']);
        $Language98 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Punjabi', 'code' => 'pan', 'enabled' => 'false']);
        $Language99 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Romany', 'code' => 'rom', 'enabled' => 'false']);
        $Language100 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Scots', 'code' => 'sco', 'enabled' => 'false']);
        $Language101 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Sinhalese', 'code' => 'sin', 'enabled' => 'false']);
        $Language102 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Somali', 'code' => 'som', 'enabled' => 'false']);
        $Language103 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Tamil', 'code' => 'tam', 'enabled' => 'false']);
        $Language105 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Swati', 'code' => 'ssw', 'enabled' => 'false']);
        $Language106 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Telegu', 'code' => 'tel', 'enabled' => 'false']);
        $Language106b = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Temne', 'code' => 'tem', 'enabled' => 'false']);
        $Language107 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Thai', 'code' => 'tha', 'enabled' => 'false']);
        $Language108 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Tigrinya', 'code' => 'tir', 'enabled' => 'false']);
        $Language109 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Tsonga', 'code' => 'tso', 'enabled' => 'false']);
        $Language110 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Tswana', 'code' => 'tsn', 'enabled' => 'false']);
        $Language111 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Venda', 'code' => 'ven', 'enabled' => 'false']);
        $Language113 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Xhosa', 'code' => 'xho', 'enabled' => 'false']);
        $Language114 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Zulu', 'code' => 'zul', 'enabled' => 'false']);
        $Language115 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Ndebele south', 'code' => 'nbl', 'enabled' => 'false']);
        $Language116 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Sotho', 'code' => 'sot', 'enabled' => 'false']);
        $Language117 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Sranan Tongo', 'code' => 'srn', 'enabled' => 'false']);
        $Language118 = $this->firstOrCreate(Yarm\Yarm\Models\Language::class, ['name' => 'Swiss german', 'code' => 'gsw', 'enabled' => 'false']);
    }
}
