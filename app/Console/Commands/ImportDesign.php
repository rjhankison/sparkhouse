<?php

namespace App\Console\Commands;

use App\Services\DesignImporter;
use Illuminate\Console\Command;

class ImportDesign extends Command
{
    protected $signature = 'sparkhouse:import-design
        {--file= : Path to spark-design.json (default: the copy in database/seeders/data)}
        {--images= : Folder of room images named like great-room.png or kids-2.jpg}';

    protected $description = 'Import the design book (layouts, palette, style guide, images) into Rooms';

    public function handle(DesignImporter $importer): int
    {
        $file = $this->option('file') ?: database_path('seeders/data/spark-design.json');
        $images = $this->option('images') ?: (is_dir(database_path('seeders/data/design-rooms')) ? database_path('seeders/data/design-rooms') : null);
        if (! is_file($file)) {
            $this->error("No design file at {$file}");

            return self::FAILURE;
        }
        $r = $importer->import($file, $images);
        $this->info("Updated {$r['rooms']} rooms and {$r['pieces']} plan codes, imported {$r['images']} images and {$r['examples']} examples, {$r['picks']} Pinterest picks saved.");
        if ($r['unmatched']) {
            $this->warn('No app room for: '.implode(', ', $r['unmatched']));
        }

        return self::SUCCESS;
    }
}
