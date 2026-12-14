<?php

use Illuminate\Support\Facades\Schedule;

// Update Scheduled Anime and current season data daily
// since they're airing, they're more prone to
// have their information updated
Schedule::command('indexer:anime-schedule')->daily();

Schedule::command('indexer:anime-current-season')->daily();

// Update common indexes daily
Schedule::command('indexer:common')->daily();

Schedule::command('indexer:genres')->daily();

Schedule::command('indexer:producers')->daily();

Schedule::command('indexer:anime-sweep')->daily();

Schedule::command('indexer:manga-sweep')->daily();
