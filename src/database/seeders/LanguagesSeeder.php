<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class LanguagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Language1 = Yarm\Yarm\Models\Language::create(['name' => 'Afrikaans', 'code' => 'afr', 'enabled' => 'false']);
        $Language2 = Yarm\Yarm\Models\Language::create(['name' => 'Albanian', 'code' => 'alb', 'enabled' => 'false']);
        $Language3 = Yarm\Yarm\Models\Language::create(['name' => 'All', 'code' => '', 'enabled' => 'false']);
        $Language4 = Yarm\Yarm\Models\Language::create(['name' => 'Arabic', 'code' => 'ara', 'enabled' => 'false']);
        $Language5 = Yarm\Yarm\Models\Language::create(['name' => 'Armenian', 'code' => 'arm', 'enabled' => 'false']);
        $Language6 = Yarm\Yarm\Models\Language::create(['name' => 'Assamese', 'code' => 'asm', 'enabled' => 'false']);
        $Language7 = Yarm\Yarm\Models\Language::create(['name' => 'Azeri', 'code' => 'aze', 'enabled' => 'false']);
        $Language8 = Yarm\Yarm\Models\Language::create(['name' => 'Basque', 'code' => 'baq', 'enabled' => 'false']);
        $Language9 = Yarm\Yarm\Models\Language::create(['name' => 'Belorussian', 'code' => 'bel', 'enabled' => 'false']);
        $Language10 = Yarm\Yarm\Models\Language::create(['name' => 'Bengali', 'code' => 'ben', 'enabled' => 'false']);
        $Language11 = Yarm\Yarm\Models\Language::create(['name' => 'Bosnian', 'code' => 'bos', 'enabled' => 'false']);
        $Language11b = Yarm\Yarm\Models\Language::create(['name' => 'Breton', 'code' => 'bre', 'enabled' => 'false']);
        $Language12 = Yarm\Yarm\Models\Language::create(['name' => 'Bulgarian', 'code' => 'bul', 'enabled' => 'false']);
        $Language13 = Yarm\Yarm\Models\Language::create(['name' => 'Catalan', 'code' => 'cat', 'enabled' => 'false']);
        $Language14 = Yarm\Yarm\Models\Language::create(['name' => 'Chinese', 'code' => 'chi', 'enabled' => 'false']);
        $Language14b = Yarm\Yarm\Models\Language::create(['name' => 'Coptic', 'code' => 'cop', 'enabled' => 'false']);
        $Language15 = Yarm\Yarm\Models\Language::create(['name' => 'Croatian', 'code' => 'hrv', 'enabled' => 'false']);
        $Language16 = Yarm\Yarm\Models\Language::create(['name' => 'Czech', 'code' => 'cze', 'enabled' => 'true']);
        $Language17 = Yarm\Yarm\Models\Language::create(['name' => 'Danish', 'code' => 'dan', 'enabled' => 'false']);
        $Language18 = Yarm\Yarm\Models\Language::create(['name' => 'Dutch', 'code' => 'dut', 'enabled' => 'true']);
        $Language19 = Yarm\Yarm\Models\Language::create(['name' => 'English', 'code' => 'eng', 'enabled' => 'true']);
        $Language20 = Yarm\Yarm\Models\Language::create(['name' => 'Esperanto', 'code' => 'epo', 'enabled' => 'false']);
        $Language21 = Yarm\Yarm\Models\Language::create(['name' => 'Estonian', 'code' => 'est', 'enabled' => 'false']);
        $Language22 = Yarm\Yarm\Models\Language::create(['name' => 'Farsi', 'code' => 'fas', 'enabled' => 'false']);
        $Language23 = Yarm\Yarm\Models\Language::create(['name' => 'Finnish', 'code' => 'fin', 'enabled' => 'false']);
        $Language24 = Yarm\Yarm\Models\Language::create(['name' => 'French', 'code' => 'fre', 'enabled' => 'true']);
        $Language25 = Yarm\Yarm\Models\Language::create(['name' => 'Frisian', 'code' => 'fry', 'enabled' => 'false']);
        $Language26 = Yarm\Yarm\Models\Language::create(['name' => 'Galician', 'code' => 'glg', 'enabled' => 'false']);
        $Language27 = Yarm\Yarm\Models\Language::create(['name' => 'Georgian', 'code' => 'geo', 'enabled' => 'false']);
        $Language28 = Yarm\Yarm\Models\Language::create(['name' => 'German', 'code' => 'ger', 'enabled' => 'true']);
        $Language29 = Yarm\Yarm\Models\Language::create(['name' => 'Greek', 'code' => 'gre', 'enabled' => 'false']);
        $Language29b = Yarm\Yarm\Models\Language::create(['name' => 'Gothic', 'code' => 'got', 'enabled' => 'false']);
        $Language30 = Yarm\Yarm\Models\Language::create(['name' => 'Hebrew', 'code' => 'heb', 'enabled' => 'false']);
        $Language31 = Yarm\Yarm\Models\Language::create(['name' => 'Hindi', 'code' => 'hin', 'enabled' => 'false']);
        $Language32 = Yarm\Yarm\Models\Language::create(['name' => 'Hungarian', 'code' => 'hun', 'enabled' => 'true']);
        $Language33 = Yarm\Yarm\Models\Language::create(['name' => 'Icelandic', 'code' => 'isl', 'enabled' => 'false']);
        $Language33b = Yarm\Yarm\Models\Language::create(['name' => 'Igbo', 'code' => 'ibo', 'enabled' => 'false']);
        $Language34 = Yarm\Yarm\Models\Language::create(['name' => 'Indian', 'code' => 'cai', 'enabled' => 'false']);
        $Language35 = Yarm\Yarm\Models\Language::create(['name' => 'Indonesian', 'code' => 'ind', 'enabled' => 'false']);
        $Language36 = Yarm\Yarm\Models\Language::create(['name' => 'Irish', 'code' => 'gle', 'enabled' => 'false']);
        $Language37 = Yarm\Yarm\Models\Language::create(['name' => 'Italian', 'code' => 'ita', 'enabled' => 'true']);
        $Language38 = Yarm\Yarm\Models\Language::create(['name' => 'Japanese', 'code' => 'jpn', 'enabled' => 'false']);
        $Language39 = Yarm\Yarm\Models\Language::create(['name' => 'Korean', 'code' => 'kor', 'enabled' => 'false']);
        $Language40 = Yarm\Yarm\Models\Language::create(['name' => 'Kurdish', 'code' => 'kur', 'enabled' => 'false']);
        $Language41 = Yarm\Yarm\Models\Language::create(['name' => 'Latin', 'code' => 'lat', 'enabled' => 'false']);
        $Language42 = Yarm\Yarm\Models\Language::create(['name' => 'Latvian', 'code' => 'lav', 'enabled' => 'false']);
        $Language43 = Yarm\Yarm\Models\Language::create(['name' => 'Lithuanian', 'code' => 'lit', 'enabled' => 'false']);
        $Language44 = Yarm\Yarm\Models\Language::create(['name' => 'Macedonian', 'code' => 'mac', 'enabled' => 'false']);
        $Language45 = Yarm\Yarm\Models\Language::create(['name' => 'Malay', 'code' => 'msa', 'enabled' => 'false']);
        $Language46 = Yarm\Yarm\Models\Language::create(['name' => 'Marathi', 'code' => 'mar', 'enabled' => 'false']);
        $Language47 = Yarm\Yarm\Models\Language::create(['name' => 'Middle Dutch', 'code' => 'dum', 'enabled' => 'false']);
        $Language48 = Yarm\Yarm\Models\Language::create(['name' => 'Norwegian', 'code' => 'nor', 'enabled' => 'false']);
        $Language49 = Yarm\Yarm\Models\Language::create(['name' => 'Papiamentu', 'code' => 'pap', 'enabled' => 'false']);
        $Language50 = Yarm\Yarm\Models\Language::create(['name' => 'Persian', 'code' => 'per', 'enabled' => 'false']);
        $Language51 = Yarm\Yarm\Models\Language::create(['name' => 'Polish', 'code' => 'pol', 'enabled' => 'true']);
        $Language52 = Yarm\Yarm\Models\Language::create(['name' => 'Portuguese', 'code' => 'por', 'enabled' => 'false']);
        $Language53 = Yarm\Yarm\Models\Language::create(['name' => 'Romanian', 'code' => 'rum', 'enabled' => 'true']);
        $Language54 = Yarm\Yarm\Models\Language::create(['name' => 'Russian', 'code' => 'rus', 'enabled' => 'false']);
        $Language55 = Yarm\Yarm\Models\Language::create(['name' => 'Serbian', 'code' => 'srp', 'enabled' => 'true']);
        $Language55b = Yarm\Yarm\Models\Language::create(['name' => 'Syriac', 'code' => 'syr', 'enabled' => 'false']);
        $Language56 = Yarm\Yarm\Models\Language::create(['name' => 'Slovak', 'code' => 'slo', 'enabled' => 'true']);
        $Language57 = Yarm\Yarm\Models\Language::create(['name' => 'Slovenian', 'code' => 'slv', 'enabled' => 'false']);
        $Language58 = Yarm\Yarm\Models\Language::create(['name' => 'Spanish', 'code' => 'spa', 'enabled' => 'true']);
        $Language59 = Yarm\Yarm\Models\Language::create(['name' => 'Swedish', 'code' => 'swe', 'enabled' => 'true']);
        $Language60 = Yarm\Yarm\Models\Language::create(['name' => 'Turkish', 'code' => 'tur', 'enabled' => 'false']);
        $Language61 = Yarm\Yarm\Models\Language::create(['name' => 'Ukrainian', 'code' => 'ukr', 'enabled' => 'false']);
        $Language62 = Yarm\Yarm\Models\Language::create(['name' => 'Urdu', 'code' => 'urd', 'enabled' => 'false']);
        $Language63 = Yarm\Yarm\Models\Language::create(['name' => 'Vietnamese', 'code' => 'vie', 'enabled' => 'false']);
        $Language64 = Yarm\Yarm\Models\Language::create(['name' => 'Volapk', 'code' => 'vol', 'enabled' => 'false']);
        $Language65 = Yarm\Yarm\Models\Language::create(['name' => 'Welsh', 'code' => 'wel', 'enabled' => 'false']);
        $Language66 = Yarm\Yarm\Models\Language::create(['name' => 'Yiddish', 'code' => 'yid', 'enabled' => 'false']);
        $Language67 = Yarm\Yarm\Models\Language::create(['name' => 'Serbocroatian', 'code' => 'srp', 'enabled' => 'false']);
        $Language68 = Yarm\Yarm\Models\Language::create(['name' => 'Greek (ancient)', 'code' => 'grc', 'enabled' => 'false']);
        $Language69 = Yarm\Yarm\Models\Language::create(['name' => 'Kashubian ', 'code' => 'csb', 'enabled' => 'false']);
        $Language70 = Yarm\Yarm\Models\Language::create(['name' => 'Hausa', 'code' => 'hau', 'enabled' => 'false']);
        $Language70b = Yarm\Yarm\Models\Language::create(['name' => 'Old Church Slavonic', 'code' => 'chu', 'enabled' => 'false']);
        $Language71 = Yarm\Yarm\Models\Language::create(['name' => 'Sanskrit', 'code' => 'san', 'enabled' => 'false']);
        $Language72 = Yarm\Yarm\Models\Language::create(['name' => 'Ottoman', 'code' => 'ota', 'enabled' => 'false']);
        $Language73 = Yarm\Yarm\Models\Language::create(['name' => 'Tibetan', 'code' => 'tib', 'enabled' => 'false']);
        $Language74 = Yarm\Yarm\Models\Language::create(['name' => 'French (old)', 'code' => 'fro', 'enabled' => 'false']);
        $Language75 = Yarm\Yarm\Models\Language::create(['name' => 'German (Althochdeutsch)', 'code' => 'goh', 'enabled' => 'false']);
        $Language76 = Yarm\Yarm\Models\Language::create(['name' => 'German (Mittelhochdeutsch)', 'code' => 'gmh', 'enabled' => 'false']);
        $Language77 = Yarm\Yarm\Models\Language::create(['name' => 'Amharic', 'code' => 'amh', 'enabled' => 'false']);
        $Language78 = Yarm\Yarm\Models\Language::create(['name' => 'Berber', 'code' => 'ber', 'enabled' => 'false']);
        $Language79 = Yarm\Yarm\Models\Language::create(['name' => 'Faroese', 'code' => 'fao', 'enabled' => 'false']);
        $Language80 = Yarm\Yarm\Models\Language::create(['name' => 'Friulian', 'code' => 'fur', 'enabled' => 'false']);
        $Language81 = Yarm\Yarm\Models\Language::create(['name' => 'Gaelic', 'code' => 'gla', 'enabled' => 'false']);
        $Language82 = Yarm\Yarm\Models\Language::create(['name' => 'Galician', 'code' => 'glg', 'enabled' => 'false']);
        $Language83 = Yarm\Yarm\Models\Language::create(['name' => 'Twi', 'code' => 'twi', 'enabled' => 'false']);
        $Language84 = Yarm\Yarm\Models\Language::create(['name' => 'Gujarati', 'code' => 'guj', 'enabled' => 'false']);
        $Language85 = Yarm\Yarm\Models\Language::create(['name' => 'Akan', 'code' => 'aka', 'enabled' => 'false']);
        $Language86 = Yarm\Yarm\Models\Language::create(['name' => 'Inari Sami', 'code' => 'smn', 'enabled' => 'false']);
        $Language87 = Yarm\Yarm\Models\Language::create(['name' => 'Ladino', 'code' => 'lad', 'enabled' => 'false']);
        $Language88 = Yarm\Yarm\Models\Language::create(['name' => 'Luxembourgish', 'code' => 'ltz', 'enabled' => 'false']);
        $Language89 = Yarm\Yarm\Models\Language::create(['name' => 'Malayalam', 'code' => 'mal', 'enabled' => 'false']);
        $Language90 = Yarm\Yarm\Models\Language::create(['name' => 'Maori', 'code' => 'mao', 'enabled' => 'false']);
        $Language91 = Yarm\Yarm\Models\Language::create(['name' => 'Mongolian', 'code' => 'mon', 'enabled' => 'false']);
        $Language92 = Yarm\Yarm\Models\Language::create(['name' => 'Nepali', 'code' => 'nep', 'enabled' => 'false']);
        $Language93 = Yarm\Yarm\Models\Language::create(['name' => 'Northern Sotho', 'code' => 'nso', 'enabled' => 'false']);
        $Language94 = Yarm\Yarm\Models\Language::create(['name' => 'Oriya', 'code' => 'ori', 'enabled' => 'false']);
        $Language95 = Yarm\Yarm\Models\Language::create(['name' => 'Uzbek', 'code' => 'uzb', 'enabled' => 'false']);
        if (!Yarm\Yarm\Models\Language::where('code', 'pap')->exists()) {
            $Language96 = Yarm\Yarm\Models\Language::create(['name' => 'Papiamentu', 'code' => 'pap', 'enabled' => 'false']);
        }
        $Language97 = Yarm\Yarm\Models\Language::create(['name' => 'Fulah', 'code' => 'ful', 'enabled' => 'false']);
        $Language98 = Yarm\Yarm\Models\Language::create(['name' => 'Punjabi', 'code' => 'pan', 'enabled' => 'false']);
        $Language99 = Yarm\Yarm\Models\Language::create(['name' => 'Romany', 'code' => 'rom', 'enabled' => 'false']);
        $Language100 = Yarm\Yarm\Models\Language::create(['name' => 'Scots', 'code' => 'sco', 'enabled' => 'false']);
        $Language101 = Yarm\Yarm\Models\Language::create(['name' => 'Sinhalese', 'code' => 'sin', 'enabled' => 'false']);
        $Language102 = Yarm\Yarm\Models\Language::create(['name' => 'Somali', 'code' => 'som', 'enabled' => 'false']);
        $Language103 = Yarm\Yarm\Models\Language::create(['name' => 'Tamil', 'code' => 'tam', 'enabled' => 'false']);
        $Language104 = Yarm\Yarm\Models\Language::create(['name' => 'Surinamese', 'code' => 'dut', 'enabled' => 'false']);
        $Language105 = Yarm\Yarm\Models\Language::create(['name' => 'Swati', 'code' => 'ssw', 'enabled' => 'false']);
        $Language106 = Yarm\Yarm\Models\Language::create(['name' => 'Telegu', 'code' => 'tel', 'enabled' => 'false']);
        $Language106b = Yarm\Yarm\Models\Language::create(['name' => 'Temne', 'code' => 'tem', 'enabled' => 'false']);
        $Language107 = Yarm\Yarm\Models\Language::create(['name' => 'Thai', 'code' => 'tha', 'enabled' => 'false']);
        $Language108 = Yarm\Yarm\Models\Language::create(['name' => 'Tigrinya', 'code' => 'tir', 'enabled' => 'false']);
        $Language109 = Yarm\Yarm\Models\Language::create(['name' => 'Tsonga', 'code' => 'tso', 'enabled' => 'false']);
        $Language110 = Yarm\Yarm\Models\Language::create(['name' => 'Tswana', 'code' => 'tsn', 'enabled' => 'false']);
        $Language111 = Yarm\Yarm\Models\Language::create(['name' => 'Venda', 'code' => 'ven', 'enabled' => 'false']);
        $Language112 = Yarm\Yarm\Models\Language::create(['name' => 'Belarussian', 'code' => 'bel', 'enabled' => 'false']);
        $Language113 = Yarm\Yarm\Models\Language::create(['name' => 'Xhosa', 'code' => 'xho', 'enabled' => 'false']);
        $Language114 = Yarm\Yarm\Models\Language::create(['name' => 'Zulu', 'code' => 'zul', 'enabled' => 'false']);
        $Language115 = Yarm\Yarm\Models\Language::create(['name' => 'Ndebele south', 'code' => 'nbl', 'enabled' => 'false']);
        $Language116 = Yarm\Yarm\Models\Language::create(['name' => 'Sotho', 'code' => 'sot', 'enabled' => 'false']);
        $Language117 = Yarm\Yarm\Models\Language::create(['name' => 'Sranan Tongo', 'code' => 'srn', 'enabled' => 'false']);
        $Language118 = Yarm\Yarm\Models\Language::create(['name' => 'Swiss german', 'code' => 'gsw', 'enabled' => 'false']);
    }
}
