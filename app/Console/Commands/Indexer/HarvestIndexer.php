<?php

namespace App\Console\Commands\Indexer;

use App\Exceptions\Console\FileNotFoundException;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Manga;
use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class HarvestIndexer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'indexer:harvest {family}
        {--kind=all : Index kind (anime|manga)}
        {--no-staff : Skip staff indexation}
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
    protected $description = 'Phase A: Relational indexer - harvest character and people IDs';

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
     *
     * @throws FileNotFoundException
     */
    public function handle()
    {
        $family = $this->argument('family');
        $kind = $this->option('kind') ?? 'all';
        $noStaff = $this->option('no-staff') ?? false;
        $failed = $this->option('failed') ?? false;
        $resume = $this->option('resume') ?? false;
        $reverse = $this->option('reverse') ?? false;
        $index = $this->option('index') ?? 0;
        $delay = $this->option('delay') ?? 3;
        $timeout = $this->option('timeout') ?? 30;

        $index = (int) $index;
        $delay = (int) $delay;
        $timeout = (int) $timeout;

        $this->info("Info: HarvestIndexer Phase A for {$family} (kind={$kind})");

        $animeIds = [];

        if ($kind === 'all' || $kind === 'anime') {
            $animeIds = Anime::pluck('mal_id')->toArray();
        } elseif ($kind === 'manga') {
            $animeIds = Manga::pluck('mal_id')->toArray();
        }

        if ($resume && Storage::exists("indexer/harvest_{$family}_save")) {
            $index = (int) Storage::get("indexer/harvest_{$family}_save");
            $this->info("Resuming from index: {$index}");
        }

        if ($index > 0 && ! isset($animeIds[$index])) {
            $index = 0;
            $this->warn('Invalid index; set back to 0');
        }

        Storage::put("indexer/harvest_{$family}_save", 0);

        $count = count($animeIds);
        $failedIds = [];
        $success = [];

        echo "{$count} {$family} entries to process\n";
        for ($i = $index; $i <= ($count - 1); $i++) {
            $animeId = $animeIds[$i];

            echo 'Processing '.$family.' '.$animeId.' ['.($i + 1).'/'.$count."]\n";

            try {
                $animeUrl = config('app.url')."/v4/{$family}/{$animeId}";
                $animeData = json_decode(file_get_contents($animeUrl), true);

                if (isset($animeData['error']) && $animeData['status'] == 404) {
                    echo "[SKIPPED] Anime {$animeId} not found (404)\n";
                    $failedIds[] = $animeId;
                    Storage::put("indexer/harvest_{$family}_failed", json_encode($failedIds));

                    continue;
                }

                // Harvest characters from anime/{id}/characters
                $characters = [];
                if (! isset($animeData['characters']) || ! is_array($animeData['characters'])) {
                    // Try to fetch characters endpoint
                    $charUrl = config('app.url')."/v4/anime/{$animeId}/characters";
                    $charData = @json_decode(file_get_contents($charUrl), true);
                    if ($charData && isset($charData['data']) && is_array($charData['data'])) {
                        $characters = $charData['data'];
                    }
                } else {
                    $characters = $animeData['characters'];
                }

                foreach ($characters as $character) {
                    if (isset($character['mal_id'])) {
                        $charId = $character['mal_id'];
                        $exists = Character::where('mal_id', $charId)->exists();
                        if (! $exists) {
                            $characterData = [
                                'mal_id' => $charId,
                                'request_hash' => Character::canonicalKey($charId),
                                'name' => $character['name'] ?? null,
                                'url' => $character['url'] ?? null,
                                'images' => $character['images'] ?? [],
                                'member_favorites' => $character['member_favorites'] ?? 0,
                            ];
                            Character::create($characterData);
                            $success[] = $charId;
                        }
                    }
                }

                // Harvest staff from anime/{id}/staff (if not --no-staff)
                if (! $noStaff) {
                    $staff = [];
                    if (! isset($animeData['staff']) || ! is_array($animeData['staff'])) {
                        $staffUrl = config('app.url')."/v4/anime/{$animeId}/staff";
                        $staffData = @json_decode(file_get_contents($staffUrl), true);
                        if ($staffData && isset($staffData['data']) && is_array($staffData['data'])) {
                            $staff = $staffData['data'];
                        }
                    } else {
                        $staff = $animeData['staff'];
                    }

                    foreach ($staff as $member) {
                        if (isset($member['mal_id'])) {
                            $staffId = $member['mal_id'];
                            $exists = Person::where('mal_id', $staffId)->exists();
                            if (! $exists) {
                                $personData = [
                                    'mal_id' => $staffId,
                                    'request_hash' => Person::canonicalKey($staffId),
                                    'name' => $member['name'] ?? null,
                                    'url' => $member['url'] ?? null,
                                    'images' => $member['images'] ?? [],
                                    'member_favorites' => $member['member_favorites'] ?? 0,
                                ];
                                Person::create($personData);
                                $success[] = $staffId;
                            }
                        }
                    }
                }

                // Harvest characters from manga/{id}/characters (if kind is all or manga)
                if ($kind === 'all' || $kind === 'manga') {
                    $mangaUrl = config('app.url')."/v4/manga/{$animeId}";
                    $mangaData = @json_decode(file_get_contents($mangaUrl), true);

                    if ($mangaData && isset($mangaData['data']) && is_array($mangaData['data'])) {
                        $mangaCharacters = [];
                        if (! isset($mangaData['data']['characters']) || ! is_array($mangaData['data']['characters'])) {
                            $mangaCharUrl = config('app.url')."/v4/manga/{$animeId}/characters";
                            $mangaCharData = @json_decode(file_get_contents($mangaCharUrl), true);
                            if ($mangaCharData && isset($mangaCharData['data']) && is_array($mangaCharData['data'])) {
                                $mangaCharacters = $mangaCharData['data'];
                            }
                        } else {
                            $mangaCharacters = $mangaData['data']['characters'] ?? [];
                        }

                        foreach ($mangaCharacters as $character) {
                            if (isset($character['mal_id'])) {
                                $charId = $character['mal_id'];
                                $exists = Character::where('mal_id', $charId)->exists();
                                if (! $exists) {
                                    $characterData = [
                                        'mal_id' => $charId,
                                        'request_hash' => Character::canonicalKey($charId),
                                        'name' => $character['name'] ?? null,
                                        'url' => $character['url'] ?? null,
                                        'images' => $character['images'] ?? [],
                                        'member_favorites' => $character['member_favorites'] ?? 0,
                                    ];
                                    Character::create($characterData);
                                    $success[] = $charId;
                                }
                            }
                        }
                    }
                }

                // Save progress
                Storage::put("indexer/harvest_{$family}_save", $i + 1);

            } catch (\Exception $e) {
                echo "[ERROR] {$e->getMessage()}\n";
                $failedIds[] = $animeId;
                Storage::put("indexer/harvest_{$family}_failed", json_encode($failedIds));
            }

            // Delay between requests
            if ($i < $count - 1) {
                sleep($delay);
            }
        }

        Storage::delete("indexer/harvest_{$family}_save");

        echo "---------\nHarvest complete\n";
        echo count($success)." new characters/people indexed\n";
        if (count($failedIds) > 0) {
            echo count($failedIds)." entries failed. Re-run with --failed to requeue\n";
        }
    }
}
