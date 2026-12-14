<?php

namespace App\Console\Commands\Indexer;

use App\Exceptions\Console\FileNotFoundException;
use App\Models\Anime;
use App\Models\Manga;
use App\Models\Character;
use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Jikan\Parser\AnimeParser;
use Jikan\Parser\MangaParser;
use Jikan\Parser\CharacterParser;
use Jikan\Parser\PersonParser;

class ItemsIndexer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'indexer:items {family}
        {--source=auto : Source auto|harvest|purarue}
        {--failed : Run only entries that failed to index last time}
        {--resume : Resume from the last position}
        {--reverse : Start from the end of the array}
        {--index=0 : Start from a specific index}
        {--delay=3 : Set a delay between requests}
        {--timeout=30 : Set timeout per request in seconds}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generic indexer for anime, manga, character, or people';

    /**
     * @var array
     */
    private array $ids = [];

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     * @throws FileNotFoundException
     */
    public function handle()
    {
        $family = $this->argument('family');
        $source = $this->option('source') ?? 'auto';
        $failed = $this->option('failed') ?? false;
        $resume = $this->option('resume') ?? false;
        $reverse = $this->option('reverse') ?? false;
        $index = $this->option('index') ?? 0;
        $delay = $this->option('delay') ?? 3;
        $timeout = $this->option('timeout') ?? 30;

        $index = (int)$index;
        $delay = (int)$delay;
        $timeout = (int)$timeout;

        $this->info("Info: ItemsIndexer indexing {$family}");

        if ($failed && Storage::exists("indexer/items_{$family}_failed")) {
            $this->ids = $this->loadFailedMalIds("items_{$family}");
        }

        if (!$failed) {
            $this->ids = $this->fetchMalIds($family, $source);
        }

        // start from the end
        if ($reverse) {
            $this->ids = array_reverse($this->ids);
        }

        // Resume
        if ($resume && Storage::exists("indexer/items_{$family}_save")) {
            $index = (int)Storage::get("indexer/items_{$family}_save");

            $this->info("Resuming from index: {$index}");
        }

        // check if index even exists
        if ($index > 0 && !isset($this->ids[$index])) {
            $index = 0;
            $this->warn('Invalid index; set back to 0');
        }

        // initialize and index
        Storage::put("indexer/items_{$family}_save", 0);

        $count = count($this->ids);
        $failedIds = [];
        $success = [];

        echo "{$count} entries available\n";
        for ($i = $index; $i <= ($count - 1); $i++) {
            $id = $this->ids[$i];

            $url = env('APP_URL') . "/v4/{$family}/{$id}";

            echo "Indexing/Updating " . ($i + 1) . "/{$count} {$url} [MAL ID: {$id}] \n";

            try {
                $response = json_decode(file_get_contents($url), true);

                if (isset($response['error']) && $response['status'] != 404) {
                    echo "[SKIPPED] Failed to fetch {$url} - {$response['error']}\n";
                    $failedIds[] = $id;
                    Storage::put("indexer/items_{$family}_failed", json_encode($failedIds));
                }

                sleep($delay);
            } catch (\Exception $e) {
                echo "[SKIPPED] Failed to fetch {$url}\n";
                $failedIds[] = $id;
                Storage::put("indexer/items_{$family}_failed", json_encode($failedIds));
            }

            $success[] = $id;
            Storage::put("indexer/items_{$family}_save", $i);
        }

        Storage::delete("indexer/items_{$family}_save");

        echo "---------\nIndexing complete\n";
        echo count($success) . " entries indexed or updated\n";
        echo count($failedIds) . " entries failed to index or update. Re-run with --failed to requeue failed entries only\n";
    }

    /**
     * @return array
     * @throws FileNotFoundException
     */
    private function fetchMalIds(string $family, string $source): array
    {
        $this->info("Fetching MAL ID Cache for {$family}");

        $malCacheBase = 'https://raw.githubusercontent.com/purarue/mal-id-cache/master/cache';

        if ($source === 'purarue') {
            $cacheFile = "{$family}_cache.json";
            $ids = json_decode(
                file_get_contents("{$malCacheBase}/{$cacheFile}",
                false,
                stream_context_create(['http' => ['timeout' => 30]])),
                true
            );
            $ids = array_merge($ids['sfw'], $ids['nsfw']);
            sort($ids, SORT_NUMERIC);
        } elseif ($source === 'harvest') {
            // Harvest from already indexed anime/manga
            if ($family === 'anime' || $family === 'manga') {
                $this->info("Harvesting {$family} ids from existing database...");
                if ($family === 'anime') {
                    $ids = Anime::pluck('mal_id')->toArray();
                } else {
                    $ids = Manga::pluck('mal_id')->toArray();
                }
            } else {
                $ids = [];
            }
        } else {
            // source = auto: try purarue first, fall back to harvest
            $this->info("Auto source: trying purarue cache...");
            $cacheFile = "{$family}_cache.json";
            $ids = @json_decode(
                file_get_contents("{$malCacheBase}/{$cacheFile}",
                false,
                stream_context_create(['http' => ['timeout' => 30]])),
                true
            );

            if (isset($ids['sfw']) && count($ids['sfw']) > 0) {
                $ids = array_merge($ids['sfw'], $ids['nsfw']);
                sort($ids, SORT_NUMERIC);
                $count = count($ids);
                $this->info("Found {$count} IDs from purarue cache");
            } else {
                $this->info("No purarue cache found, harvesting from database...");
                if ($family === 'anime' || $family === 'manga') {
                    if ($family === 'anime') {
                        $ids = Anime::pluck('mal_id')->toArray();
                    } else {
                        $ids = Manga::pluck('mal_id')->toArray();
                    }
                } else {
                    $ids = [];
                }
            }
        }

        Storage::put("indexer/{$family}_mal_id.json", json_encode($ids));

        return json_decode(Storage::get("indexer/{$family}_mal_id.json"));
    }

    /**
     * @return array
     * @throws FileNotFoundException
     */
    private function loadFailedMalIds(string $fileKey): array
    {
        if (!Storage::exists("indexer/{$fileKey}.failed")) {
            throw new FileNotFoundException("\"indexer/{$fileKey}.failed\" does not exist");
        }

        return json_decode(Storage::get("indexer/{$fileKey}.failed"));
    }
}