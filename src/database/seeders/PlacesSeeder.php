<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class PlacesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $p1 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aachen',
            'country' => 'Germany',
            'longitude' => '6.0838868',
            'latitude' => '50.7753455',
        ]);
        $p2 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aalborg',
            'country' => 'Denmark',
            'longitude' => '9.916314',
            'latitude' => '57.049495',
        ]);
        $p3 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aalst',
            'country' => 'Belgium',
            'longitude' => '4.0409517',
            'latitude' => '50.9378101',
        ]);
        $p4 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aarau',
            'country' => 'Switzerland',
            'longitude' => '8.0444448',
            'latitude' => '47.3927146',
        ]);
        $p5 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aarhus',
            'country' => 'Denmark',
            'longitude' => '10.203921',
            'latitude' => '56.162939',
        ]);
        $p6 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aartselaar',
            'country' => 'Belgium',
            'longitude' => '4.3844742',
            'latitude' => '51.1340539',
        ]);
        $p7 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Abu Dhabi',
            'country' => 'United Arab Emirates',
            'longitude' => '54.3773438',
            'latitude' => '24.453884',
        ]);
        $p8 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Adelaide',
            'country' => 'Australia',
            'longitude' => '138.6007456',
            'latitude' => '-34.9284989',
        ]);
        $p9 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ahrensburg',
            'country' => 'Germany',
            'longitude' => '10.2358999',
            'latitude' => '53.6736529',
        ]);
        $p10 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aire',
            'country' => 'France',
            'longitude' => '4.1618293',
            'latitude' => '49.4807062',
        ]);
        $p11 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aix-en-Provence',
            'country' => 'France',
            'longitude' => '5.443476',
            'latitude' => '43.527086',
        ]);
        $p12 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alabama',
            'country' => 'United States',
            'longitude' => '-86.733176',
            'latitude' => '32.614796',
        ]);
        $p13 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Albi',
            'country' => 'France',
            'longitude' => '2.1486413',
            'latitude' => '43.9250853',
        ]);
        $p14 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Albolote',
            'country' => 'Spain',
            'longitude' => '-3.6570779',
            'latitude' => '37.2306219',
        ]);
        $p15 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alcabideche',
            'country' => 'Portugal',
            'longitude' => '-9.4090463',
            'latitude' => '38.7338374',
        ]);
        $p16 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alcoy',
            'country' => 'Spain',
            'longitude' => '-0.4747767',
            'latitude' => '38.6982275',
        ]);
        $p17 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aleppo',
            'country' => 'Syria',
            'longitude' => '37.155102',
            'latitude' => '36.204107',
        ]);
        $p18 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alfortville',
            'country' => 'France',
            'longitude' => '2.4197113',
            'latitude' => '48.8051624',
        ]);
        $p19 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alkmaar',
            'country' => 'Netherlands',
            'longitude' => '4.7533754',
            'latitude' => '52.6323813',
        ]);
        $p20 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Allendorf on the Werra',
            'country' => 'Germany',
            'longitude' => '7.9982619',
            'latitude' => '50.2679502',
        ]);
        $p21 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Almaty',
            'country' => 'Kazakhstan',
            'longitude' => '76.9457275',
            'latitude' => '43.2363924',
        ]);
        $p22 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Almelo',
            'country' => 'Netherlands',
            'longitude' => '6.6684919',
            'latitude' => '52.3670267',
        ]);
        $p23 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Almere',
            'country' => 'Netherlands',
            'longitude' => '5.2647016',
            'latitude' => '52.3507849',
        ]);
        $p24 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alphen aan den Rijn',
            'country' => 'Netherlands',
            'longitude' => '4.6688508',
            'latitude' => '52.1276577',
        ]);
        $p25 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alsemberg',
            'country' => 'Belgium',
            'longitude' => '4.33613',
            'latitude' => '50.74163',
        ]);
        $p26 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alster',
            'country' => 'Germany',
            'longitude' => '10.0924265',
            'latitude' => '53.6723882',
        ]);
        $p27 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Altamura',
            'country' => 'Italy',
            'longitude' => '16.5523505',
            'latitude' => '40.8283631',
        ]);
        $p28 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Altea',
            'country' => 'Spain',
            'longitude' => '-0.0450666',
            'latitude' => '38.6029075',
        ]);
        $p29 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Altena',
            'country' => 'Germany',
            'longitude' => '7.6714387',
            'latitude' => '51.3015239',
        ]);
        $p30 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Altenburg',
            'country' => 'Germany',
            'longitude' => '12.4340988',
            'latitude' => '50.9852411',
        ]);

        $p31 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Alzira',
            'country' => 'Algeria',
            'longitude' => '3.0601882',
            'latitude' => '36.7753606',
        ]);
        $p32 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Amadora',
            'country' => 'Portugal',
            'longitude' => '-9.2245474',
            'latitude' => '38.7577603',
        ]);
        $p33 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Amersfoort',
            'country' => 'Netherlands',
            'longitude' => '5.3878266',
            'latitude' => '52.1561113',
        ]);
        $p34 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Amherst',
            'country' => 'Germany',
            'longitude' => '-72.505714',
            'latitude' => '42.3685658',
        ]);
        $p35 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Amstelveen',
            'country' => 'Netherlands',
            'longitude' => '4.870087',
            'latitude' => '52.3114207',
        ]);
        $p36 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Amsterdam',
            'country' => 'Netherlands',
            'longitude' => '4.8951679',
            'latitude' => '52.3702157',
        ]);
        $p37 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Anaheim',
            'country' => 'United States',
            'longitude' => '-117.9143012',
            'latitude' => '33.8365932',
        ]);
        $p38 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Anderlecht',
            'country' => 'Belgium',
            'longitude' => '4.308187',
            'latitude' => '50.8365808',
        ]);
        $p39 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Andernach',
            'country' => 'Germany',
            'longitude' => '7.4023145',
            'latitude' => '50.4391924',
        ]);
        $p40 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aneby',
            'country' => 'Denmark',
            'longitude' => '14.8178132360309',
            'latitude' => '57.85812195',
        ]);
        $p41 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ankara',
            'country' => 'Turkey',
            'longitude' => '32.8597419',
            'latitude' => '39.9333635',
        ]);
        $p42 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ann Arbor',
            'country' => 'United States',
            'longitude' => '-83.737888',
            'latitude' => '42.280382',
        ]);
        $p43 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Antony',
            'country' => 'France',
            'longitude' => '2.2959423',
            'latitude' => '48.753554',
        ]);
        $p44 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Antwerp',
            'country' => 'Belgium',
            'longitude' => '4.4024643',
            'latitude' => '51.2194475',
        ]);
        $p45 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Apeldoorn',
            'country' => 'Netherlands',
            'longitude' => '5.9699231',
            'latitude' => '52.211157',
        ]);
        $p46 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Argentina',
            'country' => 'Argentina',
            'longitude' => '-38.416097',
            'latitude' => '-63.616672',
        ]);
        $p47 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Arles',
            'country' => 'France',
            'longitude' => '4.6277769',
            'latitude' => '43.676647',
        ]);
        $p48 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Arlon',
            'country' => 'Belgium',
            'longitude' => '5.8104804',
            'latitude' => '49.6851364',
        ]);
        $p49 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Arnhem',
            'country' => 'Netherlands',
            'longitude' => '5.8987296',
            'latitude' => '51.9851034',
        ]);
        $p50 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aschaffenburg',
            'country' => 'Germany',
            'longitude' => '9.1493636',
            'latitude' => '49.9740542',
        ]);
        $p51 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Asheville',
            'country' => 'United States',
            'longitude' => '-82.5540161',
            'latitude' => '35.6009498',
        ]);
        $p52 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Assen',
            'country' => 'Netherlands',
            'longitude' => '6.5642284',
            'latitude' => '52.992753',
        ]);
        $p53 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Assmannshausen',
            'country' => 'Germany',
            'longitude' => '7.8651115',
            'latitude' => '49.9889929',
        ]);
        $p54 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Athena',
            'country' => 'United States',
            'longitude' => '-118.481983',
            'latitude' => '45.807199',
        ]);
        $p55 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Auckland',
            'country' => 'New Zealand',
            'longitude' => '174.7633315',
            'latitude' => '-36.8484597',
        ]);
        $p56 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Augsburg',
            'country' => 'Germany',
            'longitude' => '10.8986971',
            'latitude' => '48.3668041',
        ]);
        $p57 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Aurich',
            'country' => 'Germany',
            'longitude' => '7.4848308',
            'latitude' => '53.4708393',
        ]);
        $p58 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Auvers-sur-Oise',
            'country' => 'France',
            'longitude' => '2.1718687',
            'latitude' => '49.0701875',
        ]);
        $p59 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Averbode',
            'country' => 'Belgium',
            'longitude' => '4.980691',
            'latitude' => '51.028738',
        ]);
        $p60 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Avin',
            'country' => 'Spain',
            'longitude' => '-4.952322',
            'latitude' => '43.334774',
        ]);
        $p61 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baar',
            'country' => 'Germany',
            'longitude' => '7.05267154024798',
            'latitude' => '50.3549002',
        ]);
        $p62 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baarle-Nassau',
            'country' => 'Netherlands',
            'longitude' => '4.9295231',
            'latitude' => '51.4451366',
        ]);
        $p63 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baarn',
            'country' => 'Netherlands',
            'longitude' => '5.2864096',
            'latitude' => '52.2131825',
        ]);
        $p64 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bad',
            'country' => 'Argentina',
            'longitude' => '-60.3855889',
            'latitude' => '-36.3789925',
        ]);
        $p65 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bad Kreuznach',
            'country' => 'Germany',
            'longitude' => '7.8628083',
            'latitude' => '49.8489566',
        ]);
        $p66 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bad Oldesloe',
            'country' => 'Germany',
            'longitude' => '10.3733692',
            'latitude' => '53.8096562',
        ]);
        $p67 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baden-Baden',
            'country' => 'Germany',
            'longitude' => '8.2415239',
            'latitude' => '48.7580777',
        ]);
        $p68 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bagsværd',
            'country' => 'Denmark',
            'longitude' => '12.4573112',
            'latitude' => '55.7583936',
        ]);
        $p69 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baia Mare',
            'country' => 'Romania',
            'longitude' => '23.5849881',
            'latitude' => '47.6567387',
        ]);
        $p70 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baku',
            'country' => 'Azerbaijan',
            'longitude' => '49.8670924',
            'latitude' => '40.4092617',
        ]);
        $p71 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baltimore',
            'country' => 'United States',
            'longitude' => '-76.612684',
            'latitude' => '39.290197',
        ]);
        $p72 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Balve',
            'country' => 'Germany',
            'longitude' => '7.86667',
            'latitude' => '51.3333',
        ]);
        $p73 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bamberg',
            'country' => 'Germany',
            'longitude' => '10.9027636',
            'latitude' => '49.8988135',
        ]);
        $p74 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bandung',
            'country' => 'Indonesia',
            'longitude' => '107.653735',
            'latitude' => '-6.94851',
        ]);
        $p75 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bangkok',
            'country' => 'Thailand',
            'longitude' => '100.5017651',
            'latitude' => '13.7563309',
        ]);
        $p76 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Banholt',
            'country' => 'Netherlands',
            'longitude' => '5.8073292',
            'latitude' => '50.7923877',
        ]);
        $p77 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Banská Bystrica',
            'country' => 'Slovakia',
            'longitude' => '19.1617610625209',
            'latitude' => '48.73892565',
        ]);
        $p78 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Barcarena',
            'country' => 'Brazil',
            'longitude' => '-48.6190679',
            'latitude' => '-1.5107945',
        ]);
        $p79 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Barcelona',
            'country' => 'Spain',
            'longitude' => '2.1734035',
            'latitude' => '41.3850639',
        ]);
        $p80 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bari',
            'country' => 'Italy',
            'longitude' => '16.8718715',
            'latitude' => '41.1171432',
        ]);
        $p81 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Barmen',
            'country' => 'Germany',
            'longitude' => '7.2003449',
            'latitude' => '51.2716035',
        ]);
        $p82 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Barnstaple',
            'country' => 'United Kingdom',
            'longitude' => '-4.0600467',
            'latitude' => '51.0804057',
        ]);
        $p83 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bartoszyce',
            'country' => 'Poland',
            'longitude' => '20.8143766',
            'latitude' => '54.2523695',
        ]);
        $p84 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Basel',
            'country' => 'Switzerland',
            'longitude' => '7.5885761',
            'latitude' => '47.5595986',
        ]);
        $p85 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Batavia',
            'country' => 'Indonesia',
            'longitude' => '106.827183',
            'latitude' => '-6.1753942',
        ]);
        $p86 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bath',
            'country' => 'United Kingdom',
            'longitude' => '2.3590',
            'latitude' => '51.3811',
        ]);
        $p87 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Baton Rouge',
            'country' => 'United States',
            'longitude' => '-91.18738',
            'latitude' => '30.4459596',
        ]);
        $p88 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bautzen',
            'country' => 'Germany',
            'longitude' => '14.4275735',
            'latitude' => '51.1813907',
        ]);
        $p89 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bayreuth',
            'country' => 'Germany',
            'longitude' => '11.5763079',
            'latitude' => '49.9427202',
        ]);
        $p90 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Beauvais',
            'country' => 'France',
            'longitude' => '2.0823355',
            'latitude' => '49.4300997',
        ]);
        $p91 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bedum',
            'country' => 'Netherlands',
            'longitude' => '6.5998288',
            'latitude' => '53.3016754',
        ]);
        $p92 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Beijing',
            'country' => 'China',
            'longitude' => '116.407395',
            'latitude' => '39.904211',
        ]);
        $p93 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Beirut',
            'country' => 'Lebanon',
            'longitude' => '35.5017767',
            'latitude' => '33.8937913',
        ]);
        $p94 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Békéscsaba',
            'country' => 'Hungary',
            'longitude' => '21.0866918',
            'latitude' => '46.6849789',
        ]);
        $p95 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Belgrade',
            'country' => 'Serbia',
            'longitude' => '20.46214',
            'latitude' => '44.817102',
        ]);
        $p96 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Belo Horizonte',
            'country' => 'Brazil',
            'longitude' => '-43.9352376',
            'latitude' => '-19.9245018',
        ]);
        $p97 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Belval',
            'country' => 'Luxembourg',
            'longitude' => '5.9535519',
            'latitude' => '49.4998982',
        ]);
        $p98 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bempflingen',
            'country' => 'Germany',
            'longitude' => '9.2688941',
            'latitude' => '48.5715318',
        ]);
        $p99 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bensheim',
            'country' => 'Germany',
            'longitude' => '8.6227577',
            'latitude' => '49.6810158',
        ]);
        $p100 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bentheim',
            'country' => 'United States',
            'longitude' => '-85.918922',
            'latitude' => '42.7094722',
        ]);
        $p101 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Berchem',
            'country' => 'Brazil',
            'longitude' => '4.432951',
            'latitude' => '51.189856',
        ]);
        $p102 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bergamo',
            'country' => 'Italy',
            'longitude' => '9.668226',
            'latitude' => '45.696278',
        ]);
        $p103 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bergen',
            'country' => 'Belgium',
            'longitude' => '5.3220544',
            'latitude' => '60.3912628',
        ]);
        $p104 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bergen op Zoom',
            'country' => 'Netherlands',
            'longitude' => '4.2871622',
            'latitude' => '51.4945758',
        ]);
        $p105 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bergisch Gladbach',
            'country' => 'Germany',
            'longitude' => '7.1286213',
            'latitude' => '50.9923091',
        ]);
        $p106 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Berkeley',
            'country' => 'United States',
            'longitude' => '-122.272743',
            'latitude' => '37.8715',
        ]);
        $p107 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Berlin',
            'country' => 'Germany',
            'longitude' => '13.404954',
            'latitude' => '52.5200066',
        ]);
        $p108 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bern',
            'country' => 'Switzerland',
            'longitude' => '7.4474468',
            'latitude' => '46.9479739',
        ]);
        $p109 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Beroun',
            'country' => 'Czech Rep.',
            'longitude' => '14.073660',
            'latitude' => '49.963848',
        ]);
        $p110 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Besançon',
            'country' => 'France',
            'longitude' => '6.0243622',
            'latitude' => '47.2380222',
        ]);
        $p111 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bethel',
            'country' => 'Canada',
            'longitude' => '-161.7558333',
            'latitude' => '60.7922222',
        ]);
        $p112 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Beuvry',
            'country' => 'France',
            'longitude' => '2.6809',
            'latitude' => '50.5224',
        ]);
        $p113 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bialystok',
            'country' => 'Poland',
            'longitude' => '23.1688403',
            'latitude' => '53.1324886',
        ]);
        $p114 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bielefeld',
            'country' => 'Germany',
            'longitude' => '8.5324708',
            'latitude' => '52.0302285',
        ]);
        $p115 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bielsko',
            'country' => 'Poland',
            'longitude' => '19.0584',
            'latitude' => '49.8224',
        ]);
        $p116 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Billère',
            'country' => 'France',
            'longitude' => '-0.395452',
            'latitude' => '43.303215',
        ]);
        $p117 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bilthoven',
            'country' => 'France',
            'longitude' => '5.210845',
            'latitude' => '52.138607',
        ]);
        $p118 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bindlach',
            'country' => 'Germany',
            'longitude' => '11.597063',
            'latitude' => '49.993831',
        ]);
        $p119 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bingen am Rhein',
            'country' => 'Germany',
            'longitude' => '7.931334',
            'latitude' => '49.945298',
        ]);
        $p120 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Blankenberge',
            'country' => 'Belgium',
            'longitude' => '3.1327685',
            'latitude' => '51.3123743',
        ]);
        $p121 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Blatná',
            'country' => 'Czech Rep.',
            'longitude' => '13.8825978',
            'latitude' => '49.425124',
        ]);
        $p122 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Blieskastel ',
            'country' => 'Germany',
            'longitude' => '7.260108470916748',
            'latitude' => '49.2391471862793',
        ]);
        $p123 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bloomington',
            'country' => 'United States',
            'longitude' => '39.1670396',
            'latitude' => '-86.5342881',
        ]);
        $p124 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bnei Brak',
            'country' => 'Israel',
            'longitude' => '34.8324376',
            'latitude' => '32.0873899',
        ]);
        $p125 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Böblingen',
            'country' => 'Germany',
            'longitude' => '9.0113444',
            'latitude' => '48.684969',
        ]);
        $p126 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bocholt',
            'country' => 'Germany',
            'longitude' => '6.6150917',
            'latitude' => '51.8384277',
        ]);
        $p127 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bochum ',
            'country' => 'Germany',
            'longitude' => '7.2162363',
            'latitude' => '51.4818445',
        ]);
        $p128 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bologna',
            'country' => 'Italy',
            'longitude' => '11.3426162',
            'latitude' => '44.494887',
        ]);
        $p129 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bolsward',
            'country' => 'Netherlands',
            'longitude' => '5.5216963',
            'latitude' => '53.0612531',
        ]);
        $p130 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bolzano',
            'country' => 'Italy',
            'longitude' => '11.3547801',
            'latitude' => '46.4981125',
        ]);
        $p132 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bonn',
            'country' => 'Germany',
            'longitude' => '7.0982068',
            'latitude' => '50.73743',
        ]);
        $p133 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Boom',
            'country' => 'Belgium',
            'longitude' => '4.36633',
            'latitude' => '51.08608',
        ]);
        $p134 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Boppard',
            'country' => 'Germany',
            'longitude' => '7.5885884',
            'latitude' => '50.2312823',
        ]);
        $p135 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bordeaux',
            'country' => 'France',
            'longitude' => '-0.57918',
            'latitude' => '44.837789',
        ]);
        $p136 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Borgerhout',
            'country' => 'Belgium',
            'longitude' => '5.073379',
            'latitude' => '51.124125',
        ]);
        $p137 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Borken',
            'country' => 'Germany',
            'longitude' => '6.8594477',
            'latitude' => '51.8482714',
        ]);
        $p138 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Borlänge',
            'country' => 'Sweden',
            'longitude' => '15.4234561',
            'latitude' => '60.4856426',
        ]);
        $p139 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bornheim',
            'country' => 'Germany',
            'longitude' => '6.9890508',
            'latitude' => '50.7627913',
        ]);
        $p140 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Borsbeek',
            'country' => 'Belgium',
            'longitude' => '4.486034',
            'latitude' => '51.195864',
        ]);
        $p141 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Boston',
            'country' => 'United States',
            'longitude' => '-71.0588801',
            'latitude' => '42.3600825',
        ]);
        $p142 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bottna',
            'country' => 'Sweden',
            'longitude' => '18.7933398',
            'latitude' => '59.8479033',
        ]);
        $p143 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Boulder',
            'country' => 'United States',
            'longitude' => '-105.2705456',
            'latitude' => '40.0149856',
        ]);
        $p144 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bourg-en-Bresse',
            'country' => 'France',
            'longitude' => '5.2250324',
            'latitude' => '46.2051192',
        ]);
        $p145 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Boxmeer',
            'country' => 'Netherlands',
            'longitude' => '5.9566657',
            'latitude' => '51.6452689',
        ]);
        $p146 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Braamfontein',
            'country' => 'South Africa',
            'longitude' => '28.0361983',
            'latitude' => '-26.1923213',
        ]);
        $p147 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Braine-le-Comte',
            'country' => 'Belgium',
            'longitude' => '4.134837',
            'latitude' => '50.609358',
        ]);
        $p148 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brakel',
            'country' => 'Germany',
            'longitude' => '9.1826223',
            'latitude' => '51.7174281',
        ]);
        $p149 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brasschaat',
            'country' => 'Belgium',
            'longitude' => '4.49419',
            'latitude' => '51.29227',
        ]);
        $p150 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bratislava',
            'country' => 'Slovakia',
            'longitude' => '17.1077478',
            'latitude' => '48.1485965',
        ]);
        $p151 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Braunschweig',
            'country' => 'Germany',
            'longitude' => '10.524771690368652',
            'latitude' => '52.26467514038086',
        ]);
        $p152 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Breda',
            'country' => 'Netherlands',
            'longitude' => '4.768323',
            'latitude' => '51.5719149',
        ]);
        $p153 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bredstedt',
            'country' => 'Germany',
            'longitude' => '8.9640834',
            'latitude' => '54.6236326',
        ]);
        $p154 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bregenz',
            'country' => 'Liechtenstein',
            'longitude' => '9.742301',
            'latitude' => '47.50075',
        ]);
        $p155 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bremen',
            'country' => 'Germany',
            'longitude' => '8.8016937',
            'latitude' => '53.0792962',
        ]);
        $p156 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bremerhaven',
            'country' => 'Germany',
            'longitude' => '8.5809424',
            'latitude' => '53.5395845',
        ]);
        $p157 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brentwood',
            'country' => 'United States',
            'longitude' => '-121.6960266',
            'latitude' => '37.9317766',
        ]);
        $p158 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brescia',
            'country' => 'Italy',
            'longitude' => '10.2118019',
            'latitude' => '45.5415526',
        ]);
        $p159 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brest',
            'country' => 'France',
            'longitude' => '-4.486076',
            'latitude' => '48.390394',
        ]);
        $p160 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bridgend',
            'country' => 'United Kingdom',
            'longitude' => '-3.576945',
            'latitude' => '51.504286',
        ]);
        $p161 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brighton',
            'country' => 'United Kingdom',
            'longitude' => '-0.137163',
            'latitude' => '50.82253',
        ]);
        $p162 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brinon-sur-Sauldre',
            'country' => 'France',
            'longitude' => '2.2550834',
            'latitude' => '47.5662883',
        ]);
        $p163 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bristol',
            'country' => 'United States',
            'longitude' => '-82.1887444',
            'latitude' => '36.5951059',
        ]);
        $p164 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brixen',
            'country' => 'Italy',
            'longitude' => '11.6572436',
            'latitude' => '46.7177048',
        ]);
        $p165 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brno',
            'country' => 'Czech Rep.',
            'longitude' => '16.6068371',
            'latitude' => '49.1950602',
        ]);
        $p166 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bromma',
            'country' => 'Sweden',
            'longitude' => '16.0202222',
            'latitude' => '59.0591152',
        ]);
        $p167 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brookfield',
            'country' => 'United States',
            'longitude' => '-87.848085',
            'latitude' => '41.8228378',
        ]);
        $p168 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brooklyn',
            'country' => 'United States',
            'longitude' => '-73.9441579',
            'latitude' => '40.6781784',
        ]);
        $p169 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brtnice',
            'country' => 'Czech Rep.',
            'longitude' => '15.6766872',
            'latitude' => '49.3068037',
        ]);
        $p170 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bruges',
            'country' => 'Belgium',
            'longitude' => '3.226772',
            'latitude' => '51.2085526',
        ]);
        $p171 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brunssum',
            'country' => 'Netherlands',
            'longitude' => '5.9721662',
            'latitude' => '50.9488959',
        ]);
        $p172 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brussels',
            'country' => 'Belgium',
            'longitude' => '4.3517103',
            'latitude' => '50.8503396',
        ]);
        $p173 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Brzeg',
            'country' => 'Poland',
            'longitude' => '17.470497',
            'latitude' => '50.8614882',
        ]);
        $p174 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bucha',
            'country' => 'Ukraine',
            'longitude' => '30.2207143',
            'latitude' => '50.5485813',
        ]);
        $p175 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bucharest',
            'country' => 'Romania',
            'longitude' => '26.102446',
            'latitude' => '44.428063',
        ]);
        $p181 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Budapest',
            'country' => 'Hungary',
            'longitude' => '19.040235',
            'latitude' => '47.497912',
        ]);
        $p182 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Boden',
            'country' => 'Sweden',
            'longitude' => '21.6964105',
            'latitude' => '65.8275004',
        ]);
        $p183 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Buenos Aires',
            'country' => 'Argentina',
            'longitude' => '-58.3815591',
            'latitude' => '-34.6036844',
        ]);
        $p184 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bukavu',
            'country' => 'Dem. Rep. Congo',
            'longitude' => '28.8336508',
            'latitude' => '-2.5103903',
        ]);
        $p185 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bünde',
            'country' => 'Germany',
            'longitude' => '8.5827558',
            'latitude' => '52.2003644',
        ]);
        $p186 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Burg bei Magdeburg',
            'country' => 'Germany',
            'longitude' => '11.8588198',
            'latitude' => '52.2705632',
        ]);
        $p187 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Burgas',
            'country' => 'Bulgaria',
            'longitude' => '27.4626361',
            'latitude' => '42.5047926',
        ]);
        $p188 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bussum',
            'country' => 'Netherlands',
            'longitude' => '5.1663871',
            'latitude' => '52.2737893',
        ]);
        $p189 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bydgoszcz',
            'country' => 'Poland',
            'longitude' => '18.0084378',
            'latitude' => '53.1234804',
        ]);
        $p190 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Bytom',
            'country' => 'Poland',
            'longitude' => '18.9231857',
            'latitude' => '50.3470387',
        ]);
        $p191 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cadolzburg',
            'country' => 'Germany',
            'longitude' => '10.8563868',
            'latitude' => '49.4591406',
        ]);
        $p192 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cairo',
            'country' => 'Egypt',
            'longitude' => '31.2357116',
            'latitude' => '30.0444196',
        ]);
        $p193 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cambridge',
            'country' => 'United Kingdom',
            'longitude' => '0.121817',
            'latitude' => '52.205337',
        ]);
        $p194 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Canandaigua',
            'country' => 'United States',
            'longitude' => '-77.2799761',
            'latitude' => '42.8858579',
        ]);
        $p195 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Canberra',
            'country' => 'Australia',
            'longitude' => '149.1300092',
            'latitude' => '-35.2809368',
        ]);
        $p196 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Caracas',
            'country' => 'Venezuela',
            'longitude' => '-66.9036063',
            'latitude' => '10.4805937',
        ]);
        $p197 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cardiff',
            'country' => 'United Kingdom',
            'longitude' => '-3.17909',
            'latitude' => '51.481581',
        ]);
        $p198 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Carlton',
            'country' => 'United States',
            'longitude' => '46.5799933',
            'latitude' => '46.5799933',
        ]);
        $p199 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Carlton North',
            'country' => 'Australia',
            'longitude' => '144.9728553',
            'latitude' => '-37.7845585',
        ]);
        $p200 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Casale Monferrato',
            'country' => 'Italy',
            'longitude' => '8.4498127',
            'latitude' => '45.1362661',
        ]);
        $p201 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Čáslav',
            'country' => 'Czech Rep.',
            'longitude' => '15.3913205',
            'latitude' => '49.9109171',
        ]);
        $p202 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cassel',
            'country' => 'France',
            'longitude' => '2.4868314',
            'latitude' => '50.8000011',
        ]);
        $p203 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Červený Kostelec',
            'country' => 'Czech Rep.',
            'longitude' => '16.0928977',
            'latitude' => '50.4762415',
        ]);
        $p204 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ceske Budejovice',
            'country' => 'Czech Rep.',
            'longitude' => '14.474285',
            'latitude' => '48.9747357',
        ]);
        $p205 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Čestlice',
            'country' => 'Czech Rep.',
            'longitude' => '14.5836118',
            'latitude' => '50.0025144',
        ]);
        $p206 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Champaign',
            'country' => 'United States',
            'longitude' => '-88.2433829',
            'latitude' => '40.1164205',
        ]);
        $p207 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chams',
            'country' => 'France',
            'longitude' => '3.6473506',
            'latitude' => '44.812625',
        ]);
        $p208 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Changsha',
            'country' => 'China',
            'longitude' => '112.97133',
            'latitude' => '28.1979483',
        ]);
        $p209 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chapecó',
            'country' => 'Brazil',
            'longitude' => '-52.6166878',
            'latitude' => '-27.0922364',
        ]);
        $p210 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chapel Hill',
            'country' => 'United States',
            'longitude' => '-79.05578',
            'latitude' => '35.9131542',
        ]);
        $p211 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Charleroi',
            'country' => 'Belgium',
            'longitude' => '4.444643',
            'latitude' => '50.4108095',
        ]);
        $p212 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Charleston',
            'country' => 'United States',
            'longitude' => '-79.9310512',
            'latitude' => '32.7764749',
        ]);
        $p213 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Charlieu',
            'country' => 'France',
            'longitude' => '4.1714892',
            'latitude' => '46.1588067',
        ]);
        $p214 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Charlottenburg',
            'country' => 'Germany',
            'longitude' => '13.3096834',
            'latitude' => '52.515747',
        ]);
        $p215 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Charlottenlund',
            'country' => 'United States',
            'longitude' => '12.5671103',
            'latitude' => '55.7552973',
        ]);
        $p216 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Charlottetown',
            'country' => 'Canada',
            'longitude' => '-63.132935',
            'latitude' => '46.234953',
        ]);
        $p217 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chattanooga',
            'country' => 'United States',
            'longitude' => '-85.3096801',
            'latitude' => '35.0456297',
        ]);
        $p218 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cheektowaga ',
            'country' => 'United States',
            'longitude' => '-78.7547536',
            'latitude' => '42.9033917',
        ]);
        $p219 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chemnitz',
            'country' => 'Germany',
            'longitude' => '12.9252977',
            'latitude' => '50.8322608',
        ]);
        $p220 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chernivtsi',
            'country' => 'Ukraine',
            'longitude' => '25.9376532',
            'latitude' => '48.2864702',
        ]);
        $p221 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chicago',
            'country' => 'United States',
            'longitude' => '-87.6297982',
            'latitude' => '41.8781136',
        ]);
        $p222 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chisinau',
            'country' => 'Moldova',
            'longitude' => '28.8638102',
            'latitude' => '47.0104529',
        ]);
        $p223 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chorzów ',
            'country' => 'Poland',
            'longitude' => '18.9544466',
            'latitude' => '50.2978791',
        ]);
        $p224 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Christiansted',
            'country' => 'United States',
            'longitude' => '-64.7079823',
            'latitude' => '17.7439481',
        ]);
        $p225 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Chur',
            'country' => 'Switzerland',
            'longitude' => '9.5254066',
            'latitude' => '46.855515',
        ]);
        $p226 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cieszyn',
            'country' => 'Poland',
            'longitude' => '18.6354709',
            'latitude' => '49.7497638',
        ]);
        $p227 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cleveland',
            'country' => 'United States',
            'longitude' => '-81.6943605',
            'latitude' => '41.49932',
        ]);
        $p228 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cluj-Napoca',
            'country' => 'Romania',
            'longitude' => '23.5899542',
            'latitude' => '46.769379',
        ]);
        $p229 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Coburg',
            'country' => 'Germany',
            'longitude' => '10.964463',
            'latitude' => '50.258112',
        ]);
        $p230 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Colmar',
            'country' => 'France',
            'longitude' => '7.3579641',
            'latitude' => '48.0777517',
        ]);
        $p231 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cologne',
            'country' => 'Germany',
            'longitude' => '6.959974',
            'latitude' => '50.938361',
        ]);
        $p232 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Colombia',
            'country' => 'Colombia',
            'longitude' => '2.8894434',
            'latitude' => '-73.783892',
        ]);
        $p233 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Concepción',
            'country' => 'Chile',
            'longitude' => '-73.0502399',
            'latitude' => '-36.8270795',
        ]);
        $p234 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Connecticut',
            'country' => 'United States',
            'longitude' => '-72.7342163',
            'latitude' => '41.6500201',
        ]);
        $p235 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Constantinople',
            'country' => 'Turkey',
            'longitude' => '28.9651646',
            'latitude' => '41.0096334',
        ]);
        $p236 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Copenhagen',
            'country' => 'Denmark',
            'longitude' => '12.5700724',
            'latitude' => '55.6867243',
        ]);
        $p237 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Corminboeuf',
            'country' => 'Switzerland',
            'longitude' => '7.1052486',
            'latitude' => '46.8116318',
        ]);
        $p238 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cormons',
            'country' => 'Italy',
            'longitude' => '13.4709541',
            'latitude' => '45.957791',
        ]);
        $p239 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cothen',
            'country' => 'Netherlands',
            'longitude' => '5.286886',
            'latitude' => '51.9948806',
        ]);
        $p240 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cottbus',
            'country' => 'Germany',
            'longitude' => '14.3357307',
            'latitude' => '51.7567447',
        ]);
        $p241 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Culemborg',
            'country' => 'Netherlands',
            'longitude' => '5.2092152',
            'latitude' => '51.9493315',
        ]);
        $p242 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Cuneo',
            'country' => 'Italy',
            'longitude' => '7.5581367',
            'latitude' => '44.4580703',
        ]);
        $p243 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Curaçao',
            'country' => 'Netherlands',
            'longitude' => '-68.9640875',
            'latitude' => '12.1845',
        ]);
        $p244 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Czechoslovakia',
            'country' => 'Slovakia',
            'longitude' => '19.4528646',
            'latitude' => '48.7411522',
        ]);
        $p245 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dainfern',
            'country' => 'South Africa',
            'longitude' => '28.0040472',
            'latitude' => '-25.9931492',
        ]);
        $p246 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Đakovo',
            'country' => 'Croatia',
            'longitude' => '18.4120925',
            'latitude' => '45.3093071',
        ]);
        $p247 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Darmstadt',
            'country' => 'Germany',
            'longitude' => '8.651177',
            'latitude' => '49.872775',
        ]);
        $p248 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dassel',
            'country' => 'United States',
            'longitude' => '-94.3069284',
            'latitude' => '45.0816298',
        ]);
        $p249 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'De Herder',
            'country' => 'Netherlands',
            'longitude' => '4.4891671',
            'latitude' => '52.1735108',
        ]);
        $p250 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Deal',
            'country' => 'United Kingdom',
            'longitude' => '1.4028653',
            'latitude' => '51.2239238',
        ]);
        $p251 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Debrecen',
            'country' => 'Hungary',
            'longitude' => '21.6259782',
            'latitude' => '47.531399',
        ]);
        $p252 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Delft',
            'country' => 'Netherlands',
            'longitude' => '4.3627245',
            'latitude' => '51.9994572',
        ]);
        $p253 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dendermonde',
            'country' => 'Belgium',
            'longitude' => '4.098112',
            'latitude' => '51.0312293',
        ]);
        $p254 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Denver',
            'country' => 'United States',
            'longitude' => '-104.9848623',
            'latitude' => '39.7392364',
        ]);
        $p255 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Depok',
            'country' => 'Indonesia',
            'longitude' => '106.8138131',
            'latitude' => '-6.4074657',
        ]);
        $p256 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Detmold',
            'country' => 'Germany',
            'longitude' => '8.8791526',
            'latitude' => '51.936284',
        ]);
        $p257 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Detroit',
            'country' => 'United States',
            'longitude' => '-83.0466403',
            'latitude' => '42.3315509',
        ]);
        $p258 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Deurle',
            'country' => 'Belgium',
            'longitude' => '3.6111659',
            'latitude' => '51.0000909',
        ]);
        $p259 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Deurne',
            'country' => 'Netherlands',
            'longitude' => '5.7914611',
            'latitude' => '51.4611926',
        ]);
        $p260 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Deventer',
            'country' => 'Netherlands',
            'longitude' => '6.1584725',
            'latitude' => '52.2532272',
        ]);
        $p261 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Diepenbeek',
            'country' => 'Belgium',
            'longitude' => '5.4200307',
            'latitude' => '50.9078485',
        ]);
        $p262 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Diest',
            'country' => 'Belgium',
            'longitude' => '5.0528735',
            'latitude' => '50.9845665',
        ]);
        $p263 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dietikon',
            'country' => 'Switzerland',
            'longitude' => '8.4020894',
            'latitude' => '47.4068827',
        ]);
        $p264 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dilbeek',
            'country' => 'Belgium',
            'longitude' => '4.2656749',
            'latitude' => '50.8441553',
        ]);
        $p265 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dillenburg',
            'country' => 'Germany',
            'longitude' => '8.2874957',
            'latitude' => '50.7404535',
        ]);
        $p266 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dinslaken',
            'country' => 'Germany',
            'longitude' => '6.7345106',
            'latitude' => '51.5623618',
        ]);
        $p267 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Diss',
            'country' => 'United Kingdom',
            'longitude' => '1.1088804',
            'latitude' => '52.3769148',
        ]);
        $p268 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ditzingen',
            'country' => 'Germany',
            'longitude' => '9.0658446',
            'latitude' => '48.8263983',
        ]);
        $p269 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dob',
            'country' => 'Indonesia',
            'longitude' => '134.2098075',
            'latitude' => '-5.7734578',
        ]);
        $p270 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dokkum',
            'country' => 'Netherlands',
            'longitude' => '5.997597',
            'latitude' => '53.3223967',
        ]);
        $p271 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Don Mills',
            'country' => 'Canada',
            'longitude' => '43.775347',
            'latitude' => '43.775347',
        ]);
        $p272 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Donauwörth',
            'country' => 'Germany',
            'longitude' => '10.7807299',
            'latitude' => '48.7180364',
        ]);
        $p273 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Doorn',
            'country' => 'Netherlands',
            'longitude' => '5.338767',
            'latitude' => '52.0401424',
        ]);
        $p274 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dopiewo',
            'country' => 'Poland',
            'longitude' => '16.6764028',
            'latitude' => '52.3584401',
        ]);
        $p275 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dordrecht',
            'country' => 'Netherlands',
            'longitude' => '4.6867891',
            'latitude' => '51.7689546',
        ]);
        $p276 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dornbirn',
            'country' => 'Austria',
            'longitude' => '9.7423875',
            'latitude' => '47.413631',
        ]);
        $p277 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dortmund',
            'country' => 'Germany',
            'longitude' => '7.4652789',
            'latitude' => '51.5142273',
        ]);
        $p278 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Drachten',
            'country' => 'Netherlands',
            'longitude' => '6.087703',
            'latitude' => '53.1036951',
        ]);
        $p279 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dreieich',
            'country' => 'Germany',
            'longitude' => '8.7123912',
            'latitude' => '50.011974',
        ]);
        $p280 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dresden',
            'country' => 'Germany',
            'longitude' => '13.7381437',
            'latitude' => '51.0493286',
        ]);
        $p281 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Driebergen',
            'country' => 'South Africa',
            'longitude' => '18.9843867',
            'latitude' => '-33.7034318',
        ]);
        $p282 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Driebergen-Rijsenburg',
            'country' => 'Netherlands',
            'longitude' => '5.2755692',
            'latitude' => '52.0474813',
        ]);
        $p283 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dronten',
            'country' => 'Netherlands',
            'longitude' => '5.7505348',
            'latitude' => '52.5317278',
        ]);
        $p284 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dublin',
            'country' => 'Ireland',
            'longitude' => '-6.2602732',
            'latitude' => '53.3497645',
        ]);
        $p285 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Duisburg',
            'country' => 'Germany',
            'longitude' => '6.759562',
            'latitude' => '51.434999',
        ]);
        $p286 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dülmen',
            'country' => 'Germany',
            'longitude' => '7.2791406',
            'latitude' => '51.8283677',
        ]);
        $p287 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Dunedin',
            'country' => 'New Zealand',
            'longitude' => '170.5035755',
            'latitude' => '-45.8740984',
        ]);
        $p288 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Düsseldorf',
            'country' => 'Germany',
            'longitude' => '6.7763137',
            'latitude' => '51.2254018',
        ]);
        $p289 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'East Lansing',
            'country' => 'United States',
            'longitude' => '-84.4852469',
            'latitude' => '42.7355416',
        ]);
        $p290 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Easterlittens',
            'country' => 'Netherlands',
            'longitude' => '5.6574524',
            'latitude' => '53.1306015',
        ]);
        $p291 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ebenhausen',
            'country' => 'Germany',
            'longitude' => '11.4534323',
            'latitude' => '47.9788079',
        ]);
        $p292 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Edinburgh',
            'country' => 'United Kingdom',
            'longitude' => '-3.1883749',
            'latitude' => '55.9533456',
        ]);
        $p293 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Edmonton',
            'country' => 'Canada',
            'longitude' => '-113.507996',
            'latitude' => '53.535411',
        ]);
        $p294 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eger',
            'country' => 'Hungary',
            'longitude' => '20.3743665',
            'latitude' => '47.8989887',
        ]);
        $p295 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Egnach',
            'country' => 'Switzerland',
            'longitude' => '9.3814541',
            'latitude' => '47.5432155',
        ]);
        $p296 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eindhoven',
            'country' => 'Netherlands',
            'longitude' => '5.4501225',
            'latitude' => '51.4485569',
        ]);
        $p297 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Einsiedeln',
            'country' => 'Switzerland',
            'longitude' => '8.7500299',
            'latitude' => '47.1286095',
        ]);
        $p298 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eisenstadt',
            'country' => 'Austria',
            'longitude' => '16.5249288',
            'latitude' => '47.8454821',
        ]);
        $p299 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eisingen',
            'country' => 'Germany',
            'longitude' => '9.8307877',
            'latitude' => '49.7593279',
        ]);
        $p300 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eisleben',
            'country' => 'Germany',
            'longitude' => '11.5465911',
            'latitude' => '51.5283282',
        ]);
        $p301 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eislingen',
            'country' => 'Germany',
            'longitude' => '9.6852163',
            'latitude' => '48.6924405',
        ]);
        $p302 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Elberfeld',
            'country' => 'Germany',
            'longitude' => '7.1458183',
            'latitude' => '51.2573333',
        ]);
        $p303 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Elmshorn',
            'country' => 'Germany',
            'longitude' => '9.6524559',
            'latitude' => '53.7532486',
        ]);
        $p304 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Elte',
            'country' => 'Germany',
            'longitude' => '10.2594282',
            'latitude' => '50.9362531',
        ]);
        $p305 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Emden',
            'country' => 'Germany',
            'longitude' => '7.2058304',
            'latitude' => '53.3670541',
        ]);
        $p306 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Emmerich',
            'country' => 'Germany',
            'longitude' => '6.2428283',
            'latitude' => '51.8322137',
        ]);
        $p307 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Emsdetten',
            'country' => 'Germany',
            'longitude' => '7.5301756',
            'latitude' => '52.174687',
        ]);
        $p308 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ende',
            'country' => 'Indonesia',
            'longitude' => '121.647964',
            'latitude' => '-8.8439147',
        ]);
        $p309 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Enkhuizen',
            'country' => 'Netherlands',
            'longitude' => '5.3206941',
            'latitude' => '52.7577195',
        ]);
        $p310 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Enschede',
            'country' => 'Netherlands',
            'longitude' => '6.8705957',
            'latitude' => '52.2233632',
        ]);
        $p311 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ephrata',
            'country' => 'United States',
            'longitude' => '-76.1789242',
            'latitude' => '40.1799111',
        ]);
        $p312 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eppegem',
            'country' => 'Belgium',
            'longitude' => '4.444525',
            'latitude' => '50.9609189',
        ]);
        $p313 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Erbil',
            'country' => 'Iraq',
            'longitude' => '44.0094652',
            'latitude' => '36.1911624',
        ]);
        $p314 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Erftstadt',
            'country' => 'Germany',
            'longitude' => '6.7815492',
            'latitude' => '50.789982',
        ]);
        $p315 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Erfurt',
            'country' => 'Germany',
            'longitude' => '11.0287364',
            'latitude' => '50.9777974',
        ]);
        $p316 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Erlangen',
            'country' => 'Germany',
            'longitude' => '11.003645',
            'latitude' => '49.5981187',
        ]);
        $p317 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ertvelde',
            'country' => 'Belgium',
            'longitude' => '3.7601413',
            'latitude' => '51.1783529',
        ]);
        $p318 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eschwege',
            'country' => 'Germany',
            'longitude' => '10.0575056',
            'latitude' => '51.186867',
        ]);
        $p319 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Espergærde',
            'country' => 'Denmark',
            'longitude' => '12.5529633',
            'latitude' => '55.9907777',
        ]);
        $p320 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Esplugues de Llobregat',
            'country' => 'Spain',
            'longitude' => '2.0899722',
            'latitude' => '41.3776796',
        ]);
        $p321 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Essen',
            'country' => 'Germany',
            'longitude' => '7.0158171',
            'latitude' => '51.4582235',
        ]);
        $p322 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Esslingen am Neckar',
            'country' => 'Germany',
            'longitude' => '9.3071685',
            'latitude' => '48.7427584',
        ]);
        $p323 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Esztergom',
            'country' => 'Hungary',
            'longitude' => '18.7403349',
            'latitude' => '47.7856977',
        ]);
        $p324 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ettlingen',
            'country' => 'Germany',
            'longitude' => '8.40427',
            'latitude' => '48.9397149',
        ]);
        $p325 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Eupen',
            'country' => 'Belgium',
            'longitude' => '6.0312717',
            'latitude' => '50.6305665',
        ]);
        $p326 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Evanston',
            'country' => 'United States',
            'longitude' => '-87.6930459',
            'latitude' => '42.0447388',
        ]);
        $p327 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Faenza',
            'country' => 'Italy',
            'longitude' => '11.8832055',
            'latitude' => '44.2855555',
        ]);
        $p328 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fairfax',
            'country' => 'United States',
            'longitude' => '-77.3063733',
            'latitude' => '38.8462236',
        ]);
        $p329 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fairford',
            'country' => 'United Kingdom',
            'longitude' => '-1.7773034',
            'latitude' => '51.7079224',
        ]);
        $p330 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Faridabad',
            'country' => 'India',
            'longitude' => '77.3085626',
            'latitude' => '28.402837',
        ]);
        $p331 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Farnham',
            'country' => 'United Kingdom',
            'longitude' => '-0.7981515',
            'latitude' => '51.2102305',
        ]);
        $p332 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fécamp',
            'country' => 'France',
            'longitude' => '0.374891',
            'latitude' => '49.7577729',
        ]);
        $p333 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Feldafing',
            'country' => 'Germany',
            'longitude' => '11.2905374',
            'latitude' => '47.9466714',
        ]);
        $p334 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Feldkirch',
            'country' => 'France',
            'longitude' => '7.2730686',
            'latitude' => '47.8647485',
        ]);
        $p335 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fellbach',
            'country' => 'Germany',
            'longitude' => '9.278085',
            'latitude' => '48.8181556',
        ]);
        $p336 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fernwald',
            'country' => 'Germany',
            'longitude' => '8.7770992',
            'latitude' => '50.5673903',
        ]);
        $p337 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Flensburg',
            'country' => 'Germany',
            'longitude' => '9.4333264',
            'latitude' => '54.7833021',
        ]);
        $p338 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Florence',
            'country' => 'Italy',
            'longitude' => '11.2555757',
            'latitude' => '43.7698712',
        ]);
        $p339 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Florential',
            'country' => 'Italy',
            'longitude' => '11.630481719970703',
            'latitude' => '44.54249954223633',
        ]);
        $p340 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Forest Grove',
            'country' => 'United States',
            'longitude' => '-123.1114405',
            'latitude' => '45.5197452',
        ]);
        $p341 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Forest Hills',
            'country' => 'United States',
            'longitude' => '-85.5857931',
            'latitude' => '38.2153476',
        ]);
        $p342 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Formello',
            'country' => 'Italy',
            'longitude' => '12.400273',
            'latitude' => '42.082521',
        ]);
        $p343 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Francestown',
            'country' => 'United States',
            'longitude' => '-71.8125769',
            'latitude' => '42.9875825',
        ]);
        $p344 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Franchesse',
            'country' => 'France',
            'longitude' => '3.0360028',
            'latitude' => '46.6369547',
        ]);
        $p345 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Frankfurt',
            'country' => 'Germany',
            'longitude' => '8.6820917',
            'latitude' => '50.1106444',
        ]);
        $p346 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Frauenfeld',
            'country' => 'Switzerland',
            'longitude' => '8.8963347',
            'latitude' => '47.5561915',
        ]);
        $p347 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Frechen',
            'country' => 'Germany',
            'longitude' => '6.8081935',
            'latitude' => '50.9096219',
        ]);
        $p348 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fredensborg',
            'country' => 'Denmark',
            'longitude' => '12.395712',
            'latitude' => '55.9820593',
        ]);
        $p349 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fredericia',
            'country' => 'Denmark',
            'longitude' => '9.7562169',
            'latitude' => '55.565268',
        ]);
        $p350 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fredonia',
            'country' => 'Colombia',
            'longitude' => '-75.6908071',
            'latitude' => '5.8750747',
        ]);
        $p351 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Freedom',
            'country' => 'United States',
            'longitude' => '-69.298325',
            'latitude' => '44.53078',
        ]);
        $p352 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Freetown Christiania',
            'country' => 'Denmark',
            'longitude' => '12.6076351',
            'latitude' => '55.6757638',
        ]);
        $p353 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Freiburg im Breisgau',
            'country' => 'Germany',
            'longitude' => '7.8494005',
            'latitude' => '47.9960901',
        ]);
        $p354 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fribourg',
            'country' => 'Switzerland',
            'longitude' => '7.1027113',
            'latitude' => '46.6789116',
        ]);
        $p355 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Friedberg',
            'country' => 'Germany',
            'longitude' => '10.9838928',
            'latitude' => '48.3549199',
        ]);
        $p356 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Friedrich',
            'country' => 'France',
            'longitude' => '8.0364279',
            'latitude' => '48.8787499',
        ]);
        $p357 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Friedrichshafen',
            'country' => 'Germany',
            'longitude' => '9.4797531',
            'latitude' => '47.6505715',
        ]);
        $p358 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fulda',
            'country' => 'Germany',
            'longitude' => '9.676511',
            'latitude' => '50.5521486',
        ]);
        $p359 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Fürth',
            'country' => 'Germany',
            'longitude' => '10.989616',
            'latitude' => '49.477263',
        ]);
        $p360 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Galten',
            'country' => 'Denmark',
            'longitude' => '9.9109137',
            'latitude' => '56.1549933',
        ]);
        $p361 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Garden City',
            'country' => 'United States',
            'longitude' => '-100.8726618',
            'latitude' => '37.9716898',
        ]);
        $p362 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gdańsk',
            'country' => 'Poland',
            'longitude' => '18.6452324',
            'latitude' => '54.347629',
        ]);
        $p363 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gdynia',
            'country' => 'Poland',
            'longitude' => '18.5402738',
            'latitude' => '54.5164982',
        ]);
        $p364 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Geel',
            'country' => 'Belgium',
            'longitude' => '4.9903187',
            'latitude' => '51.1610826',
        ]);
        $p365 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gelnhausen',
            'country' => 'Germany',
            'longitude' => '9.190486',
            'latitude' => '50.2028622',
        ]);
        $p366 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gembloux',
            'country' => 'Belgium',
            'longitude' => '4.6943126',
            'latitude' => '50.5597273',
        ]);
        $p367 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Geneva',
            'country' => 'Switzerland',
            'longitude' => '6.1466014',
            'latitude' => '46.2017559',
        ]);
        $p368 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Genoa',
            'country' => 'Italy',
            'longitude' => '8.9338624',
            'latitude' => '44.40726',
        ]);
        $p369 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gentbrugge',
            'country' => 'Belgium',
            'longitude' => '3.7620511054992676',
            'latitude' => '51.0347900390625',
        ]);
        $p370 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gera',
            'country' => 'Germany',
            'longitude' => '12.0796208',
            'latitude' => '50.8772301',
        ]);
        $p371 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gerlingen',
            'country' => 'Germany',
            'longitude' => '9.0624386',
            'latitude' => '48.7983947',
        ]);
        $p372 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Germantown',
            'country' => 'United States',
            'longitude' => '-89.5384209',
            'latitude' => '38.5536601',
        ]);
        $p373 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gernsbach',
            'country' => 'Germany',
            'longitude' => '8.3379924',
            'latitude' => '48.7636394',
        ]);
        $p374 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ghent',
            'country' => 'Belgium',
            'longitude' => '3.7250121',
            'latitude' => '51.0538286',
        ]);
        $p375 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Giessen',
            'country' => 'Germany',
            'longitude' => '8.6742306',
            'latitude' => '50.5862066',
        ]);
        $p376 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gifkendorf',
            'country' => 'Germany',
            'longitude' => '10.5482096',
            'latitude' => '53.1893311',
        ]);
        $p377 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gladbeck',
            'country' => 'Germany',
            'longitude' => '6.9877343',
            'latitude' => '51.5718665',
        ]);
        $p378 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Glasgow',
            'country' => 'United Kingdom',
            'longitude' => '-4.2488787',
            'latitude' => '55.8609825',
        ]);
        $p379 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Glostrup',
            'country' => 'Denmark',
            'longitude' => '12.4128011',
            'latitude' => '55.6835672',
        ]);
        $p380 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gloucester',
            'country' => 'United Kingdom',
            'longitude' => '-2.2458192',
            'latitude' => '51.8653705',
        ]);
        $p381 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Glückstadt',
            'country' => 'Germany',
            'longitude' => '9.4267978',
            'latitude' => '53.7913149',
        ]);
        $p382 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gorinchem',
            'country' => 'Netherlands',
            'longitude' => '4.9746005',
            'latitude' => '51.8421872',
        ]);
        $p383 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gorizia',
            'country' => 'Italy',
            'longitude' => '13.6252288',
            'latitude' => '45.9441278',
        ]);
        $p384 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Görlitz',
            'country' => 'Germany',
            'longitude' => '14.991018',
            'latitude' => '51.1563185',
        ]);
        $p385 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gornji Milanovac',
            'country' => 'Serbia',
            'longitude' => '20.4592799',
            'latitude' => '44.0241615',
        ]);
        $p386 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Goslar',
            'country' => 'Germany',
            'longitude' => '10.4266284',
            'latitude' => '51.9059936',
        ]);
        $p387 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gossau',
            'country' => 'Switzerland',
            'longitude' => '9.249359',
            'latitude' => '47.4155906',
        ]);
        $p388 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gotha',
            'country' => 'Germany',
            'longitude' => '10.6945265',
            'latitude' => '50.9462725',
        ]);
        $p389 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gothenburg',
            'country' => 'Sweden',
            'longitude' => '11.9670171',
            'latitude' => '57.7072326',
        ]);
        $p390 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Göttingen',
            'country' => 'Germany',
            'longitude' => '9.9351811',
            'latitude' => '51.5328328',
        ]);
        $p391 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Grand Rapids',
            'country' => 'United States',
            'longitude' => '-85.6678639',
            'latitude' => '42.9632405',
        ]);
        $p392 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Graubünden',
            'country' => 'Switzerland',
            'longitude' => '9.6027351',
            'latitude' => '46.6960615',
        ]);
        $p393 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Graz',
            'country' => 'Austria',
            'longitude' => '15.4382786',
            'latitude' => '47.0708678',
        ]);
        $p394 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Great Barrington',
            'country' => 'United States',
            'longitude' => '-73.3633631',
            'latitude' => '42.1937297',
        ]);
        $p395 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Greensboro',
            'country' => 'United States',
            'longitude' => '-79.7919754',
            'latitude' => '36.0726355',
        ]);
        $p396 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Greifswald',
            'country' => 'Germany',
            'longitude' => '13.3815238',
            'latitude' => '54.095791',
        ]);
        $p397 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Greiz',
            'country' => 'Germany',
            'longitude' => '12.0763533',
            'latitude' => '50.7783814',
        ]);
        $p398 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Grenoble',
            'country' => 'France',
            'longitude' => '5.7357819',
            'latitude' => '45.1875602',
        ]);
        $p399 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Grimma',
            'country' => 'Germany',
            'longitude' => '12.7287511',
            'latitude' => '51.2383379',
        ]);
        $p400 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gronau ',
            'country' => 'Germany',
            'longitude' => '7.0236342',
            'latitude' => '52.2118499',
        ]);
        $p401 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Groningen',
            'country' => 'Netherlands',
            'longitude' => '6.5582453',
            'latitude' => '53.2217925',
        ]);
        $p402 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Groot-Bijgaarden',
            'country' => 'Belgium',
            'longitude' => '4.2636998',
            'latitude' => '50.8717478',
        ]);
        $p403 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Großenhain',
            'country' => 'Germany',
            'longitude' => '13.5317153',
            'latitude' => '51.2911845',
        ]);
        $p404 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Guangxi',
            'country' => 'China',
            'longitude' => '109.',
            'latitude' => '24.',
        ]);
        $p405 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Guangzhou',
            'country' => 'Germany',
            'longitude' => '113.2592945',
            'latitude' => '23.1301964',
        ]);
        $p406 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Guiyang',
            'country' => 'China',
            'longitude' => '106.7052544',
            'latitude' => '26.5814112',
        ]);
        $p407 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gurgaon',
            'country' => 'India',
            'longitude' => '77.0027001',
            'latitude' => '28.4282624',
        ]);
        $p408 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gütersloh',
            'country' => 'Germany',
            'longitude' => '8.3782078',
            'latitude' => '51.9063997',
        ]);
        $p409 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gyeonggi',
            'country' => 'South Korea',
            'longitude' => '127.0095',
            'latitude' => '37.2752',
        ]);
        $p410 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Győr',
            'country' => 'Hungary',
            'longitude' => '17.6346815',
            'latitude' => '47.687609',
        ]);
        $p411 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Gyula',
            'country' => 'Hungary',
            'longitude' => '21.2747575',
            'latitude' => '46.6438656',
        ]);
        $p412 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Haan',
            'country' => 'Germany',
            'longitude' => '7.0085328',
            'latitude' => '51.1954956',
        ]);
        $p413 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Haardt',
            'country' => 'Germany',
            'longitude' => '9.8924849',
            'latitude' => '50.4995549',
        ]);
        $p414 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Haarlem',
            'country' => 'Netherlands',
            'longitude' => '4.6435597',
            'latitude' => '52.3837057',
        ]);
        $p415 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Haderslev',
            'country' => 'Denmark',
            'longitude' => '9.4997871',
            'latitude' => '55.2500715',
        ]);
        $p416 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hagen',
            'country' => 'Germany',
            'longitude' => '7.473296',
            'latitude' => '51.3582945',
        ]);
        $p417 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hago',
            'country' => 'Netherlands',
            'longitude' => '1.18333',
            'latitude' => '9.8',
        ]);
        $p418 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Halberstadt',
            'country' => 'Germany',
            'longitude' => '11.0520563',
            'latitude' => '51.8953514',
        ]);
        $p419 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hallbergmoos',
            'country' => 'Germany',
            'longitude' => '11.7445128',
            'latitude' => '48.3182064',
        ]);
        $p420 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Halle',
            'country' => 'Germany',
            'longitude' => '11.9705452',
            'latitude' => '51.4825041',
        ]);
        $p421 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hamborn',
            'country' => 'Germany',
            'longitude' => '6.7725325',
            'latitude' => '51.5041215',
        ]);
        $p422 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hamburg',
            'country' => 'Germany',
            'longitude' => '10.000654',
            'latitude' => '53.550341',
        ]);
        $p423 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hämeenlinna',
            'country' => 'Finland',
            'longitude' => '24.46654',
            'latitude' => '60.9948584',
        ]);
        $p424 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hamelin',
            'country' => 'France',
            'longitude' => '-1.208893',
            'latitude' => '48.5437376',
        ]);
        $p425 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hamm',
            'country' => 'Germany',
            'longitude' => '7.815197',
            'latitude' => '51.6804093',
        ]);
        $p426 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hamme',
            'country' => 'Belgium',
            'longitude' => '4.1202841',
            'latitude' => '51.0881545',
        ]);
        $p427 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hamont-Achel',
            'country' => 'Belgium',
            'longitude' => '5.5128696',
            'latitude' => '51.2547636',
        ]);
        $p428 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hanau',
            'country' => 'Germany',
            'longitude' => '8.9168179',
            'latitude' => '50.1335542',
        ]);
        $p429 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Handforth',
            'country' => 'United Kingdom',
            'longitude' => '-2.2158251',
            'latitude' => '53.3501757',
        ]);
        $p430 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Handzame',
            'country' => 'Belgium',
            'longitude' => '2.9957587',
            'latitude' => '51.032128',
        ]);
        $p431 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hann. Münden',
            'country' => 'Germany',
            'longitude' => '9.6550096',
            'latitude' => '51.4161908',
        ]);
        $p432 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hanoi',
            'country' => 'Vietnam',
            'longitude' => '105.8544441',
            'latitude' => '21.0294498',
        ]);
        $p433 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hanover',
            'country' => 'Germany',
            'longitude' => '9.7385532',
            'latitude' => '52.3744779',
        ]);
        $p434 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Harmondsworth',
            'country' => 'United Kingdom',
            'longitude' => '-0.4755435',
            'latitude' => '51.4889317',
        ]);
        $p435 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Härnösand',
            'country' => 'Sweden',
            'longitude' => '17.9379914',
            'latitude' => '62.6323084',
        ]);
        $p436 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Harrow',
            'country' => 'United Kingdom',
            'longitude' => '-0.3372752',
            'latitude' => '51.5967688',
        ]);
        $p437 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Harsewinkel',
            'country' => 'Germany',
            'longitude' => '8.2252425',
            'latitude' => '51.9617153',
        ]);
        $p438 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hasselt',
            'country' => 'Belgium',
            'longitude' => '5.3378043',
            'latitude' => '50.9303735',
        ]);
        $p439 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hauberg',
            'country' => 'France',
            'longitude' => '7.4148059',
            'latitude' => '48.9017408',
        ]);
        $p440 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Havana',
            'country' => 'Cuba',
            'longitude' => '-82.3589631',
            'latitude' => '23.135305',
        ]);
        $p441 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Havlíčkův Brod',
            'country' => 'Czech Rep.',
            'longitude' => '15.5794883',
            'latitude' => '49.607079',
        ]);
        $p442 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hawthorn',
            'country' => 'Australia',
            'longitude' => '145.0317207',
            'latitude' => '-37.8244246',
        ]);
        $p443 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heemstede',
            'country' => 'Netherlands',
            'longitude' => '4.6180438',
            'latitude' => '52.3427475',
        ]);
        $p444 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heerlen',
            'country' => 'Netherlands',
            'longitude' => '5.9827952',
            'latitude' => '50.8762773',
        ]);
        $p445 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heide',
            'country' => 'Germany',
            'longitude' => '9.0929015',
            'latitude' => '54.1948456',
        ]);
        $p446 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heidelberg',
            'country' => 'Germany',
            'longitude' => '8.694724',
            'latitude' => '49.4093582',
        ]);
        $p447 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heidenheim',
            'country' => 'Germany',
            'longitude' => '10.152923',
            'latitude' => '48.6767637',
        ]);
        $p448 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heilbronn',
            'country' => 'Germany',
            'longitude' => '9.218655',
            'latitude' => '49.142291',
        ]);
        $p449 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heiligenstadt',
            'country' => 'Germany',
            'longitude' => '11.145879',
            'latitude' => '49.8788147',
        ]);
        $p450 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Helmond',
            'country' => 'Netherlands',
            'longitude' => '5.667109',
            'latitude' => '51.473568',
        ]);
        $p451 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Helmstedt',
            'country' => 'Germany',
            'longitude' => '11.0104702',
            'latitude' => '52.2277037',
        ]);
        $p452 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Helsingborg',
            'country' => 'Sweden',
            'longitude' => '12.7040684',
            'latitude' => '56.0441984',
        ]);
        $p453 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Helsingør',
            'country' => 'Denmark',
            'longitude' => '12.6136135',
            'latitude' => '56.0345277',
        ]);
        $p454 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Helsinki',
            'country' => 'Finland',
            'longitude' => '24.9425769',
            'latitude' => '60.1674098',
        ]);
        $p455 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Herborn',
            'country' => 'Germany',
            'longitude' => '8.3031741',
            'latitude' => '50.6831806',
        ]);
        $p456 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Herbstein',
            'country' => 'Germany',
            'longitude' => '9.347964',
            'latitude' => '50.5630452',
        ]);
        $p457 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Herford',
            'country' => 'Germany',
            'longitude' => '8.6711118',
            'latitude' => '52.1152245',
        ]);
        $p458 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Herrsching',
            'country' => 'Germany',
            'longitude' => '11.1703947',
            'latitude' => '47.9984622',
        ]);
        $p459 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Herzliya',
            'country' => 'Israel',
            'longitude' => '34.8309984',
            'latitude' => '32.1720339',
        ]);
        $p460 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Herzogenrath',
            'country' => 'Germany',
            'longitude' => '6.0950514',
            'latitude' => '50.8684545',
        ]);
        $p461 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Heusden',
            'country' => 'Netherlands',
            'longitude' => '5.1382012',
            'latitude' => '51.7335641',
        ]);
        $p462 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hilden',
            'country' => 'Germany',
            'longitude' => '6.9307271',
            'latitude' => '51.1674417',
        ]);
        $p463 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hildesheim',
            'country' => 'Germany',
            'longitude' => '9.9513046',
            'latitude' => '52.1521636',
        ]);
        $p464 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hiltrup',
            'country' => 'Germany',
            'longitude' => '7.6428337',
            'latitude' => '51.9025964',
        ]);
        $p465 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hilversum',
            'country' => 'Netherlands',
            'longitude' => '52.231587',
            'latitude' => '52.231587',
        ]);
        $p466 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hodonín',
            'country' => 'Czech Rep.',
            'longitude' => '17.1324031',
            'latitude' => '48.8492027',
        ]);
        $p467 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hof',
            'country' => 'Germany',
            'longitude' => '11.9178807',
            'latitude' => '50.3219015',
        ]);
        $p468 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Höganäs',
            'country' => 'Sweden',
            'longitude' => '12.4348403',
            'latitude' => '56.2830177',
        ]);
        $p469 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Holešov',
            'country' => 'Czech Rep.',
            'longitude' => '17.5786751',
            'latitude' => '49.333718',
        ]);
        $p470 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Holte',
            'country' => 'Denmark',
            'longitude' => '12.4687513',
            'latitude' => '55.8125143',
        ]);
        $p471 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Honesdale',
            'country' => 'United States',
            'longitude' => '-75.2587871',
            'latitude' => '41.5767552',
        ]);
        $p472 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Honolulu',
            'country' => 'United States',
            'longitude' => '-157.8556764',
            'latitude' => '21.304547',
        ]);
        $p473 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hoogstraten',
            'country' => 'Belgium',
            'longitude' => '4.7440656',
            'latitude' => '51.3957409',
        ]);
        $p474 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hoorn',
            'country' => 'Netherlands',
            'longitude' => '5.0677266',
            'latitude' => '52.6225454',
        ]);
        $p475 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hopewell',
            'country' => 'United States',
            'longitude' => '-77.2872001',
            'latitude' => '37.3043154',
        ]);
        $p476 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hottingen',
            'country' => 'Switzerland',
            'longitude' => '8.5550821',
            'latitude' => '47.3696799',
        ]);
        $p477 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Houten',
            'country' => 'Netherlands',
            'longitude' => '5.1612166',
            'latitude' => '52.0306156',
        ]);
        $p478 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hradec Králové',
            'country' => 'Czech Rep.',
            'longitude' => '15.832719',
            'latitude' => '50.2094963',
        ]);
        $p479 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Huis ter Heide',
            'country' => 'Netherlands',
            'longitude' => '6.4827062',
            'latitude' => '53.0211798',
        ]);
        $p480 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hull',
            'country' => 'United Kingdom',
            'longitude' => '12.4687513',
            'latitude' => '53.7435722',
        ]);
        $p481 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Huy',
            'country' => 'Belgium',
            'longitude' => '5.2408138',
            'latitude' => '50.5180856',
        ]);
        $p482 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Hyogo',
            'country' => 'Japan',
            'longitude' => '134.860666',
            'latitude' => '34.914934',
        ]);
        $p483 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Iași',
            'country' => 'Romania',
            'longitude' => '27.5836142',
            'latitude' => '47.1615341',
        ]);
        $p484 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ibbenbüren',
            'country' => 'Germany',
            'longitude' => '7.7151417',
            'latitude' => '52.2774772',
        ]);
        $p485 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'IJmuiden',
            'country' => 'Netherlands',
            'longitude' => '4.578006',
            'latitude' => '52.4542011',
        ]);
        $p486 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ilirska Bistrica',
            'country' => 'Slovenia',
            'longitude' => '14.2406655',
            'latitude' => '45.5715915',
        ]);
        $p487 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Illinois',
            'country' => 'United States',
            'longitude' => '-89.4337288',
            'latitude' => '40.0796606',
        ]);
        $p488 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Immensee',
            'country' => 'Switzerland',
            'longitude' => '8.4626759',
            'latitude' => '47.0968171',
        ]);
        $p489 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Indianapolis',
            'country' => 'United States',
            'longitude' => '-86.1583502',
            'latitude' => '39.7683331',
        ]);
        $p490 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ingelheim am Rhein',
            'country' => 'Germany',
            'longitude' => '8.0547274',
            'latitude' => '49.9752749',
        ]);
        $p491 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ingolstadt',
            'country' => 'Germany',
            'longitude' => '11.4250395',
            'latitude' => '48.7630165',
        ]);
        $p492 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Innsbruck',
            'country' => 'Austria',
            'longitude' => '11.3971372',
            'latitude' => '47.2695152',
        ]);
        $p493 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Inowroclaw',
            'country' => 'Poland',
            'longitude' => '18.2595624',
            'latitude' => '52.7952408',
        ]);
        $p494 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Iowa',
            'country' => 'United States',
            'longitude' => '-93.3122705',
            'latitude' => '41.9216734',
        ]);
        $p495 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Isle of Skye',
            'country' => 'United Kingdom',
            'longitude' => '-6.3019792',
            'latitude' => '57.363045',
        ]);
        $p496 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Istanbul',
            'country' => 'Turkey',
            'longitude' => '28.9651646',
            'latitude' => '41.0096334',
        ]);
        $p497 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Itzehoe',
            'country' => 'Germany',
            'longitude' => '9.5155854',
            'latitude' => '53.9250316',
        ]);
        $p498 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ivry-sur-Seine',
            'country' => 'France',
            'longitude' => '2.3872525',
            'latitude' => '48.8122302',
        ]);
        $p499 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ixelles',
            'country' => 'Belgium',
            'longitude' => '4.3668279',
            'latitude' => '50.8331141',
        ]);
        $p500 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Izabelin',
            'country' => 'Poland',
            'longitude' => '19.4530677',
            'latitude' => '52.7076808',
        ]);
        $p501 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jabbeke',
            'country' => 'Belgium',
            'longitude' => '3.0902954',
            'latitude' => '51.1846386',
        ]);
        $p502 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jablonec nad Nisou',
            'country' => 'Czech Rep.',
            'longitude' => '15.1710958',
            'latitude' => '50.7240899',
        ]);
        $p503 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jakarta',
            'country' => 'Indonesia',
            'longitude' => '106.827183',
            'latitude' => '-6.1753942',
        ]);
        $p504 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Järna',
            'country' => 'Sweden',
            'longitude' => '17.5681203',
            'latitude' => '59.0938437',
        ]);
        $p505 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jena',
            'country' => 'Germany',
            'longitude' => '11.5879359',
            'latitude' => '50.9281717',
        ]);
        $p506 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jerusalem',
            'country' => 'Israel',
            'longitude' => '35.2250786',
            'latitude' => '31.778345',
        ]);
        $p507 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jestetten',
            'country' => 'Germany',
            'longitude' => '8.56667',
            'latitude' => '47.65',
        ]);
        $p508 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jihlava',
            'country' => 'Czech Rep.',
            'longitude' => '15.5903065',
            'latitude' => '49.396064',
        ]);
        $p509 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jinan',
            'country' => 'China',
            'longitude' => '117.1140042',
            'latitude' => '36.6507007',
        ]);
        $p510 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jinočany',
            'country' => 'Czech Rep.',
            'longitude' => '14.2685364',
            'latitude' => '50.0328427',
        ]);
        $p511 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Johannesburg',
            'country' => 'South Africa',
            'longitude' => '28.049722',
            'latitude' => '-26.205',
        ]);
        $p512 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jyväskylä',
            'country' => 'Finland',
            'longitude' => '25.745951',
            'latitude' => '62.2393002',
        ]);
        $p513 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kaapstad',
            'country' => 'South Africa',
            'longitude' => '18.417396',
            'latitude' => '-33.928992',
        ]);
        $p514 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kaldenkirchen',
            'country' => 'Germany',
            'longitude' => '6.1979173',
            'latitude' => '51.3207251',
        ]);
        $p515 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kalisz',
            'country' => 'Poland',
            'longitude' => '18.0895358',
            'latitude' => '51.7624752',
        ]);
        $p516 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kalmthout',
            'country' => 'Belgium',
            'longitude' => '4.4763255',
            'latitude' => '51.3832723',
        ]);
        $p517 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kaltenkirchen',
            'country' => 'Germany',
            'longitude' => '9.9614889',
            'latitude' => '53.8371714',
        ]);
        $p518 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kampen',
            'country' => 'Netherlands',
            'longitude' => '5.8681695',
            'latitude' => '52.5762631',
        ]);
        $p519 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kaohsiung',
            'country' => 'Taiwan',
            'longitude' => '120.3120375',
            'latitude' => '22.6203348',
        ]);
        $p520 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kapellen',
            'country' => 'Belgium',
            'longitude' => '4.4312318',
            'latitude' => '51.332759',
        ]);
        $p521 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kaposvár',
            'country' => 'Hungary',
            'longitude' => '17.7886886',
            'latitude' => '46.3564692',
        ]);
        $p522 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Karachi',
            'country' => 'Pakistan',
            'longitude' => '67.0311286',
            'latitude' => '24.8667795',
        ]);
        $p523 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Karlovy Vary',
            'country' => 'Czech Rep.',
            'longitude' => '12.8710769',
            'latitude' => '50.2304694',
        ]);
        $p524 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Karlshamn',
            'country' => 'Sweden',
            'longitude' => '14.8631279',
            'latitude' => '56.1701723',
        ]);
        $p525 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Karlsruhe',
            'country' => 'Germany',
            'longitude' => '8.4034195',
            'latitude' => '49.0068705',
        ]);
        $p526 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kasel',
            'country' => 'Germany',
            'longitude' => '6.7328736',
            'latitude' => '49.7616107',
        ]);
        $p527 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kassel',
            'country' => 'Germany',
            'longitude' => '9.4924096',
            'latitude' => '51.3154546',
        ]);
        $p528 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kasterlee',
            'country' => 'Belgium',
            'longitude' => '4.9891821',
            'latitude' => '51.2489438',
        ]);
        $p529 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Katlijk',
            'country' => 'Netherlands',
            'longitude' => '6.0276119',
            'latitude' => '52.9385475',
        ]);
        $p530 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Katowice',
            'country' => 'Poland',
            'longitude' => '19.0215852',
            'latitude' => '50.2598987',
        ]);
        $p531 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kaunas',
            'country' => 'Lithuania',
            'longitude' => '23.9044817',
            'latitude' => '54.8982139',
        ]);
        $p532 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kävlinge',
            'country' => 'Sweden',
            'longitude' => '12.9014465',
            'latitude' => '55.7551333',
        ]);
        $p533 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kazan',
            'country' => 'Russia',
            'longitude' => '49.1242266',
            'latitude' => '55.7823547',
        ]);
        $p534 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kecskemét',
            'country' => 'Hungary',
            'longitude' => '19.6928133',
            'latitude' => '46.9080769',
        ]);
        $p535 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kefar Sava',
            'country' => 'Israel',
            'longitude' => '34.907459',
            'latitude' => '32.1773471',
        ]);
        $p536 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kempen',
            'country' => 'Germany',
            'longitude' => '6.4195011',
            'latitude' => '51.3642126',
        ]);
        $p537 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kempten',
            'country' => 'Germany',
            'longitude' => '10.3168835',
            'latitude' => '47.7267063',
        ]);
        $p538 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kent',
            'country' => 'United Kingdom',
            'longitude' => '0.7210362',
            'latitude' => '51.2070748',
        ]);
        $p539 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kevelaer',
            'country' => 'Germany',
            'longitude' => '6.2456273',
            'latitude' => '51.5802996',
        ]);
        $p540 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kharkiv',
            'country' => 'Ukraine',
            'longitude' => '36.2303893',
            'latitude' => '49.9902794',
        ]);
        $p541 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kiel',
            'country' => 'Germany',
            'longitude' => '10.135555',
            'latitude' => '54.3227085',
        ]);
        $p542 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kiev',
            'country' => 'Ukraine',
            'longitude' => '30.5241361',
            'latitude' => '50.4500336',
        ]);
        $p543 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kíla',
            'country' => 'Nigeria',
            'longitude' => '9.766667',
            'latitude' => '11.333333',
        ]);
        $p544 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Klagenfurt',
            'country' => 'Austria',
            'longitude' => '14.3079604',
            'latitude' => '46.6228162',
        ]);
        $p545 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kleve',
            'country' => 'Germany',
            'longitude' => '6.1313674',
            'latitude' => '51.7854839',
        ]);
        $p546 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Klodzko',
            'country' => 'Poland',
            'longitude' => '16.6551878',
            'latitude' => '50.438651',
        ]);
        $p547 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Klosterneuburg',
            'country' => 'Austria',
            'longitude' => '16.323756',
            'latitude' => '48.30499',
        ]);
        $p548 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Knokke-Heist',
            'country' => 'Belgium',
            'longitude' => '3.2884738',
            'latitude' => '51.3433866',
        ]);
        $p549 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Koblenz',
            'country' => 'Germany',
            'longitude' => '7.5943951',
            'latitude' => '50.3533278',
        ]);
        $p550 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kochel',
            'country' => 'Germany',
            'longitude' => '11.3714592',
            'latitude' => '47.660793',
        ]);
        $p551 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Königsberg',
            'country' => 'Russia',
            'longitude' => '20.5105838',
            'latitude' => '54.710128',
        ]);
        $p552 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Königstein im Taunus',
            'country' => 'Germany',
            'longitude' => '8.465271',
            'latitude' => '50.1818833',
        ]);
        $p553 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Konjic',
            'country' => 'Bosnia and Herz.',
            'longitude' => '17.9624801',
            'latitude' => '43.6534733',
        ]);
        $p554 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Konstanz',
            'country' => 'Germany',
            'longitude' => '9.1750718',
            'latitude' => '47.659216',
        ]);
        $p555 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kontich',
            'country' => 'Belgium',
            'longitude' => '4.4456359',
            'latitude' => '51.134377',
        ]);
        $p556 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Koog aan de Zaan',
            'country' => 'Netherlands',
            'longitude' => '4.7978833',
            'latitude' => '52.4616788',
        ]);
        $p557 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Koper',
            'country' => 'Burkina Faso',
            'longitude' => '-2.9290149',
            'latitude' => '11.0968195',
        ]);
        $p558 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Korntal-Münchingen',
            'country' => 'Germany',
            'longitude' => '9.1093609',
            'latitude' => '48.8404221',
        ]);
        $p559 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kornwestheim',
            'country' => 'Germany',
            'longitude' => '9.1873875',
            'latitude' => '48.8611498',
        ]);
        $p560 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kortenhoef',
            'country' => 'Netherlands',
            'longitude' => '5.0887489',
            'latitude' => '52.2350927',
        ]);
        $p561 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kortrijk',
            'country' => 'Belgium',
            'longitude' => '3.2659884',
            'latitude' => '50.8276429',
        ]);
        $p562 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Košice',
            'country' => 'Slovakia',
            'longitude' => '21.2496774',
            'latitude' => '48.7172272',
        ]);
        $p563 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kostelci nad Černými lesy',
            'country' => 'Czech Rep.',
            'longitude' => '14.5587259',
            'latitude' => '49.9219426',
        ]);
        $p564 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Koszalin',
            'country' => 'Poland',
            'longitude' => '16.17707',
            'latitude' => '54.19092',
        ]);
        $p565 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Köthen',
            'country' => 'Germany',
            'longitude' => '11.9666985',
            'latitude' => '51.7500048',
        ]);
        $p566 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Krakau',
            'country' => 'Poland',
            'longitude' => '19.9368564',
            'latitude' => '50.0619474',
        ]);
        $p567 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kralupy nad Vltavou',
            'country' => 'Czech Rep.',
            'longitude' => '14.3118883',
            'latitude' => '50.2421243',
        ]);
        $p568 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Krefeld',
            'country' => 'Germany',
            'longitude' => '6.5623343',
            'latitude' => '51.3331205',
        ]);
        $p569 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kroměříž',
            'country' => 'Czech Rep.',
            'longitude' => '17.3929804',
            'latitude' => '49.2984191',
        ]);
        $p570 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Krommenie',
            'country' => 'Netherlands',
            'longitude' => '4.7624764',
            'latitude' => '52.5070936',
        ]);
        $p571 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kronberg im Taunus',
            'country' => 'Germany',
            'longitude' => '8.5085855',
            'latitude' => '50.1796561',
        ]);
        $p572 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kruševac',
            'country' => 'Serbia',
            'longitude' => '21.326599',
            'latitude' => '43.5825653',
        ]);
        $p573 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kuala Lumpur',
            'country' => 'Malaysia',
            'longitude' => '101.6942371',
            'latitude' => '3.1516964',
        ]);
        $p574 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kückhoven',
            'country' => 'Germany',
            'longitude' => '6.3486291',
            'latitude' => '51.0613978',
        ]);
        $p575 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kufstein',
            'country' => 'Austria',
            'longitude' => '12.1692134',
            'latitude' => '47.582996',
        ]);
        $p576 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Küsnacht',
            'country' => 'Switzerland',
            'longitude' => '8.5830859',
            'latitude' => '47.3176276',
        ]);
        $p577 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kutná Hora',
            'country' => 'Czech Rep.',
            'longitude' => '15.2681123',
            'latitude' => '49.9486561',
        ]);
        $p578 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'La Grande-Motte',
            'country' => 'France',
            'longitude' => '4.0860137',
            'latitude' => '43.5602934',
        ]);
        $p579 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'La Jolla',
            'country' => 'United States',
            'longitude' => '-117.2716839',
            'latitude' => '32.83259',
        ]);
        $p580 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lagos',
            'country' => 'Nigeria',
            'longitude' => '3.3941795',
            'latitude' => '6.4550575',
        ]);
        $p581 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lahnstein',
            'country' => 'Germany',
            'longitude' => '7.6044602',
            'latitude' => '50.3090305',
        ]);
        $p582 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lahore',
            'country' => 'Pakistan',
            'longitude' => '74.3141775',
            'latitude' => '31.5656079',
        ]);
        $p583 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lahr',
            'country' => 'Germany',
            'longitude' => '6.2908889',
            'latitude' => '49.9572363',
        ]);
        $p584 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lanciano',
            'country' => 'Italy',
            'longitude' => '14.3907794',
            'latitude' => '42.2305316',
        ]);
        $p585 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Landeck',
            'country' => 'Austria',
            'longitude' => '10.4769905',
            'latitude' => '47.0365162',
        ]);
        $p586 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Langemark',
            'country' => 'Belgium',
            'longitude' => '2.9121731',
            'latitude' => '50.9101152',
        ]);
        $p587 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lanham',
            'country' => 'United States',
            'longitude' => '-76.8619166',
            'latitude' => '38.9670551',
        ]);
        $p588 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lantzville',
            'country' => 'Canada',
            'longitude' => '-124.0746545',
            'latitude' => '49.2507112',
        ]);
        $p589 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Laren',
            'country' => 'Netherlands',
            'longitude' => '5.216244',
            'latitude' => '52.2425314',
        ]);
        $p590 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'LASK',
            'country' => 'Slovakia',
            'longitude' => '21.85',
            'latitude' => '48.7',
        ]);
        $p591 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lauf an der Pegnitz',
            'country' => 'Germany',
            'longitude' => '11.2813381',
            'latitude' => '49.5118126',
        ]);
        $p592 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lausanne',
            'country' => 'Switzerland',
            'longitude' => '6.6327025',
            'latitude' => '46.5218269',
        ]);
        $p593 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Laverstock and Ford',
            'country' => 'United Kingdom',
            'longitude' => '-1.7626538',
            'latitude' => '51.087153',
        ]);
        $p594 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Le Chambon-sur-Lignon',
            'country' => 'France',
            'longitude' => '4.302941',
            'latitude' => '45.060809',
        ]);
        $p595 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leeuwarden',
            'country' => 'Netherlands',
            'longitude' => '5.8006909',
            'latitude' => '53.1996848',
        ]);
        $p596 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Legnica',
            'country' => 'Poland',
            'longitude' => '16.1603187',
            'latitude' => '51.2081617',
        ]);
        $p597 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leicester',
            'country' => 'United Kingdom',
            'longitude' => '-1.1330789',
            'latitude' => '52.6361398',
        ]);
        $p598 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leiden',
            'country' => 'Netherlands',
            'longitude' => '4.4811089',
            'latitude' => '52.1518157',
        ]);
        $p599 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leipzig',
            'country' => 'Germany',
            'longitude' => '12.3747329',
            'latitude' => '51.3406321',
        ]);
        $p600 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lelystad',
            'country' => 'Slovakia',
            'longitude' => '21.85',
            'latitude' => '48.7',
        ]);
        $p176 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lemgo',
            'country' => 'Germany',
            'longitude' => '8.9012894',
            'latitude' => '52.0280674',
        ]);
        $p177 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lendava',
            'country' => 'Slovenia',
            'longitude' => '16.4536925',
            'latitude' => '46.5622048',
        ]);
        $p178 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lengerich',
            'country' => 'Germany',
            'longitude' => '7.8508691',
            'latitude' => '52.1887731',
        ]);
        $p179 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leningrad',
            'country' => 'Russia',
            'longitude' => '30.316229',
            'latitude' => '59.938732',
        ]);

        $p600 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'León',
            'country' => 'Spain',
            'longitude' => '-5.97141510453998',
            'latitude' => '42.63414505',
        ]);

        $p601 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leopoldstadt',
            'country' => 'Austria',
            'longitude' => '16.4269481188755',
            'latitude' => '48.2006384',
        ]);

        $p602 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Les Ulis',
            'country' => 'France',
            'longitude' => '2.1701573',
            'latitude' => '48.681708',
        ]);

        $p603 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leuven',
            'country' => 'Belgium',
            'longitude' => '4.7005176',
            'latitude' => '50.8798438',
        ]);

        $p604 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Levallois-Perret',
            'country' => 'France',
            'longitude' => '2.2881683',
            'latitude' => '48.892956',
        ]);

        $p605 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Leverkusen',
            'country' => 'Germany',
            'longitude' => '7.0192196',
            'latitude' => '51.0459248',
        ]);

        $p606 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Levice',
            'country' => 'Slovakia',
            'longitude' => '8.155042',
            'latitude' => '44.538239',
        ]);

        $p607 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Levoča',
            'country' => 'Slovakia',
            'longitude' => '20.587339322577',
            'latitude' => '49.0628147',
        ]);

        $p608 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lexington',
            'country' => 'United States',
            'longitude' => '-84.4970393',
            'latitude' => '38.0464066',
        ]);

        $p609 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Libourne',
            'country' => 'France',
            'longitude' => '-0.2427217',
            'latitude' => '44.9133742',
        ]);

        $p610 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Liège',
            'country' => 'Belgium',
            'longitude' => '5.5796662',
            'latitude' => '50.6325574',
        ]);

        $p611 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lier',
            'country' => 'Belgium',
            'longitude' => '4.5715092',
            'latitude' => '51.1302138',
        ]);

        $p612 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lierskogen',
            'country' => 'Norway',
            'longitude' => '10.3304905',
            'latitude' => '59.8197653',
        ]);

        $p613 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lille',
            'country' => 'France',
            'longitude' => '3.057256',
            'latitude' => '50.62925',
        ]);

        $p614 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lima',
            'country' => 'Peru',
            'longitude' => '-77.042754',
            'latitude' => '-12.0463731',
        ]);

        $p615 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Limburg',
            'country' => 'Belgium',
            'longitude' => '6.0608726',
            'latitude' => '51.4427238',
        ]);

        $p616 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Linz',
            'country' => 'Austria',
            'longitude' => '14.28583',
            'latitude' => '48.30694',
        ]);

        $p617 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lisbon',
            'country' => 'Portugal',
            'longitude' => '-9.1393366',
            'latitude' => '38.7222524',
        ]);

        $p618 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Litomyšl',
            'country' => 'Czech Rep.',
            'longitude' => '16.3101243',
            'latitude' => '49.8725491',
        ]);

        $p619 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Liverpool',
            'country' => 'United Kingdom',
            'longitude' => '53.4083714',
            'latitude' => '53.4083714',
        ]);

        $p620 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ljubljana',
            'country' => 'Slovenia',
            'longitude' => '14.520009',
            'latitude' => '46.058357',
        ]);

        $p621 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Llandybie',
            'country' => 'United Kingdom',
            'longitude' => '-4.0065715',
            'latitude' => '51.8201909',
        ]);

        $p622 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Llandysul',
            'country' => 'United Kingdom',
            'longitude' => '-4.311766',
            'latitude' => '52.0427864',
        ]);

        $p623 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lleida',
            'country' => 'Spain',
            'longitude' => '0.6267842',
            'latitude' => '41.6147605',
        ]);

        $p624 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Locarno',
            'country' => 'Switzerland',
            'longitude' => '8.7954217',
            'latitude' => '46.1695112',
        ]);

        $p625 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lochem',
            'country' => 'Netherlands',
            'longitude' => '6.4155986',
            'latitude' => '52.1614115',
        ]);

        $p626 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Łódź',
            'country' => 'Poland',
            'longitude' => '19.4569911',
            'latitude' => '51.7687323',
        ]);

        $p627 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Łomża',
            'country' => 'Poland',
            'longitude' => '22.0727551',
            'latitude' => '53.1750699',
        ]);

        $p628 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'London',
            'country' => 'United Kingdom',
            'longitude' => '-0.1277583',
            'latitude' => '51.5073509',
        ]);

        $p629 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Los Angeles',
            'country' => 'United States',
            'longitude' => '-118.2436849',
            'latitude' => '34.0522342',
        ]);

        $p630 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lübeck',
            'country' => 'Germany',
            'longitude' => '10.684738',
            'latitude' => '53.866444',
        ]);

        $p631 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lublin',
            'country' => 'Poland',
            'longitude' => '22.567701',
            'latitude' => '51.247931',
        ]);

        $p632 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lucerne',
            'country' => 'Switzerland',
            'longitude' => '8.3054682',
            'latitude' => '47.0505452',
        ]);

        $p633 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lüdenscheid',
            'country' => 'Germany',
            'longitude' => '7.6395513',
            'latitude' => '51.218116',
        ]);

        $p634 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lund',
            'country' => 'Sweden',
            'longitude' => '13.176938',
            'latitude' => '55.704519',
        ]);

        $p635 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lüneburg',
            'country' => 'Germany',
            'longitude' => '10.4115179',
            'latitude' => '53.2464214',
        ]);

        $p636 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lütgendortmund',
            'country' => 'Germany',
            'longitude' => '7.33941864585368',
            'latitude' => '51.4980726',
        ]);

        $p637 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Luxembourg',
            'country' => 'Luxembourg',
            'longitude' => '6.129583',
            'latitude' => '49.815273',
        ]);

        $p638 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Luzarches',
            'country' => 'France',
            'longitude' => '2.421995',
            'latitude' => '49.112677',
        ]);

        $p639 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lviv',
            'country' => 'Ukraine',
            'longitude' => '24.029709',
            'latitude' => '49.839678',
        ]);

        $p640 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lyon',
            'country' => 'France',
            'longitude' => '4.835659',
            'latitude' => '45.764043',
        ]);

        $p641 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Lysaker',
            'country' => 'Norway',
            'longitude' => '10.6365628',
            'latitude' => '59.9130129',
        ]);

        $p642 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Maarssen',
            'country' => 'Netherlands',
            'longitude' => '5.0171019',
            'latitude' => '52.1319071',
        ]);

        $p643 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Maasbree',
            'country' => 'Netherlands',
            'longitude' => '6.0503002',
            'latitude' => '51.3584896',
        ]);

        $p644 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Maastricht',
            'country' => 'Netherlands',
            'longitude' => '5.6909725',
            'latitude' => '50.8513682',
        ]);

        $p645 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Madison',
            'country' => 'United States',
            'longitude' => '-89.3837613',
            'latitude' => '43.074761',
        ]);

        $p646 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Madras',
            'country' => 'India',
            'longitude' => '80.2707184',
            'latitude' => '13.0826802',
        ]);

        $p647 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Madrid',
            'country' => 'Spain',
            'longitude' => '-3.7037902',
            'latitude' => '40.4167754',
        ]);

        $p648 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Magdeburg',
            'country' => 'Germany',
            'longitude' => '11.6276237',
            'latitude' => '52.1205333',
        ]);

        $p649 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Magyarország',
            'country' => 'Hungary',
            'longitude' => '19.5060937',
            'latitude' => '47.1817585',
        ]);

        $p650 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Maine',
            'country' => 'United States',
            'longitude' => '-68.8590201',
            'latitude' => '45.709097',
        ]);

        $p651 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mainz',
            'country' => 'Germany',
            'longitude' => '8.2472526',
            'latitude' => '49.9928617',
        ]);

        $p652 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Majorca',
            'country' => 'Spain',
            'longitude' => '2.88043053264008',
            'latitude' => '39.6134018',
        ]);

        $p653 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Málaga',
            'country' => 'Spain',
            'longitude' => '-4.4216366',
            'latitude' => '36.7213028',
        ]);

        $p654 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Maldegem',
            'country' => 'Belgium',
            'longitude' => '3.44868',
            'latitude' => '51.2090702',
        ]);

        $p655 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Malmö',
            'country' => 'Sweden',
            'longitude' => '13.003822',
            'latitude' => '55.604981',
        ]);

        $p656 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Manchester',
            'country' => 'United Kingdom',
            'longitude' => '-2.2426305',
            'latitude' => '53.4807593',
        ]);

        $p657 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mannheim',
            'country' => 'Germany',
            'longitude' => '8.4660395',
            'latitude' => '49.4874592',
        ]);

        $p658 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mantua',
            'country' => 'Italy',
            'longitude' => '10.670616406113',
            'latitude' => '45.16936195',
        ]);

        $p659 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Marbach',
            'country' => 'Germany',
            'longitude' => '16.2621626',
            'latitude' => '48.326782',
        ]);

        $p660 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Marburg',
            'country' => 'Germany',
            'longitude' => '8.7757742',
            'latitude' => '50.8117327',
        ]);

        $p661 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Marcinelle',
            'country' => 'Belgium',
            'longitude' => '4.443759',
            'latitude' => '50.392286',
        ]);

        $p662 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Maribor',
            'country' => 'Slovenia',
            'longitude' => '15.64477',
            'latitude' => '46.555628',
        ]);

        $p663 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Marke',
            'country' => 'Belgium',
            'longitude' => '13.254543',
            'latitude' => '43.32926',
        ]);

        $p664 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Marl',
            'country' => 'Germany',
            'longitude' => '7.1060218',
            'latitude' => '51.6591234',
        ]);

        $p665 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Marseille',
            'country' => 'France',
            'longitude' => '5.36978',
            'latitude' => '43.296482',
        ]);

        $p666 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Martin',
            'country' => 'France',
            'longitude' => '-101.9190317',
            'latitude' => '32.2675039',
        ]);

        $p667 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Matosinhos',
            'country' => 'Portugal',
            'longitude' => '-8.6821998',
            'latitude' => '41.1806814',
        ]);

        $p668 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mechelen',
            'country' => 'Belgium',
            'longitude' => '4.4775362',
            'latitude' => '51.0258761',
        ]);

        $p669 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Medan',
            'country' => 'Indonesia',
            'longitude' => '98.662192',
            'latitude' => '3.654909',
        ]);

        $p670 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Medellín',
            'country' => 'Colombia',
            'longitude' => '-75.573553',
            'latitude' => '6.2443382',
        ]);

        $p671 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Meerbeke',
            'country' => 'Belgium',
            'longitude' => '3.694376',
            'latitude' => '51.12624',
        ]);

        $p672 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Meiringen',
            'country' => 'Switzerland',
            'longitude' => '8.1870934',
            'latitude' => '46.7285518',
        ]);

        $p673 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Meisenheim',
            'country' => 'Germany',
            'longitude' => '7.6700779',
            'latitude' => '49.706647',
        ]);

        $p674 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Meissen',
            'country' => 'Germany',
            'longitude' => '13.4704939',
            'latitude' => '51.1630871',
        ]);

        $p675 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Melbourne',
            'country' => 'Australia',
            'longitude' => '144.963056',
            'latitude' => '-37.813611',
        ]);

        $p676 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Melsungen',
            'country' => 'Germany',
            'longitude' => '9.5495677',
            'latitude' => '51.1276976',
        ]);

        $p677 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Memmingen',
            'country' => 'Germany',
            'longitude' => '10.181319',
            'latitude' => '47.9867696',
        ]);

        $p678 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Menden',
            'country' => 'Germany',
            'longitude' => '7.7953822',
            'latitude' => '51.43779',
        ]);

        $p679 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Meppel',
            'country' => 'Netherlands',
            'longitude' => '6.1937187',
            'latitude' => '52.6921234',
        ]);

        $p680 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Merksem',
            'country' => 'Belgium',
            'longitude' => '4.4485629',
            'latitude' => '51.2512626',
        ]);

        $p681 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Merrick',
            'country' => 'United States',
            'longitude' => '-98.0531937',
            'latitude' => '41.1650536',
        ]);

        $p682 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Merseburg',
            'country' => 'Germany',
            'longitude' => '11.996148',
            'latitude' => '51.3564413',
        ]);

        $p683 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mexico City',
            'country' => 'Mexico',
            'longitude' => '-99.133208',
            'latitude' => '19.4326077',
        ]);

        $p684 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Michigan',
            'country' => 'United States',
            'longitude' => '-85.6023643',
            'latitude' => '44.3148443',
        ]);

        $p685 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Middelburg',
            'country' => 'Netherlands',
            'longitude' => '3.610998',
            'latitude' => '51.4987962',
        ]);

        $p686 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Milan',
            'country' => 'Italy',
            'longitude' => '9.1859243',
            'latitude' => '45.4654219',
        ]);

        $p687 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Milwaukee',
            'country' => 'United States',
            'longitude' => '-87.922497',
            'latitude' => '43.0349931',
        ]);

        $p688 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Minden',
            'country' => 'Germany',
            'longitude' => '8.9168852',
            'latitude' => '52.2881045',
        ]);

        $p689 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Minneapolis',
            'country' => 'United States',
            'longitude' => '-93.2650108',
            'latitude' => '44.977753',
        ]);

        $p690 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Minsk',
            'country' => 'Belarus',
            'longitude' => '27.5615244',
            'latitude' => '53.9045398',
        ]);

        $p691 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Miskolc',
            'country' => 'Hungary',
            'longitude' => '20.7784384',
            'latitude' => '48.1034775',
        ]);

        $p692 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Modautal',
            'country' => 'Germany',
            'longitude' => '8.72083',
            'latitude' => '49.7606',
        ]);

        $p693 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Modena',
            'country' => 'Italy',
            'longitude' => '10.9359608705307',
            'latitude' => '44.5384728',
        ]);

        $p694 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mödling',
            'country' => 'Austria',
            'longitude' => '16.2833526',
            'latitude' => '48.0855922',
        ]);

        $p695 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Molenhoek',
            'country' => 'Netherlands',
            'longitude' => '5.8699691',
            'latitude' => '51.7650181',
        ]);

        $p696 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Monaco',
            'country' => 'France',
            'longitude' => '7.4246158',
            'latitude' => '43.7384176',
        ]);

        $p697 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mönchaltorf',
            'country' => 'Switzerland',
            'longitude' => '8.7222749',
            'latitude' => '47.31279',
        ]);

        $p698 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mönchengladbach',
            'country' => 'Germany',
            'longitude' => '6.4428041',
            'latitude' => '51.1804572',
        ]);

        $p699 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mons',
            'country' => 'Belgium',
            'longitude' => '3.956659',
            'latitude' => '50.4542408',
        ]);

        $p700 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Montpellier',
            'country' => 'France',
            'longitude' => '3.876716',
            'latitude' => '43.610769',
        ]);

        $p701 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Montreal',
            'country' => 'Canada',
            'longitude' => '-73.567256',
            'latitude' => '45.5016889',
        ]);

        $p702 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Montreuil',
            'country' => 'France',
            'longitude' => '1.7631125',
            'latitude' => '50.4638918',
        ]);

        $p703 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Montricher',
            'country' => 'Switzerland',
            'longitude' => '6.375822',
            'latitude' => '46.6001762',
        ]);

        $p704 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Moos',
            'country' => 'Italy',
            'longitude' => '12.9624718',
            'latitude' => '48.7520542',
        ]);

        $p705 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Moos in Passeier',
            'country' => 'Italy',
            'longitude' => '11.1672933',
            'latitude' => '46.8318323',
        ]);

        $p706 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Moravská Ostrava',
            'country' => 'Czech Rep.',
            'longitude' => '18.2820797',
            'latitude' => '49.8343765',
        ]);

        $p707 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Morlanwelz',
            'country' => 'Belgium',
            'longitude' => '4.240632',
            'latitude' => '50.449024',
        ]);

        $p708 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Moscow',
            'country' => 'Russia',
            'longitude' => '37.6173',
            'latitude' => '55.755826',
        ]);

        $p709 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Most',
            'country' => 'Czech Rep.',
            'longitude' => '13.6329122',
            'latitude' => '50.5015549',
        ]);

        $p710 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mostar',
            'country' => 'Bosnia and Herz.',
            'longitude' => '17.8075104',
            'latitude' => '43.3424943',
        ]);

        $p711 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mühlhausen',
            'country' => 'Germany',
            'longitude' => '10.4760776072664',
            'latitude' => '51.22444175',
        ]);

        $p712 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Muiderberg',
            'country' => 'Netherlands',
            'longitude' => '5.1165375',
            'latitude' => '52.3263049',
        ]);

        $p713 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mülheim',
            'country' => 'Germany',
            'longitude' => '6.8845226',
            'latitude' => '51.4185682',
        ]);

        $p714 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Mulhouse',
            'country' => 'France',
            'longitude' => '7.3389275',
            'latitude' => '47.7467',
        ]);

        $p715 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Munich',
            'country' => 'Germany',
            'longitude' => '11.5819805',
            'latitude' => '48.1351253',
        ]);

        $p716 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Münsingen',
            'country' => 'Germany',
            'longitude' => '7.5627528',
            'latitude' => '46.8746813',
        ]);

        $p717 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Münster',
            'country' => 'Germany',
            'longitude' => '7.6251879',
            'latitude' => '51.9625101',
        ]);

        $p718 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Murcia',
            'country' => 'Spain',
            'longitude' => '-1.1306544',
            'latitude' => '37.9922399',
        ]);

        $p719 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Murnau',
            'country' => 'Germany',
            'longitude' => '11.2011903',
            'latitude' => '47.6778816',
        ]);

        $p720 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Murska Sobota',
            'country' => 'Slovenia',
            'longitude' => '16.1655256',
            'latitude' => '46.6624644',
        ]);

        $p721 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Naarden',
            'country' => 'Netherlands',
            'longitude' => '5.1604238',
            'latitude' => '52.2952549',
        ]);

        $p722 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nachod',
            'country' => 'Czech Rep.',
            'longitude' => '16.1630918',
            'latitude' => '50.4167811',
        ]);

        $p723 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Næstved',
            'country' => 'Denmark',
            'longitude' => '11.7674102',
            'latitude' => '55.2328252',
        ]);

        $p724 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nagasaki',
            'country' => 'Japan',
            'longitude' => '129.877667',
            'latitude' => '32.7502856',
        ]);

        $p725 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Namur',
            'country' => 'Belgium',
            'longitude' => '4.873253',
            'latitude' => '50.467966',
        ]);

        $p726 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nanjing',
            'country' => 'China',
            'longitude' => '118.796877',
            'latitude' => '32.060255',
        ]);

        $p727 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nantes',
            'country' => 'France',
            'longitude' => '-1.553621',
            'latitude' => '47.218371',
        ]);

        $p728 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Napoli',
            'country' => 'Italy',
            'longitude' => '-78.8919812',
            'latitude' => '42.199784',
        ]);

        $p729 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Naumburg',
            'country' => 'Germany',
            'longitude' => '11.8099186',
            'latitude' => '51.1525648',
        ]);

        $p730 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neerlandia',
            'country' => 'Canada',
            'longitude' => '-114.3768552',
            'latitude' => '54.3193959',
        ]);

        $p731 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neheim',
            'country' => 'Germany',
            'longitude' => '7.9607716',
            'latitude' => '51.453022',
        ]);

        $p732 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nesøya',
            'country' => 'Norway',
            'longitude' => '11.0288924574754',
            'latitude' => '59.2629302',
        ]);

        $p733 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nettetal',
            'country' => 'Germany',
            'longitude' => '6.2364082',
            'latitude' => '51.3066628',
        ]);

        $p734 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neuchâtel',
            'country' => 'Switzerland',
            'longitude' => '6.930359',
            'latitude' => '46.989879',
        ]);

        $p735 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neudamm',
            'country' => 'Poland',
            'longitude' => '14.7014522',
            'latitude' => '52.7396681',
        ]);

        $p736 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neuenstadt',
            'country' => 'Switzerland',
            'longitude' => '7.0927997',
            'latitude' => '47.0637688',
        ]);

        $p737 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neuhausen',
            'country' => 'Switzerland',
            'longitude' => '8.6197347',
            'latitude' => '47.6811644',
        ]);

        $p738 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neu-Isenburg',
            'country' => 'Germany',
            'longitude' => '8.6952638',
            'latitude' => '50.0522076',
        ]);

        $p739 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neukirchen',
            'country' => 'Germany',
            'longitude' => '12.867549',
            'latitude' => '50.779898',
        ]);

        $p740 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neumünster',
            'country' => 'Germany',
            'longitude' => '9.9815377',
            'latitude' => '54.0757442',
        ]);

        $p741 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neundorf',
            'country' => 'Belgium',
            'longitude' => '11.7684958',
            'latitude' => '50.6013998',
        ]);

        $p742 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neunkirchen',
            'country' => 'Germany',
            'longitude' => '6.5564888',
            'latitude' => '49.3533493',
        ]);

        $p743 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neuried',
            'country' => 'Germany',
            'longitude' => '7.8183387',
            'latitude' => '48.4670593',
        ]);

        $p744 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neuss',
            'country' => 'Germany',
            'longitude' => '6.6879511',
            'latitude' => '51.2041968',
        ]);

        $p745 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neustadt',
            'country' => 'Germany',
            'longitude' => '10.8186738',
            'latitude' => '54.1029898',
        ]);

        $p746 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Neuwied',
            'country' => 'Germany',
            'longitude' => '7.4664546',
            'latitude' => '50.4361866',
        ]);

        $p747 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'New Brunswick',
            'country' => 'Canada',
            'longitude' => '-66.750183',
            'latitude' => '46.500283',
        ]);

        $p748 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'New Delhi',
            'country' => 'India',
            'longitude' => '77.2090212',
            'latitude' => '28.6139391',
        ]);

        $p749 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'New Hampshire',
            'country' => 'United States',
            'longitude' => '-71.6553992',
            'latitude' => '43.4849133',
        ]);

        $p750 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'New Haven',
            'country' => 'United States',
            'longitude' => '-72.9278835',
            'latitude' => '41.308274',
        ]);

        $p751 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'New Milford',
            'country' => 'United States',
            'longitude' => '-89.0566993159416',
            'latitude' => '42.1798043',
        ]);

        $p752 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'New York',
            'country' => 'United States',
            'longitude' => '-74.0059413',
            'latitude' => '40.7127837',
        ]);

        $p753 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Newcastle-upon Tyne',
            'country' => 'United Kingdom',
            'longitude' => '-1.6131572',
            'latitude' => '54.9738474',
        ]);

        $p754 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nieuwkoop',
            'country' => 'Netherlands',
            'longitude' => '4.777359',
            'latitude' => '52.1500559',
        ]);

        $p755 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nijkerk',
            'country' => 'Netherlands',
            'longitude' => '5.4835625',
            'latitude' => '52.2224835',
        ]);

        $p756 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nijmwegen',
            'country' => 'Netherlands',
            'longitude' => '5.8372264',
            'latitude' => '51.8125626',
        ]);

        $p757 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nijverdal',
            'country' => 'Netherlands',
            'longitude' => '6.4627523',
            'latitude' => '52.3638863',
        ]);

        $p758 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nordhastedt',
            'country' => 'Germany',
            'longitude' => '9.1797518',
            'latitude' => '54.1722571',
        ]);

        $p759 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nordhorn',
            'country' => 'Germany',
            'longitude' => '7.063642',
            'latitude' => '52.431277',
        ]);

        $p760 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nördlingen',
            'country' => 'Germany',
            'longitude' => '9.1829321',
            'latitude' => '48.7758459',
        ]);

        $p761 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Normal',
            'country' => 'United States',
            'longitude' => '-89.451263',
            'latitude' => '39.739496',
        ]);

        $p762 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Norman',
            'country' => 'United States',
            'longitude' => '-97.5170536',
            'latitude' => '35.4729886',
        ]);

        $p763 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Norrköping',
            'country' => 'Sweden',
            'longitude' => '16.192421',
            'latitude' => '58.587745',
        ]);

        $p764 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Northampton',
            'country' => 'United Kingdom',
            'longitude' => '-72.6412013',
            'latitude' => '42.3250896',
        ]);

        $p765 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nottingham',
            'country' => 'United Kingdom',
            'longitude' => '-1.1581086',
            'latitude' => '52.9547832',
        ]);

        $p766 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nova Gorica',
            'country' => 'Slovenia',
            'longitude' => '13.6474706',
            'latitude' => '45.9580549',
        ]);

        $p767 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Novara',
            'country' => 'Italy',
            'longitude' => '-71.0397778',
            'latitude' => '42.2583124',
        ]);

        $p768 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Novi Ligure',
            'country' => 'Italy',
            'longitude' => '-73.989308',
            'latitude' => '40.741895',
        ]);

        $p769 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Novi Sad',
            'country' => 'Serbia',
            'longitude' => '19.8451756',
            'latitude' => '45.2551338',
        ]);

        $p770 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Novo mesto',
            'country' => 'Slovenia',
            'longitude' => '15.1696684',
            'latitude' => '45.8040475',
        ]);

        $p771 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nový Bydžov',
            'country' => 'Czech Rep.',
            'longitude' => '15.4907692',
            'latitude' => '50.2417701',
        ]);

        $p772 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Novy Jicin',
            'country' => 'Czech Rep.',
            'longitude' => '18.0102584',
            'latitude' => '49.594881',
        ]);

        $p773 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nuremberg',
            'country' => 'Germany',
            'longitude' => '11.077298',
            'latitude' => '49.453872',
        ]);

        $p774 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nyíregyháza',
            'country' => 'Hungary',
            'longitude' => '21.7167982',
            'latitude' => '47.9557802',
        ]);

        $p775 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Nykøbing Sjælland',
            'country' => 'Denmark',
            'longitude' => '11.6689532',
            'latitude' => '55.9233493',
        ]);

        $p776 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oakland',
            'country' => 'United States',
            'longitude' => '-122.192887',
            'latitude' => '37.78296',
        ]);

        $p777 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oberhausen',
            'country' => 'Germany',
            'longitude' => '6.8637765',
            'latitude' => '51.4963341',
        ]);

        $p778 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oberlin',
            'country' => 'United States',
            'longitude' => '-82.2173786',
            'latitude' => '41.2939386',
        ]);

        $p779 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oberursel',
            'country' => 'Germany',
            'longitude' => '8.580452',
            'latitude' => '50.2005518',
        ]);

        $p780 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Odense',
            'country' => 'Denmark',
            'longitude' => '10.40237',
            'latitude' => '55.403756',
        ]);

        $p781 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Offenbach',
            'country' => 'Germany',
            'longitude' => '8.781975',
            'latitude' => '50.095026',
        ]);

        $p782 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ohio',
            'country' => 'United States',
            'longitude' => '-82.907123',
            'latitude' => '40.4172871',
        ]);

        $p783 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ohrid',
            'country' => 'Macedonia',
            'longitude' => '20.8016481',
            'latitude' => '41.1230977',
        ]);

        $p784 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oława',
            'country' => 'Poland',
            'longitude' => '17.2957066',
            'latitude' => '50.9431901',
        ]);

        $p785 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Old Chatham',
            'country' => 'United States',
            'longitude' => '-73.5617812',
            'latitude' => '42.4406387',
        ]);

        $p786 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oldenburg',
            'country' => 'Germany',
            'longitude' => '8.2145521',
            'latitude' => '53.1434501',
        ]);

        $p787 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Olomouc',
            'country' => 'Czech Rep.',
            'longitude' => '17.2508787',
            'latitude' => '49.593778',
        ]);

        $p788 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Olsztyn',
            'country' => 'Poland',
            'longitude' => '20.476507',
            'latitude' => '53.7766839',
        ]);

        $p789 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Olten',
            'country' => 'Switzerland',
            'longitude' => '7.903787',
            'latitude' => '47.3496571',
        ]);

        $p790 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oostburg',
            'country' => 'Netherlands',
            'longitude' => '43.6227748',
            'latitude' => '43.6227748',
        ]);

        $p791 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oosterhesselen',
            'country' => 'Netherlands',
            'longitude' => '6.7173263',
            'latitude' => '52.757589',
        ]);

        $p792 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Opava',
            'country' => 'Czech Rep.',
            'longitude' => '17.9024174',
            'latitude' => '49.9389004',
        ]);

        $p793 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Opladen',
            'country' => 'Germany',
            'longitude' => '7.0027715',
            'latitude' => '51.0668849',
        ]);

        $p794 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Opole',
            'country' => 'Poland',
            'longitude' => '17.9236408',
            'latitude' => '50.6668184',
        ]);

        $p795 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oppenheim',
            'country' => 'Poland',
            'longitude' => '8.3548557',
            'latitude' => '49.8527604',
        ]);

        $p796 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Or Yehuda',
            'country' => 'Israel',
            'longitude' => '34.8523936',
            'latitude' => '32.0309712',
        ]);

        $p797 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oranienburg',
            'country' => 'Germany',
            'longitude' => '13.2366809',
            'latitude' => '52.7537284',
        ]);

        $p798 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Örebro',
            'country' => 'Sweden',
            'longitude' => '15.2151181',
            'latitude' => '59.2747287',
        ]);

        $p799 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Örnsköldsvik',
            'country' => 'Sweden',
            'longitude' => '18.7166166',
            'latitude' => '63.2900474',
        ]);

        $p800 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ort',
            'country' => 'Austria',
            'longitude' => '16.7017163',
            'latitude' => '48.1486658',
        ]);

        $p801 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oschatz',
            'country' => 'Germany',
            'longitude' => '13.1082637',
            'latitude' => '51.297984',
        ]);

        $p802 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Osijek',
            'country' => 'Croatia',
            'longitude' => '18.6953593',
            'latitude' => '45.5548753',
        ]);

        $p803 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oslo',
            'country' => 'Norway',
            'longitude' => '10.7389701',
            'latitude' => '59.9133301',
        ]);

        $p804 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Osnabrück',
            'country' => 'Germany',
            'longitude' => '8.049741',
            'latitude' => '52.266837',
        ]);

        $p805 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ostende',
            'country' => 'Belgium',
            'longitude' => '2.919496',
            'latitude' => '51.2258565',
        ]);

        $p806 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Osterhever',
            'country' => 'Germany',
            'longitude' => '8.78333',
            'latitude' => '54.3833',
        ]);

        $p807 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ostfildern',
            'country' => 'Germany',
            'longitude' => '9.2630693',
            'latitude' => '48.7178603',
        ]);

        $p808 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ostrava',
            'country' => 'Norway',
            'longitude' => '18.2820084',
            'latitude' => '49.8349139',
        ]);

        $p809 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oswiecim',
            'country' => 'Poland',
            'longitude' => '19.2214053',
            'latitude' => '50.0382443',
        ]);

        $p810 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ottensheim',
            'country' => 'Austria',
            'longitude' => '14.1757273',
            'latitude' => '48.3318812',
        ]);

        $p811 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oude Wetering',
            'country' => 'Netherlands',
            'longitude' => '6.1936185',
            'latitude' => '52.4287223',
        ]);

        $p812 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oude-God',
            'country' => 'Belgium',
            'longitude' => '4.450632572174072',
            'latitude' => '51.17028045654297',
        ]);

        $p813 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oudehaske',
            'country' => 'Netherlands',
            'longitude' => '5.873283',
            'latitude' => '52.9621177',
        ]);

        $p814 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oudenaarde',
            'country' => 'Belgium',
            'longitude' => '3.6073049',
            'latitude' => '50.8475306',
        ]);

        $p815 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Overijse',
            'country' => 'Belgium',
            'longitude' => '4.5351806',
            'latitude' => '50.7701622',
        ]);

        $p816 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Owing Mills',
            'country' => 'United States',
            'longitude' => '-106.36586',
            'latitude' => '42.84052',
        ]);

        $p817 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Oxford',
            'country' => 'United Kingdom',
            'longitude' => '-1.2578499',
            'latitude' => '51.7520131',
        ]);

        $p818 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Paderborn',
            'country' => 'Netherlands',
            'longitude' => '8.7648698',
            'latitude' => '51.7189596',
        ]);

        $p819 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Padua',
            'country' => 'Belgium',
            'longitude' => '11.8734455',
            'latitude' => '45.4077172',
        ]);

        $p815 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Paisley',
            'country' => 'United Kingdom',
            'longitude' => '-4.4239646',
            'latitude' => '55.8455828',
        ]);

        $p816 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Paju',
            'country' => 'Korea',
            'longitude' => '126.7801502',
            'latitude' => '37.7598955',
        ]);

        $p817 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Palermo',
            'country' => 'Italy',
            'longitude' => '13.3524434',
            'latitude' => '38.1112268',
        ]);

        $p818 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pápa',
            'country' => 'Hungary',
            'longitude' => '17.4705293',
            'latitude' => '47.3261087',
        ]);

        $p819 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Paramaribo',
            'country' => 'Suriname',
            'longitude' => '-55.1770432',
            'latitude' => '5.8216091',
        ]);

        $p820 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Paris',
            'country' => 'France',
            'longitude' => '2.3514616',
            'latitude' => '48.8566969',
        ]);

        $p821 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Parma',
            'country' => 'Italy',
            'longitude' => '10.3280833',
            'latitude' => '44.8013678',
        ]);

        $p822 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pas-de-Calais',
            'country' => 'France',
            'longitude' => '2.2589643001556396',
            'latitude' => '50.513221740722656',
        ]);

        $p823 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pasian di Prato',
            'country' => 'Italy',
            'longitude' => '13.1875972',
            'latitude' => '46.0485134',
        ]);

        $p824 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Passau',
            'country' => 'Germany',
            'longitude' => '13.4609744',
            'latitude' => '48.5748229',
        ]);

        $p825 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Patti',
            'country' => 'Italy',
            'longitude' => '14.9648163',
            'latitude' => '38.1389007',
        ]);

        $p826 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pavona',
            'country' => 'Italy',
            'longitude' => '12.6116054',
            'latitude' => '41.7246356',
        ]);

        $p827 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pazin',
            'country' => 'Croatia',
            'longitude' => '13.9349664',
            'latitude' => '45.2387842',
        ]);

        $p828 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pécs',
            'country' => 'Hungary',
            'longitude' => '18.2280746',
            'latitude' => '46.0763222',
        ]);

        $p829 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pelpin',
            'country' => 'Poland',
            'longitude' => '21.5708333',
            'latitude' => '50.545',
        ]);

        $p830 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Perugia',
            'country' => 'Italy',
            'longitude' => '12.4029962',
            'latitude' => '43.1070321',
        ]);

        $p831 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Petrovec',
            'country' => 'Croatia',
            'longitude' => '16.2650048',
            'latitude' => '45.5041105',
        ]);

        $p832 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pfaffenhoven',
            'country' => 'Germany',
            'longitude' => '11.4250395',
            'latitude' => '48.7630165',
        ]);

        $p833 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pforzheim',
            'country' => 'Germany',
            'longitude' => '8.7029532',
            'latitude' => '48.8908846',
        ]);

        $p834 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Philadelphia',
            'country' => 'United States',
            'longitude' => '-75.1635262',
            'latitude' => '39.9527237',
        ]);

        $p835 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pilsen',
            'country' => 'Czech Rep.',
            'longitude' => '13.3775249',
            'latitude' => '49.7477415',
        ]);

        $p836 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pinneberg',
            'country' => 'Germany',
            'longitude' => '9.6979598',
            'latitude' => '53.7278939',
        ]);

        $p837 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pirmasens',
            'country' => 'Germany',
            'longitude' => '7.6087847',
            'latitude' => '49.1996961',
        ]);

        $p838 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pistoia',
            'country' => 'Italy',
            'longitude' => '10.8687081',
            'latitude' => '43.9740957',
        ]);

        $p839 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Plauen',
            'country' => 'Germany',
            'longitude' => '12.1346523',
            'latitude' => '50.4950632',
        ]);

        $p840 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pleven',
            'country' => 'Bulgaria',
            'longitude' => '24.6180123',
            'latitude' => '43.409022',
        ]);

        $p841 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Plovdiv',
            'country' => 'Bulgaria',
            'longitude' => '24.7499297',
            'latitude' => '42.1418541',
        ]);

        $p842 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Podgorica',
            'country' => 'Montenegro',
            'longitude' => '19.2621081',
            'latitude' => '42.4415238',
        ]);

        $p843 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pointe-a-Pitre',
            'country' => 'France',
            'longitude' => '-61.5334077',
            'latitude' => '16.2408636',
        ]);

        $p844 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pomona',
            'country' => 'United States',
            'longitude' => '-117.7517496',
            'latitude' => '34.0553813',
        ]);

        $p845 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Poperinge',
            'country' => 'Belgium',
            'longitude' => '2.7124996',
            'latitude' => '50.8525797',
        ]);

        $p846 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Port Elizabeth',
            'country' => 'South Africa',
            'longitude' => '25.6207519',
            'latitude' => '-33.9617051',
        ]);

        $p847 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Port Townsend',
            'country' => 'United States',
            'longitude' => '-122.7679629',
            'latitude' => '48.1185325',
        ]);

        $p848 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Portland',
            'country' => 'United States',
            'longitude' => '-122.6741949',
            'latitude' => '45.5202471',
        ]);

        $p849 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Porto',
            'country' => 'Portugal',
            'longitude' => '-8.6107884',
            'latitude' => '41.1494512',
        ]);

        $p850 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Portree',
            'country' => 'United Kingdom',
            'longitude' => '-6.194446',
            'latitude' => '57.4130532',
        ]);

        $p851 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pörtschach',
            'country' => 'Austria',
            'longitude' => '14.464887',
            'latitude' => '47.0278959',
        ]);

        $p852 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Porvoo',
            'country' => 'Finland',
            'longitude' => '25.6604862',
            'latitude' => '60.3953913',
        ]);

        $p853 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pößneck',
            'country' => 'Germany',
            'longitude' => '11.5953247',
            'latitude' => '50.694735',
        ]);

        $p854 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Potsdam',
            'country' => 'Germany',
            'longitude' => '13.0591397',
            'latitude' => '52.4009309',
        ]);

        $p855 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Poznań',
            'country' => 'Poland',
            'longitude' => '16.9335199',
            'latitude' => '52.4082663',
        ]);

        $p856 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Prague',
            'country' => 'Czech Rep.',
            'longitude' => '14.4212535',
            'latitude' => '50.0874654',
        ]);

        $p857 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Preddvor',
            'country' => 'Slovenia',
            'longitude' => '14.42191',
            'latitude' => '46.3021918',
        ]);

        $p858 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Prerov',
            'country' => 'Czech Rep.',
            'longitude' => '17.4508621',
            'latitude' => '49.4553775',
        ]);

        $p859 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Prešov',
            'country' => 'Slovakia',
            'longitude' => '21.2462788',
            'latitude' => '48.9959425',
        ]);

        $p860 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Preston',
            'country' => 'United Kingdom',
            'longitude' => '-2.6992717',
            'latitude' => '53.7593363',
        ]);

        $p861 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Pretoria',
            'country' => 'South Africa',
            'longitude' => '28.1879444',
            'latitude' => '-25.7459374',
        ]);

        $p862 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Príbram',
            'country' => 'Czech Rep.',
            'longitude' => '14.0103663',
            'latitude' => '49.6901444',
        ]);

        $p863 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Prien',
            'country' => 'Germany',
            'longitude' => '12.3455493',
            'latitude' => '47.8541669',
        ]);

        $p864 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Princeton',
            'country' => 'United States',
            'longitude' => '-74.6592958',
            'latitude' => '40.3492744',
        ]);

        $p865 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Prishtina',
            'country' => 'Serbia',
            'longitude' => '21.1640849',
            'latitude' => '42.6638771',
        ]);

        $p866 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Prostejov',
            'country' => 'Czech Rep.',
            'longitude' => '17.1117979',
            'latitude' => '49.4721467',
        ]);

        $p867 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Puna',
            'country' => 'Indonesia',
            'longitude' => '124.4564168',
            'latitude' => '-9.7198062',
        ]);

        $p868 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Purmerend',
            'country' => 'Germany',
            'longitude' => '4.96442',
            'latitude' => '52.4997208',
        ]);

        $p869 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Quebec',
            'country' => 'Canada',
            'longitude' => '-71.8258668',
            'latitude' => '52.4760892',
        ]);

        $p870 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Quedlinburg',
            'country' => 'Germany',
            'longitude' => '11.1519933',
            'latitude' => '51.7855428',
        ]);

        $p871 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rabat',
            'country' => 'Morocco',
            'longitude' => '-6.834543',
            'latitude' => '34.022405',
        ]);

        $p872 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Raciborz',
            'country' => 'Poland',
            'longitude' => '18.2196766',
            'latitude' => '50.0917343',
        ]);

        $p873 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Radovljica',
            'country' => 'Slovenia',
            'longitude' => '14.1720227',
            'latitude' => '46.343509',
        ]);

        $p874 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rákosszentmihály',
            'country' => 'Hungary',
            'longitude' => '19.1703355',
            'latitude' => '47.5272414',
        ]);

        $p875 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ramallah',
            'country' => 'Palestine',
            'longitude' => '35.1951741',
            'latitude' => '31.9030821',
        ]);

        $p876 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ranchi',
            'country' => 'India',
            'longitude' => '85.3250132',
            'latitude' => '23.3700354',
        ]);

        $p877 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Randers',
            'country' => 'Denmark',
            'longitude' => '10.0891444',
            'latitude' => '56.4800019',
        ]);

        $p878 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rasquera',
            'country' => 'Spain',
            'longitude' => '0.5988478',
            'latitude' => '41.003625',
        ]);

        $p879 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rastatt',
            'country' => 'Germany',
            'longitude' => '8.2088088',
            'latitude' => '48.8574209',
        ]);

        $p880 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ratingen',
            'country' => 'Germany',
            'longitude' => '6.8493503',
            'latitude' => '51.2973261',
        ]);

        $p881 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ravensburg',
            'country' => 'Germany',
            'longitude' => '9.612468',
            'latitude' => '47.7811014',
        ]);

        $p882 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reading',
            'country' => 'United Kingdom',
            'longitude' => '-0.9836342',
            'latitude' => '51.4514953',
        ]);

        $p883 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Recklinghausen',
            'country' => 'Germany',
            'longitude' => '7.1978546',
            'latitude' => '51.6143815',
        ]);

        $p884 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Regensburg',
            'country' => 'Germany',
            'longitude' => '12.0974869',
            'latitude' => '49.0195333',
        ]);

        $p885 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reggio Emilia',
            'country' => 'Italy',
            'longitude' => '10.5947968',
            'latitude' => '44.608664',
        ]);

        $p886 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reicheneck',
            'country' => 'Germany',
            'longitude' => '9.2320651',
            'latitude' => '48.5391074',
        ]);

        $p887 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reinbek',
            'country' => 'Germany',
            'longitude' => '10.2511001',
            'latitude' => '53.5098898',
        ]);

        $p888 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rekkem',
            'country' => 'Belgium',
            'longitude' => '3.1658891',
            'latitude' => '50.7743769',
        ]);

        $p889 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rennes',
            'country' => 'France',
            'longitude' => '-1.6800198',
            'latitude' => '48.1113387',
        ]);

        $p890 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reutlingen',
            'country' => 'Germany',
            'longitude' => '9.2114144',
            'latitude' => '48.4919508',
        ]);

        $p891 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reval',
            'country' => 'Estonia',
            'longitude' => '24.7438693',
            'latitude' => '59.4250354',
        ]);

        $p892 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Reykjavik',
            'country' => 'Iceland',
            'longitude' => '-21.9422367',
            'latitude' => '64.145981',
        ]);

        $p893 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rheda-Wiedenbrück',
            'country' => 'Germany',
            'longitude' => '8.2985615',
            'latitude' => '51.8428202',
        ]);

        $p894 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rheinbreitbach',
            'country' => 'Germany',
            'longitude' => '7.2291175',
            'latitude' => '50.6185836',
        ]);

        $p895 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rheinhausen',
            'country' => 'Germany',
            'longitude' => '7.7144924',
            'latitude' => '48.2338362',
        ]);

        $p896 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rieden',
            'country' => 'Germany',
            'longitude' => '7.1801422',
            'latitude' => '50.3950807',
        ]);

        $p897 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Riga',
            'country' => 'Latvia',
            'longitude' => '24.1051846',
            'latitude' => '56.9493977',
        ]);

        $p898 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rijeka',
            'country' => 'Croatia',
            'longitude' => '14.4412309',
            'latitude' => '45.3271752',
        ]);

        $p899 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rijswijk',
            'country' => 'Netherlands',
            'longitude' => '4.3225028',
            'latitude' => '52.0373934',
        ]);

        $p900 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rimbach',
            'country' => 'Germany',
            'longitude' => '7.5797023',
            'latitude' => '50.7330754',
        ]);

        $p901 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rinteln',
            'country' => 'Germany',
            'longitude' => '9.0779862',
            'latitude' => '52.1912143',
        ]);

        $p902 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rio cuarto',
            'country' => 'Argentina',
            'longitude' => '-64.3489782',
            'latitude' => '-33.1237585',
        ]);

        $p903 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rio de Janeiro',
            'country' => 'Brazil',
            'longitude' => '-43.2093727',
            'latitude' => '-22.9110137',
        ]);

        $p904 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Risskov',
            'country' => 'Denmark',
            'longitude' => '10.2300052',
            'latitude' => '56.1981068',
        ]);

        $p905 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Riverside',
            'country' => 'United States',
            'longitude' => '-117.3961623',
            'latitude' => '33.9533546',
        ]);

        $p906 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rochester',
            'country' => 'United States',
            'longitude' => '-77.615214',
            'latitude' => '43.157285',
        ]);

        $p907 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rodez',
            'country' => 'France',
            'longitude' => '2.5727883',
            'latitude' => '44.3513062',
        ]);

        $p908 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Roelofavrendsveen',
            'country' => 'Netherlands',
            'longitude' => '4.6255204',
            'latitude' => '52.1931084',
        ]);

        $p909 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Roeselare',
            'country' => 'Belgium',
            'longitude' => '3.124765',
            'latitude' => '50.9444948',
        ]);

        $p915 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rolandseck',
            'country' => 'Germany',
            'longitude' => '7.2068912',
            'latitude' => '50.6314951',
        ]);

        $p916 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rome',
            'country' => 'Italy',
            'longitude' => '12.4829321',
            'latitude' => '41.8933203',
        ]);

        $p917 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ronse',
            'country' => 'Belgium',
            'longitude' => '3.6020465',
            'latitude' => '50.7476192',
        ]);

        $p918 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Roosendaal',
            'country' => 'Netherlands',
            'longitude' => '4.4644938',
            'latitude' => '51.5304587',
        ]);

        $p919 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rorschach',
            'country' => 'Switzerland',
            'longitude' => '9.4914025',
            'latitude' => '47.4779686',
        ]);

        $p920 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rosemont',
            'country' => 'United States',
            'longitude' => '-87.8756737',
            'latitude' => '41.9941334',
        ]);

        $p921 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rosenheim',
            'country' => 'Germany',
            'longitude' => '12.127262',
            'latitude' => '47.8539273',
        ]);

        $p922 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rostock',
            'country' => 'Germany',
            'longitude' => '12.1286127',
            'latitude' => '54.0924445',
        ]);

        $p923 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rothenburg',
            'country' => 'Germany',
            'longitude' => '10.1788809',
            'latitude' => '49.3771899',
        ]);

        $p924 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rothenfels',
            'country' => 'Germany',
            'longitude' => '9.5919615',
            'latitude' => '49.8912549',
        ]);

        $p925 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rotterdam',
            'country' => 'Netherlands',
            'longitude' => '4.4631727',
            'latitude' => '51.9228958',
        ]);

        $p926 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rubí',
            'country' => 'Spain',
            'longitude' => '2.0319476',
            'latitude' => '41.4936194',
        ]);

        $p927 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rudolstadt',
            'country' => 'Germany',
            'longitude' => '11.3401985',
            'latitude' => '50.7206063',
        ]);

        $p928 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ruhrgebiet',
            'country' => 'Germany',
            'longitude' => '7.1439182',
            'latitude' => '51.5175179',
        ]);

        $p929 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rüschlikon',
            'country' => 'Switzerland',
            'longitude' => '8.5546421',
            'latitude' => '47.307465',
        ]);

        $p930 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ruse',
            'country' => 'Bulgaria',
            'longitude' => '25.9542057',
            'latitude' => '43.8480413',
        ]);

        $p931 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rüsselsheim',
            'country' => 'Germany',
            'longitude' => '8.4138251',
            'latitude' => '49.991701',
        ]);

        $p932 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Rzeszow',
            'country' => 'Poland',
            'longitude' => '22.0047174',
            'latitude' => '50.0374531',
        ]);

        $p933 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saarbrücken',
            'country' => 'Germany',
            'longitude' => '6.996379',
            'latitude' => '49.234362',
        ]);

        $p934 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saarlautern',
            'country' => 'Germany',
            'longitude' => '6.749846',
            'latitude' => '49.3164661',
        ]);

        $p935 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saarlouis',
            'country' => 'Germany',
            'longitude' => '6.749846',
            'latitude' => '49.3164661',
        ]);

        $p936 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sag Harbor',
            'country' => 'United States',
            'longitude' => '-72.2922292',
            'latitude' => '40.9978727',
        ]);

        $p937 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saint Paul',
            'country' => 'United States',
            'longitude' => '-93.1015026',
            'latitude' => '44.9504037',
        ]);

        $p938 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saint Pölten',
            'country' => 'Austria',
            'longitude' => '15.6198715',
            'latitude' => '48.193315',
        ]);

        $p939 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saint-Lambert',
            'country' => 'France',
            'longitude' => '-0.5482382',
            'latitude' => '48.937427',
        ]);

        $p940 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Saint-Nazaire',
            'country' => 'France',
            'longitude' => '-2.2138905',
            'latitude' => '47.2733517',
        ]);

        $p941 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Salamanca',
            'country' => 'Spain',
            'longitude' => '-5.6640182',
            'latitude' => '40.9651572',
        ]);

        $p942 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Salerno',
            'country' => 'Italy',
            'longitude' => '15.3107562',
            'latitude' => '40.4194417',
        ]);

        $p943 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Salgótarján',
            'country' => 'Hungary',
            'longitude' => '19.8005642',
            'latitude' => '48.0960676',
        ]);

        $p944 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Salzburg',
            'country' => 'Austria',
            'longitude' => '13.0464806',
            'latitude' => '47.7981346',
        ]);

        $p945 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sambir',
            'country' => 'Ukraine',
            'longitude' => '23.2141693',
            'latitude' => '49.5230869',
        ]);

        $p946 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'San Bernardino',
            'country' => 'United States',
            'longitude' => '-116.0833144',
            'latitude' => '34.8253019',
        ]);

        $p947 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'San Canzian d\'Isonzo',
            'country' => 'Italy',
            'longitude' => '13.466138',
            'latitude' => '45.798617',
        ]);

        $p948 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'San Diego',
            'country' => 'United States',
            'longitude' => '-117.1627714',
            'latitude' => '32.7174209',
        ]);

        $p949 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'San Francisco',
            'country' => 'United States',
            'longitude' => '-122.4199061',
            'latitude' => '37.7790262',
        ]);

        $p950 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'San Jose',
            'country' => 'United States',
            'longitude' => '-121.8905833',
            'latitude' => '37.3361905',
        ]);

        $p951 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'San Sebastian',
            'country' => 'Spain',
            'longitude' => '-1.9838889',
            'latitude' => '43.3224219',
        ]);

        $p952 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sangerhausen',
            'country' => 'Germany',
            'longitude' => '11.2981851',
            'latitude' => '51.4729797',
        ]);

        $p953 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sant Cugat del Vallès',
            'country' => 'Spain',
            'longitude' => '2.0817809',
            'latitude' => '41.4728432',
        ]);

        $p954 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Santa Fe',
            'country' => 'Argentina',
            'longitude' => '-61.1645076',
            'latitude' => '-30.3154739',
        ]);

        $p955 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Santiago',
            'country' => 'Costa Rica',
            'longitude' => '-83.7980749',
            'latitude' => '9.8694792',
        ]);

        $p956 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sant\'Oreste',
            'country' => 'Italy',
            'longitude' => '12.518905',
            'latitude' => '42.2347915',
        ]);

        $p957 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Santpoort',
            'country' => 'Netherlands',
            'longitude' => '4.6324836',
            'latitude' => '52.4338866',
        ]);

        $p958 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'São Leopoldo',
            'country' => 'Brazil',
            'longitude' => '-51.1516497',
            'latitude' => '-29.7544405',
        ]);

        $p959 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'São Paolo',
            'country' => 'Brazil',
            'longitude' => '-46.6333824',
            'latitude' => '-23.5506507',
        ]);

        $p960 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sarajevo',
            'country' => 'Bosnia and Herz.',
            'longitude' => '18.3866868',
            'latitude' => '43.8519774',
        ]);

        $p961 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Satu Mare',
            'country' => 'Romania',
            'longitude' => '22.8725598',
            'latitude' => '47.7891763',
        ]);

        $p962 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sawtry',
            'country' => 'United Kingdom',
            'longitude' => '-0.2820551',
            'latitude' => '52.4380671',
        ]);

        $p963 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schaffhausen',
            'country' => 'Switzerland',
            'longitude' => '8.634513',
            'latitude' => '47.6960491',
        ]);

        $p964 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Scharnstein',
            'country' => 'Austria',
            'longitude' => '13.9609752',
            'latitude' => '47.904491',
        ]);

        $p965 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Scheveningen',
            'country' => 'Netherlands',
            'longitude' => '4.2752714',
            'latitude' => '52.1062075',
        ]);

        $p966 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Scheyern',
            'country' => 'Germany',
            'longitude' => '11.4555839',
            'latitude' => '48.5020343',
        ]);

        $p967 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schleswig',
            'country' => 'Germany',
            'longitude' => '9.5653284',
            'latitude' => '54.51851',
        ]);

        $p968 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schönberg',
            'country' => 'Germany',
            'longitude' => '7.9348028',
            'latitude' => '50.5443674',
        ]);

        $p969 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schoorl',
            'country' => 'Netherlands',
            'longitude' => '4.6654679',
            'latitude' => '52.7169478',
        ]);

        $p970 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schwäbisch Hall',
            'country' => 'Germany',
            'longitude' => '9.7369047',
            'latitude' => '49.1123963',
        ]);

        $p971 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schwerin',
            'country' => 'Germany',
            'longitude' => '9.7369047',
            'latitude' => '49.1123963',
        ]);

        $p972 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Seattle',
            'country' => 'United States',
            'longitude' => '-122.3300624',
            'latitude' => '47.6038321',
        ]);

        $p973 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Seini',
            'country' => 'Romania',
            'longitude' => '23.2914485',
            'latitude' => '47.7553535',
        ]);

        $p974 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sekowa',
            'country' => 'Poland',
            'longitude' => '21.2065054',
            'latitude' => '49.6128184',
        ]);

        $p975 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Senica',
            'country' => 'Slovakia',
            'longitude' => '17.3486764',
            'latitude' => '48.6683695',
        ]);

        $p976 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Seoul',
            'country' => 'Korea',
            'longitude' => '126.9782914',
            'latitude' => '37.5666791',
        ]);

        $p977 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sewanee',
            'country' => 'United States',
            'longitude' => '-85.9210899',
            'latitude' => '35.2031373',
        ]);

        $p978 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => '\'s-Graveland',
            'country' => 'Netherlands',
            'longitude' => '5.1304855',
            'latitude' => '52.2460383',
        ]);

        $p979 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => '\'s-Gravendeel',
            'country' => 'Netherlands',
            'longitude' => '4.5985562',
            'latitude' => '51.7672825',
        ]);

        $p980 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => '\'s-Gravenzande',
            'country' => 'Netherlands',
            'longitude' => '4.1588047',
            'latitude' => '51.9966063',
        ]);

        $p981 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Shanghai',
            'country' => 'China',
            'longitude' => '121.4890497',
            'latitude' => '31.2252985',
        ]);

        $p982 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => '\'s-Hertogenbosch',
            'country' => 'Netherlands',
            'longitude' => '5.2919161',
            'latitude' => '51.7099698',
        ]);

        $p983 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sibiu',
            'country' => 'Romania',
            'longitude' => '24.1519202',
            'latitude' => '45.7973912',
        ]);

        $p984 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Siegburg',
            'country' => 'Germany',
            'longitude' => '7.2070774',
            'latitude' => '50.7928332',
        ]);

        $p985 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Siegen',
            'country' => 'Germany',
            'longitude' => '8.0227233',
            'latitude' => '50.8749804',
        ]);

        $p986 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Siena',
            'country' => 'Italy',
            'longitude' => '11.330717086791992',
            'latitude' => '43.31785202026367',
        ]);

        $p987 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sigtuna',
            'country' => 'Sweden',
            'longitude' => '17.7236301',
            'latitude' => '59.6165201',
        ]);

        $p988 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Singapore',
            'country' => 'Malaysia',
            'longitude' => '103.8303918',
            'latitude' => '1.340863',
        ]);

        $p989 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Singen',
            'country' => 'Germany',
            'longitude' => '8.8348709',
            'latitude' => '47.7617515',
        ]);

        $p990 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sint- Truiden',
            'country' => 'Belgium',
            'longitude' => '5.2034249',
            'latitude' => '50.8269478',
        ]);

        $p991 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sint-Amands',
            'country' => 'Belgium',
            'longitude' => '4.2107348',
            'latitude' => '51.0463409',
        ]);

        $p992 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sint-Martens-Latem',
            'country' => 'Belgium',
            'longitude' => '3.6397549',
            'latitude' => '51.020971',
        ]);

        $p993 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sint-Niklaas',
            'country' => 'Belgium',
            'longitude' => '4.1395124',
            'latitude' => '51.1646685',
        ]);

        $p994 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sint-Stevens-Woluwe',
            'country' => 'Belgium',
            'longitude' => '4.436058',
            'latitude' => '50.8662434',
        ]);

        $p995 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Skopje',
            'country' => 'Macedonia',
            'longitude' => '21.4316495',
            'latitude' => '41.9960924',
        ]);

        $p996 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Slaný',
            'country' => 'Czech Rep.',
            'longitude' => '14.0868501',
            'latitude' => '50.2306933',
        ]);

        $p997 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Slavonski Brod',
            'country' => 'Croatia',
            'longitude' => '18.012177',
            'latitude' => '45.1662364',
        ]);

        $p998 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sliedrecht',
            'country' => 'Netherlands',
            'longitude' => '4.769843',
            'latitude' => '51.8308564',
        ]);

        $p999 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Smedervo',
            'country' => 'Serbia',
            'longitude' => '20.9269355',
            'latitude' => '44.6662524',
        ]);

        $p1000 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sneek',
            'country' => 'Netherlands',
            'longitude' => '5.6573947',
            'latitude' => '53.0291365',
        ]);

        $p1001 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Soesterberg',
            'country' => 'Netherlands',
            'longitude' => '5.3003141',
            'latitude' => '52.1229743',
        ]);

        $p1002 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sofia',
            'country' => 'Bulgaria',
            'longitude' => '23.3221789',
            'latitude' => '42.6978634',
        ]);

        $p1003 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Solingen',
            'country' => 'Germany',
            'longitude' => '7.0838996',
            'latitude' => '51.1712468',
        ]);

        $p1004 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Solna',
            'country' => 'Sweden',
            'longitude' => '18.0013693',
            'latitude' => '59.361367',
        ]);

        $p1004 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Solothurn',
            'country' => 'Switzerland',
            'longitude' => '7.6698284',
            'latitude' => '47.31874',
        ]);

        $p1005 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sorø',
            'country' => 'Denmark',
            'longitude' => '11.5629363',
            'latitude' => '55.4365822',
        ]);

        $p1006 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sosnowiec',
            'country' => 'Poland',
            'longitude' => '19.1342944',
            'latitude' => '50.2780834',
        ]);

        $p1007 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'South Hampton',
            'country' => 'United States',
            'longitude' => '-70.9625559',
            'latitude' => '42.8809229',
        ]);

        $p1008 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Split',
            'country' => 'Croatia',
            'longitude' => '16.4399659',
            'latitude' => '43.5116383',
        ]);

        $p1009 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Spouwen',
            'country' => 'Belgium',
            'longitude' => '5.5462746',
            'latitude' => '50.8275857',
        ]);

        $p1010 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sremski Karlovci',
            'country' => 'Serbia',
            'longitude' => '19.9338336',
            'latitude' => '45.2030463',
        ]);

        $p1011 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Albans',
            'country' => 'United Kingdom',
            'longitude' => '-0.3422526',
            'latitude' => '51.7492956',
        ]);

        $p1012 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Augustin',
            'country' => 'France',
            'longitude' => '3.0292059',
            'latitude' => '48.7858921',
        ]);

        $p1013 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Catherines',
            'country' => 'United Kingdom',
            'longitude' => '-0.557961',
            'latitude' => '51.1958074',
        ]);

        $p1014 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Gallen',
            'country' => 'Switzerland',
            'longitude' => '9.3765878',
            'latitude' => '47.4250593',
        ]);

        $p1015 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Leonards',
            'country' => 'Australia',
            'longitude' => '151.1923402',
            'latitude' => '-33.8225666',
        ]);

        $p1016 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Paul',
            'country' => 'United States',
            'longitude' => '-93.1015026',
            'latitude' => '44.9504037',
        ]);

        $p1017 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St. Winoxbergen',
            'country' => 'France',
            'longitude' => '2.4325247',
            'latitude' => '50.9683886',
        ]);

        $p1018 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St.-Jans-Molenbeek',
            'country' => 'Belgium',
            'longitude' => '4.338636',
            'latitude' => '50.8545959',
        ]);

        $p1019 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St.-Kwintense-Lennik',
            'country' => 'Belgium',
            'longitude' => '4.16313',
            'latitude' => '50.80892',
        ]);

        $p1020 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'St.Petersburg',
            'country' => 'Russia',
            'longitude' => '30.316229',
            'latitude' => '59.938732',
        ]);

        $p1021 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stade',
            'country' => 'Germany',
            'longitude' => '9.475438',
            'latitude' => '53.599794',
        ]);

        $p1022 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stäfa',
            'country' => 'Switzerland',
            'longitude' => '8.7348747',
            'latitude' => '47.2413349',
        ]);

        $p1023 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stará Říše',
            'country' => 'Czech Rep.',
            'longitude' => '15.5952301',
            'latitude' => '49.17734',
        ]);

        $p1024 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stari Banovci',
            'country' => 'Serbia',
            'longitude' => '20.2814294',
            'latitude' => '44.9828433',
        ]);

        $p1025 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Starnberg',
            'country' => 'Germany',
            'longitude' => '11.3508972',
            'latitude' => '48.0001038',
        ]);

        $p1026 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stavanger',
            'country' => 'Norway',
            'longitude' => '5.7294654',
            'latitude' => '58.9689601',
        ]);

        $p1027 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Steenvoorde',
            'country' => 'France',
            'longitude' => '2.5816407',
            'latitude' => '50.8101261',
        ]);

        $p1028 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Steglitz',
            'country' => 'Germany',
            'longitude' => '13.3222865',
            'latitude' => '52.4572569',
        ]);

        $p1039 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stellenbosch',
            'country' => 'South Africa',
            'longitude' => '18.869167',
            'latitude' => '-33.934444',
        ]);

        $p1040 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Steyl',
            'country' => 'Netherlands',
            'longitude' => '6.1257917',
            'latitude' => '51.3350922',
        ]);

        $p1041 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stierstadt',
            'country' => 'Germany',
            'longitude' => '8.5737091',
            'latitude' => '50.187468',
        ]);

        $p1042 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stockholm',
            'country' => 'Sweden',
            'longitude' => '18.0710935',
            'latitude' => '59.3251172',
        ]);

        $p1043 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Straelen',
            'country' => 'Germany',
            'longitude' => '6.2694388',
            'latitude' => '51.4439341',
        ]);

        $p1044 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Strasbourg',
            'country' => 'France',
            'longitude' => '7.7507127',
            'latitude' => '48.584614',
        ]);

        $p1045 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Struga',
            'country' => 'Macedonia',
            'longitude' => '20.6790586',
            'latitude' => '41.1770278',
        ]);

        $p1046 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Stuttgart',
            'country' => 'Germany',
            'longitude' => '9.1800132',
            'latitude' => '48.7784485',
        ]);

        $p1047 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Subotica',
            'country' => 'Serbia',
            'longitude' => '19.6640974',
            'latitude' => '46.1000129',
        ]);

        $p1048 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Suceava',
            'country' => 'Romania',
            'longitude' => '25.8188014',
            'latitude' => '47.5325167',
        ]);

        $p1049 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sulzbach',
            'country' => 'Germany',
            'longitude' => '7.7518932',
            'latitude' => '50.302682',
        ]);

        $p1050 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Šumperk',
            'country' => 'Czech Rep.',
            'longitude' => '16.9705651',
            'latitude' => '49.9655521',
        ]);

        $p1051 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sundbyberg',
            'country' => 'Sweden',
            'longitude' => '17.9681359',
            'latitude' => '59.3628802',
        ]);

        $p1052 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Surrey',
            'country' => 'United Kingdom',
            'longitude' => '-0.3414524',
            'latitude' => '51.2715316',
        ]);

        $p1053 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sveti Martin',
            'country' => 'Croatia',
            'longitude' => '13.9730427',
            'latitude' => '45.4191003',
        ]);

        $p1054 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Swaffham',
            'country' => 'United Kingdom',
            'longitude' => '0.6767224',
            'latitude' => '52.6476177',
        ]);

        $p1055 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Swindon',
            'country' => 'United Kingdom',
            'longitude' => '-1.7856853',
            'latitude' => '51.5613683',
        ]);

        $p1056 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Switzerland',
            'country' => 'Switzerland',
            'longitude' => '8.2319736',
            'latitude' => '46.7985624',
        ]);

        $p1057 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Sydney',
            'country' => 'Australia',
            'longitude' => '151.2164539',
            'latitude' => '-33.8548157',
        ]);

        $p1058 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Szczecin',
            'country' => 'Poland',
            'longitude' => '14.5509623',
            'latitude' => '53.4301818',
        ]);

        $p1059 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Szeged',
            'country' => 'Hungary',
            'longitude' => '20.1486016',
            'latitude' => '46.2546312',
        ]);

        $p1060 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Szekszárd',
            'country' => 'Hungary',
            'longitude' => '18.701663',
            'latitude' => '46.3484884',
        ]);

        $p1061 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Szolnok',
            'country' => 'Hungary',
            'longitude' => '20.1946818',
            'latitude' => '47.1754555',
        ]);

        $p1062 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => '\'t Harde',
            'country' => 'Netherlands',
            'longitude' => '5.8887191',
            'latitude' => '52.3994515',
        ]);

        $p1063 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tabor',
            'country' => 'United States',
            'longitude' => '-95.6713892',
            'latitude' => '40.8983329',
        ]);

        $p1064 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Taichung',
            'country' => 'China',
            'longitude' => '120.6478282',
            'latitude' => '24.163162',
        ]);

        $p1065 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Taipei',
            'country' => 'China',
            'longitude' => '121.5636796',
            'latitude' => '25.0375198',
        ]);

        $p1066 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tallinn',
            'country' => 'Estonia',
            'longitude' => '24.7438693',
            'latitude' => '59.4250354',
        ]);

        $p1067 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tampere',
            'country' => 'Finland',
            'longitude' => '23.7603118',
            'latitude' => '61.4980214',
        ]);

        $p1068 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tarazona',
            'country' => 'Spain',
            'longitude' => '-1.7216461',
            'latitude' => '41.9065093',
        ]);

        $p1069 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tarset',
            'country' => 'United Kingdom',
            'longitude' => '-2.3584765',
            'latitude' => '55.2146777',
        ]);

        $p1070 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tartu',
            'country' => 'Estonia',
            'longitude' => '26.7302438',
            'latitude' => '58.3748437',
        ]);

        $p1071 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Taschenbuch',
            'country' => 'Germany',
            'longitude' => '10.000654',
            'latitude' => '53.550341',
        ]);

        $p1072 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tasov',
            'country' => 'Czech Rep.',
            'longitude' => '16.0939534',
            'latitude' => '49.2882177',
        ]);

        $p1073 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tatabánya',
            'country' => 'Hungary',
            'longitude' => '18.3980308',
            'latitude' => '47.5837788',
        ]);

        $p1074 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Taunusstein',
            'country' => 'Germany',
            'longitude' => '8.1597609',
            'latitude' => '50.1428619',
        ]);

        $p1075 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tbilisi',
            'country' => 'Georgia',
            'longitude' => '44.8014495',
            'latitude' => '41.6934591',
        ]);

        $p1076 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tehran',
            'country' => 'Iran',
            'longitude' => '51.4013785',
            'latitude' => '35.7006177',
        ]);

        $p1077 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tel Aviv',
            'country' => 'Israel',
            'longitude' => '34.7805274',
            'latitude' => '32.0804808',
        ]);

        $p1078 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Teplice',
            'country' => 'Czech Rep.',
            'longitude' => '13.8244461',
            'latitude' => '50.6406644',
        ]);

        $p1079 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Teralfene',
            'country' => 'Belgium',
            'longitude' => '4.081475',
            'latitude' => '50.8921792',
        ]);

        $p1080 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Teufen',
            'country' => 'Switzerland',
            'longitude' => '8.5678019',
            'latitude' => '47.5503988',
        ]);

        $p1081 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Texingtal',
            'country' => 'Austria',
            'longitude' => '15.3162729',
            'latitude' => '48.0365786',
        ]);

        $p1082 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'The Hague',
            'country' => 'Netherlands',
            'longitude' => '4.2696802',
            'latitude' => '52.0749456',
        ]);

        $p1083 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Thorn',
            'country' => 'Netherlands',
            'longitude' => '5.8775653',
            'latitude' => '51.1606496',
        ]);

        $p1084 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tiegem',
            'country' => 'Belgium',
            'longitude' => '3.469735',
            'latitude' => '50.8129765',
        ]);

        $p1085 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tiel',
            'country' => 'Netherlands',
            'longitude' => '5.4304382',
            'latitude' => '51.8924254',
        ]);

        $p1086 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tielt',
            'country' => 'Belgium',
            'longitude' => '3.3414263',
            'latitude' => '50.9999647',
        ]);

        $p1087 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tilburg',
            'country' => 'Netherlands',
            'longitude' => '5.083076',
            'latitude' => '51.55847',
        ]);

        $p1088 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tirana',
            'country' => 'Albania',
            'longitude' => '19.8187913',
            'latitude' => '41.3268733',
        ]);

        $p1089 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Todmorden',
            'country' => 'United Kingdom',
            'longitude' => '-2.097753',
            'latitude' => '53.7137251',
        ]);

        $p1090 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tokyo',
            'country' => 'Japan',
            'longitude' => '139.7594549',
            'latitude' => '35.6828387',
        ]);

        $p1091 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tolmin',
            'country' => 'Slovenia',
            'longitude' => '13.7328983',
            'latitude' => '46.1828005',
        ]);

        $p1092 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tongeren',
            'country' => 'Belgium',
            'longitude' => '5.4639172',
            'latitude' => '50.7806267',
        ]);

        $p1093 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Torhout',
            'country' => 'Belgium',
            'longitude' => '3.0911518',
            'latitude' => '51.0587812',
        ]);

        $p1094 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Toronto',
            'country' => 'Canada',
            'longitude' => '-79.3839347',
            'latitude' => '43.6534817',
        ]);

        $p1095 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Torre Pellice',
            'country' => 'Italy',
            'longitude' => '7.2237145',
            'latitude' => '44.8207682',
        ]);

        $p1096 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Toulouse',
            'country' => 'France',
            'longitude' => '1.4442469',
            'latitude' => '43.6044622',
        ]);

        $p1097 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tournai',
            'country' => 'Belgium',
            'longitude' => '3.3878259',
            'latitude' => '50.60566',
        ]);

        $p1098 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tournay',
            'country' => 'France',
            'longitude' => '0.2441345',
            'latitude' => '43.1838447',
        ]);

        $p1099 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trebíc',
            'country' => 'Czech Rep.',
            'longitude' => '15.8816091',
            'latitude' => '49.2151907',
        ]);

        $p1100 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trebon',
            'country' => 'Czech Rep.',
            'longitude' => '14.7705054',
            'latitude' => '49.0037313',
        ]);

        $p1101 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tricht',
            'country' => 'Netherlands',
            'longitude' => '5.2616516',
            'latitude' => '51.9086675',
        ]);

        $p1102 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trier',
            'country' => 'Germany',
            'longitude' => '6.6441878',
            'latitude' => '49.7596208',
        ]);

        $p1103 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trieste',
            'country' => 'Italy',
            'longitude' => '13.7706559',
            'latitude' => '45.6500335',
        ]);

        $p1104 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trivandrum',
            'country' => 'India',
            'longitude' => '76.9570481',
            'latitude' => '8.5058909',
        ]);

        $p1105 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trnava',
            'country' => 'Slovakia',
            'longitude' => '17.5813757',
            'latitude' => '48.3731582',
        ]);

        $p1106 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Trouville',
            'country' => 'France',
            'longitude' => '0.6010584',
            'latitude' => '49.5732368',
        ]);

        $p1107 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tršić',
            'country' => 'Serbia',
            'longitude' => '19.2704649',
            'latitude' => '44.4958165',
        ]);

        $p1108 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tübingen',
            'country' => 'Germany',
            'longitude' => '9.0535531',
            'latitude' => '48.5236164',
        ]);

        $p1109 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Tuggen',
            'country' => 'Switzerland',
            'longitude' => '8.9424794',
            'latitude' => '47.2022792',
        ]);

        $p1110 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Turin',
            'country' => 'Italy',
            'longitude' => '7.6824892',
            'latitude' => '45.0677551',
        ]);

        $p1111 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Turku',
            'country' => 'Finland',
            'longitude' => '22.2670522',
            'latitude' => '60.4517531',
        ]);

        $p1112 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Turnhout',
            'country' => 'Belgium',
            'longitude' => '4.948461',
            'latitude' => '51.3233812',
        ]);

        $p1113 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Turnov',
            'country' => 'Czech Rep.',
            'longitude' => '15.1502597',
            'latitude' => '50.5872282',
        ]);

        $p1114 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Udine',
            'country' => 'Italy',
            'longitude' => '13.2358377',
            'latitude' => '46.0634632',
        ]);

        $p1115 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Uherské Hradiště',
            'country' => 'Czech Rep.',
            'longitude' => '17.4663899',
            'latitude' => '49.0681018',
        ]);

        $p1116 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Uhldingen',
            'country' => 'Germany',
            'longitude' => '9.2526565',
            'latitude' => '47.7364204',
        ]);

        $p1117 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ulm',
            'country' => 'Germany',
            'longitude' => '9.9934336',
            'latitude' => '48.3974003',
        ]);

        $p1118 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Unhošť',
            'country' => 'Czech Rep.',
            'longitude' => '14.1318613',
            'latitude' => '50.08499',
        ]);

        $p1119 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Uppsala',
            'country' => 'Sweden',
            'longitude' => '17.6387436',
            'latitude' => '59.8586126',
        ]);

        $p1120 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Urtenen',
            'country' => 'Switzerland',
            'longitude' => '7.4939162',
            'latitude' => '47.0245013',
        ]);

        $p1121 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Uruguay',
            'country' => 'Uruguay',
            'longitude' => '-56.0201525',
            'latitude' => '-32.8755548',
        ]);

        $p1122 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'USA',
            'country' => 'United States',
            'longitude' => '-100.4458825',
            'latitude' => '39.7837304',
        ]);

        $p1123 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Utrecht',
            'country' => 'Netherlands',
            'longitude' => '5.127684',
            'latitude' => '52.0809856',
        ]);

        $p1124 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Uzès',
            'country' => 'France',
            'longitude' => '4.4196718',
            'latitude' => '44.0121279',
        ]);

        $p1125 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Valby',
            'country' => 'Denmark',
            'longitude' => '12.5169523',
            'latitude' => '55.6618019',
        ]);

        $p1126 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Valencia',
            'country' => 'Spain',
            'longitude' => '-0.3759513',
            'latitude' => '39.4699014',
        ]);

        $p1127 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Varna',
            'country' => 'Bulgaria',
            'longitude' => '27.9150855',
            'latitude' => '43.2069025',
        ]);

        $p1128 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Varnsdorf',
            'country' => 'Czech Rep.',
            'longitude' => '14.6194058',
            'latitude' => '50.9124244',
        ]);

        $p1129 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Västerås',
            'country' => 'Sweden',
            'longitude' => '16.5463679',
            'latitude' => '59.6110992',
        ]);

        $p1130 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Veendam',
            'country' => 'Netherlands',
            'longitude' => '6.8694863',
            'latitude' => '53.1028443',
        ]);

        $p1131 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Veenendaal',
            'country' => 'Netherlands',
            'longitude' => '5.5518002',
            'latitude' => '52.0232041',
        ]);

        $p1132 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vejle',
            'country' => 'Denmark',
            'longitude' => '9.5333238',
            'latitude' => '55.7000057',
        ]);

        $p1133 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Veldwezelt',
            'country' => 'Belgium',
            'longitude' => '5.6306712',
            'latitude' => '50.8541676',
        ]);

        $p1134 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Veliko Tarnovo',
            'country' => 'Bulgaria',
            'longitude' => '25.6086521',
            'latitude' => '43.2143565',
        ]);

        $p1135 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Velké Mezirící',
            'country' => 'Czech Rep.',
            'longitude' => '16.0121507',
            'latitude' => '49.3554996',
        ]);

        $p1136 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Velp',
            'country' => 'Netherlands',
            'longitude' => '5.9788494',
            'latitude' => '51.9994663',
        ]);

        $p1137 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Venice',
            'country' => 'Italy',
            'longitude' => '12.3345898',
            'latitude' => '45.4371908',
        ]);

        $p1138 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Venlo',
            'country' => 'Netherlands',
            'longitude' => '6.1688954',
            'latitude' => '51.3702109',
        ]);

        $p1139 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Verden',
            'country' => 'Germany',
            'longitude' => '9.228153',
            'latitude' => '52.922341',
        ]);

        $p1140 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Verviers',
            'country' => 'Belgium',
            'longitude' => '5.867828',
            'latitude' => '50.59324',
        ]);

        $p1141 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Veurne',
            'country' => 'Belgium',
            'longitude' => '2.6549529',
            'latitude' => '51.071043',
        ]);

        $p1142 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vevey',
            'country' => 'Switzerland',
            'longitude' => '6.8418655',
            'latitude' => '46.4602978',
        ]);

        $p1143 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vianen',
            'country' => 'Netherlands',
            'longitude' => '5.0815363',
            'latitude' => '51.9745854',
        ]);

        $p1144 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vicenza',
            'country' => 'Italy',
            'longitude' => '11.4063543',
            'latitude' => '45.6348591',
        ]);

        $p1145 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Victoria',
            'country' => 'Australia',
            'longitude' => '144.6780052',
            'latitude' => '-36.5986096',
        ]);

        $p1146 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vienna',
            'country' => 'Austria',
            'longitude' => '16.3725042',
            'latitude' => '48.2083537',
        ]);

        $p1147 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Viersen',
            'country' => 'Germany',
            'longitude' => '6.3905476',
            'latitude' => '51.2562118',
        ]);

        $p1148 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vigo',
            'country' => 'Spain',
            'longitude' => '-8.7247205',
            'latitude' => '42.2376602',
        ]);

        $p1149 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Villa San Secondo',
            'country' => 'Italy',
            'longitude' => '8.1352487',
            'latitude' => '45.005075',
        ]);

        $p1150 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Villneuve d’Ascq',
            'country' => 'France',
            'longitude' => '3.1314002',
            'latitude' => '50.6193174',
        ]);

        $p1151 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vilnius',
            'country' => 'Lithuania',
            'longitude' => '25.2829111',
            'latitude' => '54.6870458',
        ]);

        $p1152 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vilvoorde',
            'country' => 'Belgium',
            'longitude' => '4.4322725',
            'latitude' => '50.9276214',
        ]);

        $p1153 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vinton',
            'country' => 'United States',
            'longitude' => '-82.4740302',
            'latitude' => '39.2744355',
        ]);

        $p1154 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Virum',
            'country' => 'Denmark',
            'longitude' => '12.4694709',
            'latitude' => '55.7939593',
        ]);

        $p1155 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Viterbo',
            'country' => 'Italy',
            'longitude' => '11.9450678',
            'latitude' => '42.4936888',
        ]);

        $p1156 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vitoria',
            'country' => 'Spain',
            'longitude' => '-2.6724025',
            'latitude' => '42.8465088',
        ]);

        $p1157 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vlissingen',
            'country' => 'Netherlands',
            'longitude' => '3.4150058',
            'latitude' => '51.4943387',
        ]);

        $p1158 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Volovec',
            'country' => 'Slovakia',
            'longitude' => '19.763065',
            'latitude' => '49.2075172',
        ]);

        $p1159 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Voorschoten',
            'country' => 'Netherlands',
            'longitude' => '4.4410169',
            'latitude' => '52.1257219',
        ]);

        $p1160 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vorarlberg',
            'country' => 'Austria',
            'longitude' => '9.9166667',
            'latitude' => '47.25',
        ]);

        $p1161 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vorselaar',
            'country' => 'Belgium',
            'longitude' => '4.769482',
            'latitude' => '51.2023448',
        ]);

        $p1162 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Vršac',
            'country' => 'Serbia',
            'longitude' => '21.2955174',
            'latitude' => '45.1211541',
        ]);

        $p1163 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wachtebeke',
            'country' => 'Belgium',
            'longitude' => '3.8574284',
            'latitude' => '51.1701927',
        ]);

        $p1164 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wädenswil',
            'country' => 'Switzerland',
            'longitude' => '8.6701365',
            'latitude' => '47.2278988',
        ]);

        $p1165 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wageningen',
            'country' => 'Netherlands',
            'longitude' => '5.6682981',
            'latitude' => '51.9685817',
        ]);

        $p1166 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Waibstedt',
            'country' => 'Germany',
            'longitude' => '8.9205606',
            'latitude' => '49.2978578',
        ]);

        $p1167 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wald',
            'country' => 'Germany',
            'longitude' => '10.5568957',
            'latitude' => '47.7224806',
        ]);

        $p1168 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Walmeera',
            'country' => 'United Kingdom',
            'longitude' => '1.3999154',
            'latitude' => '51.2068884',
        ]);

        $p1169 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wanswert',
            'country' => 'Netherlands',
            'longitude' => '5.8501208',
            'latitude' => '53.2975092',
        ]);

        $p1170 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Warendorf',
            'country' => 'Germany',
            'longitude' => '7.9912335',
            'latitude' => '51.9532449',
        ]);

        $p1171 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Warlingham',
            'country' => 'United Kingdom',
            'longitude' => '-0.0557157',
            'latitude' => '51.309559',
        ]);

        $p1172 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Warmbronn (Leonberg)',
            'country' => 'Germany',
            'longitude' => '8.9870213',
            'latitude' => '48.7645631',
        ]);

        $p1173 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Warsaw',
            'country' => 'Poland',
            'longitude' => '21.0067249',
            'latitude' => '52.2319581',
        ]);

        $p1174 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Washington',
            'country' => 'United States',
            'longitude' => '-77.0365529',
            'latitude' => '38.8948932',
        ]);

        $p1175 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wassenaar',
            'country' => 'Netherlands',
            'longitude' => '4.3709668',
            'latitude' => '52.1436114',
        ]);

        $p1176 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Watford',
            'country' => 'United Kingdom',
            'longitude' => '-0.3957425',
            'latitude' => '51.6553875',
        ]);

        $p1178 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wedel',
            'country' => 'Germany',
            'longitude' => '9.7038772',
            'latitude' => '53.5810226',
        ]);

        $p1179 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Weesp',
            'country' => 'Netherlands',
            'longitude' => '5.0585344',
            'latitude' => '52.3044431',
        ]);

        $p1180 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Weiler-Simmerberg',
            'country' => 'Germany',
            'longitude' => '9.9299019',
            'latitude' => '47.5842234',
        ]);

        $p1181 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Weilerswist',
            'country' => 'Germany',
            'longitude' => '6.8407873',
            'latitude' => '50.7580669',
        ]);

        $p1182 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Weimar',
            'country' => 'Germany',
            'longitude' => '11.3290855',
            'latitude' => '50.9802813',
        ]);

        $p1183 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Weinheim',
            'country' => 'Germany',
            'longitude' => '8.6717458',
            'latitude' => '49.5462349',
        ]);

        $p1184 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wellington',
            'country' => 'New Zealand',
            'longitude' => '174.7772114',
            'latitude' => '-41.2887953',
        ]);

        $p1185 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Weltevreden',
            'country' => 'South Africa',
            'longitude' => '25.4900193',
            'latitude' => '-26.3180846',
        ]);

        $p1186 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wernigerode',
            'country' => 'Germany',
            'longitude' => '10.7862526',
            'latitude' => '51.8344172',
        ]);

        $p1187 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wesel',
            'country' => 'Germany',
            'longitude' => '6.617087',
            'latitude' => '51.6576909',
        ]);

        $p1188 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Westervoort',
            'country' => 'Netherlands',
            'longitude' => '5.9682662',
            'latitude' => '51.9597557',
        ]);

        $p1189 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Westminster',
            'country' => 'United States',
            'longitude' => '-105.0372046',
            'latitude' => '39.8366528',
        ]);

        $p1190 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Westport',
            'country' => 'United States',
            'longitude' => '-73.3578955',
            'latitude' => '41.1414855',
        ]);

        $p1191 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wetzikon',
            'country' => 'Switzerland',
            'longitude' => '8.7980939',
            'latitude' => '47.3226925',
        ]);

        $p1192 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wetzlar',
            'country' => 'Germany',
            'longitude' => '8.5074406',
            'latitude' => '50.5525346',
        ]);

        $p1193 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wevelgem',
            'country' => 'Belgium',
            'longitude' => '3.1864393',
            'latitude' => '50.8121065',
        ]);

        $p1194 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wiesbaden',
            'country' => 'Germany',
            'longitude' => '8.2416556',
            'latitude' => '50.0820384',
        ]);

        $p1195 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wijnegem',
            'country' => 'Belgium',
            'longitude' => '4.5225318',
            'latitude' => '51.2270761',
        ]);

        $p1196 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wilhelmshaven',
            'country' => 'Germany',
            'longitude' => '8.106301',
            'latitude' => '53.5278793',
        ]);

        $p1197 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wilmete',
            'country' => 'United States',
            'longitude' => '-87.7193768',
            'latitude' => '42.0757315',
        ]);

        $p1198 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wilrijk',
            'country' => 'Belgium',
            'longitude' => '4.387631',
            'latitude' => '51.1638451',
        ]);

        $p1199 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Windsor',
            'country' => 'United Kingdom',
            'longitude' => '-0.6041397',
            'latitude' => '51.483798',
        ]);

        $p1200 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Winnipeg',
            'country' => 'Canada',
            'longitude' => '-97.1384584',
            'latitude' => '49.8955367',
        ]);

        $p1201 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Winschoten',
            'country' => 'Netherlands',
            'longitude' => '7.042559',
            'latitude' => '53.1423435',
        ]);

        $p1202 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Winterthur',
            'country' => 'Switzerland',
            'longitude' => '8.7291498',
            'latitude' => '47.4991723',
        ]);

        $p1203 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Witten',
            'country' => 'Germany',
            'longitude' => '7.335124',
            'latitude' => '51.4370171',
        ]);

        $p1204 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wittenberg',
            'country' => 'Germany',
            'longitude' => '12.6467672',
            'latitude' => '51.9161437',
        ]);

        $p1205 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wittingen',
            'country' => 'Germany',
            'longitude' => '10.7377064',
            'latitude' => '52.7296708',
        ]);

        $p1206 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Witzenhausen',
            'country' => 'Germany',
            'longitude' => '9.8578217',
            'latitude' => '51.3424772',
        ]);

        $p1207 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wolfenbüttel',
            'country' => 'Germany',
            'longitude' => '10.5348215',
            'latitude' => '52.1625283',
        ]);

        $p1208 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wolfshagen',
            'country' => 'Germany',
            'longitude' => '7.9413759',
            'latitude' => '50.9582069',
        ]);

        $p1209 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wollerau',
            'country' => 'Switzerland',
            'longitude' => '8.7194699',
            'latitude' => '47.195724',
        ]);

        $p1210 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Woodchester',
            'country' => 'Australia',
            'longitude' => '138.9668472',
            'latitude' => '-35.20163',
        ]);

        $p1211 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Woubrugge',
            'country' => 'Netherlands',
            'longitude' => '4.6484014',
            'latitude' => '52.1745305',
        ]);

        $p1212 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wroclaw',
            'country' => 'Poland',
            'longitude' => '17.0326689',
            'latitude' => '51.1089776',
        ]);

        $p1213 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Wuppertal',
            'country' => 'Germany',
            'longitude' => '7.1780374',
            'latitude' => '51.264018',
        ]);

        $p1214 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Würzburg',
            'country' => 'Germany',
            'longitude' => '9.932966',
            'latitude' => '49.79245',
        ]);

        $p1215 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Jossa',
            'country' => 'France',
            'longitude' => '-1.2242692',
            'latitude' => '43.6412456',
        ]);

        $p1216 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Schöneiche',
            'country' => 'Germany',
            'longitude' => '13.4985086',
            'latitude' => '51.9357497',
        ]);

        $p1217 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Worms',
            'country' => 'Germany',
            'longitude' => '8.3620898',
            'latitude' => '49.6302618',
        ]);

        $p1218 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Yellow Springs',
            'country' => 'United States',
            'longitude' => '-83.8925234',
            'latitude' => '39.8045432',
        ]);

        $p1219 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Yerevan',
            'country' => 'Armenia',
            'longitude' => '44.5125849',
            'latitude' => '40.1776121',
        ]);

        $p1220 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Yogyakarta',
            'country' => 'Indonesia',
            'longitude' => '110.364917',
            'latitude' => '-7.8011945',
        ]);

        $p1221 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Ypsilanti',
            'country' => 'United States',
            'longitude' => '-83.6171427',
            'latitude' => '42.24253',
        ]);

        $p1222 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zaandam',
            'country' => 'Netherlands',
            'longitude' => '4.8159442',
            'latitude' => '52.4503062',
        ]);

        $p1223 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zabki',
            'country' => 'Poland',
            'longitude' => '21.1157408',
            'latitude' => '52.2934961',
        ]);

        $p1224 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zadar',
            'country' => 'Croatia',
            'longitude' => '15.232136',
            'latitude' => '44.1186078',
        ]);

        $p125 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zagreb',
            'country' => 'Croatia',
            'longitude' => '15.977048',
            'latitude' => '45.813177',
        ]);

        $p126 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zakrzewo',
            'country' => 'Poland',
            'longitude' => '16.7189385',
            'latitude' => '52.3991372',
        ]);

        $p127 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zalaegerszeg',
            'country' => 'Hungary',
            'longitude' => '16.8456316',
            'latitude' => '46.8415803',
        ]);

        $p128 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zaltbommel',
            'country' => 'Netherlands',
            'longitude' => '5.2411204',
            'latitude' => '51.8066578',
        ]);

        $p129 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zaprešić',
            'country' => 'Croatia',
            'longitude' => '15.8046812',
            'latitude' => '45.8574484',
        ]);

        $p1230 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zaragoza',
            'country' => 'Spain',
            'longitude' => '-0.8809428',
            'latitude' => '41.6521342',
        ]);

        $p1231 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zeist',
            'country' => 'Netherlands',
            'longitude' => '5.249008',
            'latitude' => '52.0865317',
        ]);

        $p1232 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zenica',
            'country' => 'Bosnia and Herz.',
            'longitude' => '17.9055721',
            'latitude' => '44.2010759',
        ]);

        $p1233 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zeulenroda',
            'country' => 'Germany',
            'longitude' => '11.9794326',
            'latitude' => '50.6488803',
        ]);

        $p1234 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zhejiang',
            'country' => 'China',
            'longitude' => '119.9999999',
            'latitude' => '29.0000001',
        ]);

        $p1235 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Žilina',
            'country' => 'Slovakia',
            'longitude' => '18.7260535',
            'latitude' => '49.2205558',
        ]);

        $p1236 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zlín',
            'country' => 'Czech Rep.',
            'longitude' => '17.6667415',
            'latitude' => '49.226766',
        ]);

        $p1237 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zolder',
            'country' => 'Belgium',
            'longitude' => '5.3135203',
            'latitude' => '51.0236553',
        ]);

        $p1238 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zondervan',
            'country' => 'Netherlands',
            'longitude' => '6.5834464',
            'latitude' => '52.6808637',
        ]);

        $p1239 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zug',
            'country' => 'Switzerland',
            'longitude' => '8.5539378',
            'latitude' => '47.1486137',
        ]);

        $p1240 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zurich',
            'country' => 'Switzerland',
            'longitude' => '8.5423328',
            'latitude' => '47.3723941',
        ]);

        $p1241 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zutphen',
            'country' => 'Netherlands',
            'longitude' => '6.2059838',
            'latitude' => '52.1292676',
        ]);

        $p1242 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zweibrücken',
            'country' => 'Germany',
            'longitude' => '7.3706274',
            'latitude' => '49.2535955',
        ]);

        $p1243 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zwickau',
            'country' => 'Germany',
            'longitude' => '12.4939267',
            'latitude' => '50.7185043',
        ]);

        $p1244 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Zwolle',
            'country' => 'Netherlands',
            'longitude' => '6.0977204',
            'latitude' => '52.5145652',
        ]);
        $p1245 = $this->firstOrCreate(Yarm\Yarm\Models\Place::class, [
            'name' => 'Kleinschönebeck',
            'country' => 'Germany',
            'longitude' => '13.2461296',
            'latitude' => '52.8455492',
        ]);


    }
}
