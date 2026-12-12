<?php

namespace App\Console\Commands;

use App\Services\TrackSdfGenerator;
use Illuminate\Console\Command;

class GenerateTrackSdfCommand extends Command
{
    protected $signature = 'track:generate-sdf
                            {source : Path file gambar track (PNG/JPG/WebP)}
                            {output : Path output file SDF PNG}
                            {widthMm : Lebar lintasan dalam milimeter}
                            {heightMm : Tinggi lintasan dalam milimeter}
                            {--grid=2 : Resolusi grid SDF dalam mm/px}';

    protected $description = 'Generate Signed Distance Field (SDF) PNG secara otomatis dari gambar lintasan';

    public function handle(TrackSdfGenerator $generator): int
    {
        $res = $generator->generateInProcess(
            (string) $this->argument('source'),
            (string) $this->argument('output'),
            (int) $this->argument('widthMm'),
            (int) $this->argument('heightMm'),
            (float) $this->option('grid')
        );

        $this->line(json_encode($res));

        return self::SUCCESS;
    }
}
