<?php

namespace Database\Seeders;

use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Default accounts for Superadmin, Panitia, Admin, and 2 Demo Anggota (for Battle Red vs Blue)
        User::updateOrCreate(
            ['email' => 'superadmin@ichibot.local'],
            [
                'id_angkatan' => '00000',
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('Lupa121q'),
                'role' => 'superadmin',
                'team_name' => 'Pusat',
                'is_active' => true,
            ]
        );

        // Built-in competition & practice tracks
        $halfPi = M_PI / 2;
        $tracks = [
            [
                'slug' => 'krpy',
                'name' => 'KRPY Track 1',
                'description' => 'Lapangan lomba · 6,6 × 3,4 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/krpy.png',
                'sdf_path' => '/simulator/tracks/krpy-sdf.png',
                'width_mm' => 6600,
                'height_mm' => 3400,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 1,
                'config_json' => [
                    'start' => ['x' => 3089.5, 'y' => 2745, 'heading' => M_PI],
                    'starts' => [
                        ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 3089.5, 'y' => 2745, 'heading' => M_PI]],
                        ['id' => 'blue', 'label' => 'Biru', 'color' => '#3b5bdb', 'start' => ['x' => 3511.5, 'y' => 2745, 'heading' => 0]],
                    ],
                ],
            ],
            [
                'slug' => 'krpy2',
                'name' => 'KRPY Track 2',
                'description' => 'Lapangan lomba · 6,6 × 4,4 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/krpy2.png',
                'sdf_path' => '/simulator/tracks/krpy2-sdf.png',
                'width_mm' => 6600,
                'height_mm' => 4400,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 2,
                'config_json' => [
                    'start' => ['x' => 3035.5, 'y' => 3740, 'heading' => M_PI],
                    'starts' => [
                        ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 3035.5, 'y' => 3740, 'heading' => M_PI]],
                        ['id' => 'blue', 'label' => 'Biru', 'color' => '#3b5bdb', 'start' => ['x' => 3457.5, 'y' => 3740, 'heading' => 0]],
                    ],
                ],
            ],
            [
                'slug' => 'kompetisi1',
                'name' => 'Kompetisi Ichibot #1',
                'description' => 'Lapangan lomba · 5,8 × 3,42 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/kompetisi1.png',
                'sdf_path' => '/simulator/tracks/kompetisi1-sdf.png',
                'width_mm' => 5800,
                'height_mm' => 3420,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 3,
                'config_json' => [
                    'start' => ['x' => 2739.5, 'y' => 3015, 'heading' => M_PI],
                    'starts' => [
                        ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 2739.5, 'y' => 3015, 'heading' => M_PI]],
                        ['id' => 'blue', 'label' => 'Biru', 'color' => '#3b5bdb', 'start' => ['x' => 3060.5, 'y' => 3015, 'heading' => 0]],
                    ],
                ],
            ],
            [
                'slug' => 'elsemar',
                'name' => 'ELSEMAR 2026',
                'description' => 'Lapangan lomba · 4,5 × 3,5 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/elsemar.png',
                'sdf_path' => '/simulator/tracks/elsemar-sdf.png',
                'width_mm' => 4500,
                'height_mm' => 3500,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 4,
                'config_json' => [
                    'start' => ['x' => 123.5, 'y' => 196, 'heading' => 0],
                    'starts' => [
                        ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 123.5, 'y' => 196, 'heading' => 0]],
                        ['id' => 'blue', 'label' => 'Biru', 'color' => '#3b5bdb', 'start' => ['x' => 4380.5, 'y' => 3325, 'heading' => M_PI]],
                    ],
                ],
            ],
            [
                'slug' => 'pe2026',
                'name' => 'PE 2026 LF Advance',
                'description' => 'Lapangan lomba · 4,5 × 8 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/pe2026.png',
                'sdf_path' => '/simulator/tracks/pe2026-sdf.png',
                'width_mm' => 4500,
                'height_mm' => 8000,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 5,
                'config_json' => [
                    'start' => ['x' => 485.5, 'y' => 7650.5, 'heading' => -$halfPi],
                    'starts' => [
                        ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 485.5, 'y' => 7650.5, 'heading' => -$halfPi]],
                        ['id' => 'blue', 'label' => 'Biru', 'color' => '#0891b2', 'start' => ['x' => 483, 'y' => 392.5, 'heading' => $halfPi]],
                    ],
                ],
            ],
            [
                'slug' => 'brc2026',
                'name' => 'Arena LF BRC 2026',
                'description' => 'Lapangan lomba · 6 × 3 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/brc2026.png',
                'sdf_path' => '/simulator/tracks/brc2026-sdf.png',
                'width_mm' => 6000,
                'height_mm' => 3000,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 6,
                'config_json' => [

                ],
            ],
            [
                'slug' => 'technowars',
                'name' => 'Technowars 5',
                'description' => 'Lapangan lomba · 2,4 × 4,05 m',
                'track_type' => 'raster',
                'image_path' => '/simulator/tracks/technowars.png',
                'sdf_path' => '/simulator/tracks/technowars-sdf.png',
                'width_mm' => 2400,
                'height_mm' => 4051,
                'line_width_mm' => 20,
                'sdf_max_mm' => 35,
                'sort_order' => 7,
                'config_json' => json_decode('{"start":{"x":375,"y":241,"heading":1.5707963267948966},"starts":[{"id":"red","label":"Merah","color":"#e11d48","start":{"x":375,"y":241,"heading":1.5707963267948966},"finish":{"a":{"x":625,"y":3711},"b":{"x":751.5,"y":3710}},"waypoints":[{"g":1,"x":375.5,"y":912,"r":20},{"g":2,"x":682,"y":912,"r":20},{"g":3,"x":682.5,"y":370.5,"r":20},{"g":4,"x":1002.5,"y":372,"r":20},{"g":5,"x":1003.5,"y":640.5,"r":20},{"g":6,"x":889.5,"y":724,"r":20},{"g":7,"x":1125.5,"y":893,"r":20},{"g":8,"x":1000,"y":980,"r":20},{"g":9,"x":998.5,"y":1052,"r":20},{"g":10,"x":1035,"y":1087,"r":20},{"g":11,"x":975.5,"y":1147.5,"r":20},{"g":12,"x":1023,"y":1196.5,"r":20},{"g":13,"x":973.5,"y":1245,"r":20},{"g":14,"x":1032.5,"y":1306.5,"r":20},{"g":15,"x":999.5,"y":1341,"r":20},{"g":16,"x":999,"y":1410.5,"r":20},{"g":17,"x":1000.5,"y":1479,"r":20},{"g":18,"x":998.5,"y":1631,"r":20},{"g":19,"x":689.5,"y":1630,"r":20},{"g":20,"x":689.5,"y":1507,"r":20},{"g":21,"x":688.5,"y":1381,"r":20},{"g":22,"x":689.5,"y":1237,"r":20},{"g":23,"x":376,"y":1234.5,"r":20},{"g":24,"x":374,"y":1329.5,"r":20},{"g":25,"x":315,"y":1347.5,"r":20},{"g":25,"x":435.5,"y":1345.5,"r":20},{"g":26,"x":314.5,"y":1852.5,"r":20},{"g":26,"x":438.5,"y":1852,"r":20},{"g":27,"x":375,"y":1872,"r":20},{"g":28,"x":373.5,"y":1964,"r":20},{"g":29,"x":1120.5,"y":1962.5,"r":20},{"g":30,"x":1120.5,"y":2121,"r":20},{"g":31,"x":1006,"y":2122.5,"r":20},{"g":31,"x":1403.5,"y":2123.5,"r":20},{"g":32,"x":1203,"y":2424,"r":20},{"g":33,"x":1123,"y":2506.5,"r":20},{"g":33,"x":1286.5,"y":2504.5,"r":20},{"g":34,"x":1205,"y":2591,"r":20},{"g":35,"x":1201,"y":2751,"r":20},{"g":36,"x":1039.5,"y":2897.5,"r":20},{"g":36,"x":1365.5,"y":2891.5,"r":20},{"g":37,"x":1043,"y":3082.5,"r":20},{"g":37,"x":1364,"y":3082.5,"r":20},{"g":38,"x":1119.5,"y":3121,"r":20},{"g":39,"x":1120,"y":3247,"r":20},{"g":40,"x":849,"y":3248,"r":20},{"g":41,"x":847,"y":3027,"r":20},{"g":42,"x":774,"y":2982.5,"r":20},{"g":43,"x":823.5,"y":2922.5,"r":20},{"g":44,"x":774,"y":2869,"r":20},{"g":45,"x":823,"y":2819,"r":20},{"g":46,"x":773.5,"y":2769,"r":20},{"g":47,"x":822.5,"y":2713,"r":20},{"g":48,"x":772,"y":2659.5,"r":20},{"g":49,"x":821.5,"y":2609.5,"r":20},{"g":50,"x":773.5,"y":2556,"r":20},{"g":51,"x":844,"y":2502,"r":20},{"g":52,"x":845.5,"y":2355.5,"r":20},{"g":53,"x":741.5,"y":2236.5,"r":20},{"g":54,"x":641.5,"y":2343.5,"r":20},{"g":55,"x":374,"y":2345,"r":20},{"g":56,"x":375,"y":2492.5,"r":20},{"g":57,"x":313.5,"y":2517.5,"r":20},{"g":57,"x":435.5,"y":2519.5,"r":20},{"g":58,"x":318.5,"y":2636,"r":20},{"g":58,"x":434.5,"y":2636,"r":20},{"g":59,"x":377,"y":2663.5,"r":20},{"g":60,"x":374,"y":2786,"r":20},{"g":61,"x":319.5,"y":2841.5,"r":20},{"g":62,"x":430,"y":2848.5,"r":20},{"g":63,"x":322.5,"y":2959,"r":20},{"g":64,"x":429.5,"y":2963,"r":20},{"g":65,"x":317.5,"y":3074,"r":20},{"g":66,"x":430,"y":3077.5,"r":20},{"g":67,"x":316.5,"y":3192,"r":20},{"g":68,"x":429,"y":3194,"r":20},{"g":69,"x":316.5,"y":3308.5,"r":20},{"g":70,"x":316.5,"y":3521.5,"r":20},{"g":71,"x":626,"y":3518.5,"r":20},{"g":72,"x":687.5,"y":3576.5,"r":20},{"g":73,"x":687.5,"y":3690.5,"r":20}]},{"id":"blue","label":"Kuning","color":"#d9db3d","start":{"x":2032,"y":234,"heading":1.5707963267948966},"finish":{"a":{"x":1655.5,"y":3710},"b":{"x":1782,"y":3711}},"waypoints":[{"g":1,"x":2031.5,"y":912,"r":20},{"g":2,"x":1725,"y":912,"r":20},{"g":3,"x":1724.5,"y":370.5,"r":20},{"g":4,"x":1404.5,"y":372,"r":20},{"g":5,"x":1403.5,"y":640.5,"r":20},{"g":6,"x":1517.5,"y":724,"r":20},{"g":7,"x":1281.5,"y":893,"r":20},{"g":8,"x":1407,"y":980,"r":20},{"g":9,"x":1408.5,"y":1052,"r":20},{"g":10,"x":1372,"y":1087,"r":20},{"g":11,"x":1431.5,"y":1147.5,"r":20},{"g":12,"x":1384,"y":1196.5,"r":20},{"g":13,"x":1433.5,"y":1245,"r":20},{"g":14,"x":1374.5,"y":1306.5,"r":20},{"g":15,"x":1407.5,"y":1341,"r":20},{"g":16,"x":1408,"y":1410.5,"r":20},{"g":17,"x":1406.5,"y":1479,"r":20},{"g":18,"x":1408.5,"y":1631,"r":20},{"g":19,"x":1717.5,"y":1630,"r":20},{"g":20,"x":1717.5,"y":1507,"r":20},{"g":21,"x":1718.5,"y":1381,"r":20},{"g":22,"x":1717.5,"y":1237,"r":20},{"g":23,"x":2031,"y":1234.5,"r":20},{"g":24,"x":2033,"y":1329.5,"r":20},{"g":25,"x":2092,"y":1347.5,"r":20},{"g":25,"x":1971.5,"y":1345.5,"r":20},{"g":26,"x":2092.5,"y":1852.5,"r":20},{"g":26,"x":1968.5,"y":1852,"r":20},{"g":27,"x":2032,"y":1872,"r":20},{"g":28,"x":2033.5,"y":1964,"r":20},{"g":29,"x":1286.5,"y":1962.5,"r":20},{"g":30,"x":1286.5,"y":2121,"r":20},{"g":31,"x":1401,"y":2122.5,"r":20},{"g":31,"x":1003.5,"y":2123.5,"r":20},{"g":32,"x":1204,"y":2424,"r":20},{"g":33,"x":1284,"y":2506.5,"r":20},{"g":33,"x":1120.5,"y":2504.5,"r":20},{"g":34,"x":1202,"y":2591,"r":20},{"g":35,"x":1206,"y":2751,"r":20},{"g":36,"x":1367.5,"y":2897.5,"r":20},{"g":36,"x":1041.5,"y":2891.5,"r":20},{"g":37,"x":1364,"y":3082.5,"r":20},{"g":37,"x":1043,"y":3082.5,"r":20},{"g":38,"x":1287.5,"y":3121,"r":20},{"g":39,"x":1287,"y":3247,"r":20},{"g":40,"x":1558,"y":3248,"r":20},{"g":41,"x":1560,"y":3027,"r":20},{"g":42,"x":1633,"y":2982.5,"r":20},{"g":43,"x":1583.5,"y":2922.5,"r":20},{"g":44,"x":1633,"y":2869,"r":20},{"g":45,"x":1584,"y":2819,"r":20},{"g":46,"x":1633.5,"y":2769,"r":20},{"g":47,"x":1584.5,"y":2713,"r":20},{"g":48,"x":1635,"y":2659.5,"r":20},{"g":49,"x":1585.5,"y":2609.5,"r":20},{"g":50,"x":1633.5,"y":2556,"r":20},{"g":51,"x":1563,"y":2502,"r":20},{"g":52,"x":1561.5,"y":2355.5,"r":20},{"g":53,"x":1665.5,"y":2236.5,"r":20},{"g":54,"x":1765.5,"y":2343.5,"r":20},{"g":55,"x":2033,"y":2345,"r":20},{"g":56,"x":2032,"y":2492.5,"r":20},{"g":57,"x":2093.5,"y":2517.5,"r":20},{"g":57,"x":1971.5,"y":2519.5,"r":20},{"g":58,"x":2088.5,"y":2636,"r":20},{"g":58,"x":1972.5,"y":2636,"r":20},{"g":59,"x":2030,"y":2663.5,"r":20},{"g":60,"x":2033,"y":2786,"r":20},{"g":61,"x":2087.5,"y":2841.5,"r":20},{"g":62,"x":1977,"y":2848.5,"r":20},{"g":63,"x":2084.5,"y":2959,"r":20},{"g":64,"x":1977.5,"y":2963,"r":20},{"g":65,"x":2089.5,"y":3074,"r":20},{"g":66,"x":1977,"y":3077.5,"r":20},{"g":67,"x":2090.5,"y":3192,"r":20},{"g":68,"x":1978,"y":3194,"r":20},{"g":69,"x":2090.5,"y":3308.5,"r":20},{"g":70,"x":2090.5,"y":3521.5,"r":20},{"g":71,"x":1781,"y":3518.5,"r":20},{"g":72,"x":1719.5,"y":3576.5,"r":20},{"g":73,"x":1719.5,"y":3690.5,"r":20}]}],"gridMm":2}', true, 512, JSON_THROW_ON_ERROR),
            ],
            [
                'slug' => 'oval',
                'name' => 'Oval Latihan',
                'description' => 'Contoh plan P1',
                'track_type' => 'vector',
                'line_width_mm' => 20,
                'sort_order' => 8,
                'config_json' => ['preset' => 'oval'],
            ],
            [
                'slug' => 'siku',
                'name' => 'Siku 90° dan Persimpangan',
                'description' => 'Contoh plan P3',
                'track_type' => 'vector',
                'line_width_mm' => 20,
                'sort_order' => 9,
                'config_json' => ['preset' => 'siku'],
            ],
            [
                'slug' => 'warna',
                'name' => 'Zona Warna Terbalik',
                'description' => 'Contoh plan P4',
                'track_type' => 'vector',
                'line_width_mm' => 20,
                'sort_order' => 10,
                'config_json' => ['preset' => 'warna'],
            ],
        ];

        foreach ($tracks as $track) {
            Track::updateOrCreate(
                ['slug' => $track['slug']],
                array_merge($track, ['is_visible' => true])
            );
        }

        // Seed seluruh anggota Angkatan 7 - 18 dari spreadsheet
        $this->call(AngkatanUsersSeeder::class);
    }
}
