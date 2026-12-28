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
                'name' => 'Superadmin Ichibot',
                'username' => 'superadmin',
                'password' => Hash::make('superadmin123'),
                'role' => 'superadmin',
                'team_name' => 'Pusat',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'panitia@ichibot.local'],
            [
                'name' => 'Panitia Arena',
                'username' => 'panitia',
                'password' => Hash::make('panitia123'),
                'role' => 'panitia',
                'team_name' => 'Juri Arena',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@ichibot.local'],
            [
                'name' => 'Admin Users',
                'username' => 'admin',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'team_name' => 'Administrasi',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'peserta1@ichibot.local'],
            [
                'name' => 'Anggota Merah (Demo)',
                'username' => 'peserta1',
                'password' => Hash::make('peserta123'),
                'role' => 'anggota',
                'team_name' => 'Tim Merah A',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'peserta2@ichibot.local'],
            [
                'name' => 'Anggota Biru (Demo)',
                'username' => 'peserta2',
                'password' => Hash::make('peserta123'),
                'role' => 'anggota',
                'team_name' => 'Tim Biru B',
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
                    'start' => ['x' => 289.5, 'y' => 300, 'heading' => 0],
                    'starts' => [
                        ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 289.5, 'y' => 300, 'heading' => 0]],
                        ['id' => 'blue', 'label' => 'Biru', 'color' => '#3b5bdb', 'start' => ['x' => 5710.5, 'y' => 300, 'heading' => M_PI]],
                    ],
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
                'config_json' => [
                    'start' => ['x' => 375, 'y' => 241, 'heading' => $halfPi],
                ],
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
    }
}
