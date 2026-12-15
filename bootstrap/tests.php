<?php

use App\Models\JikanApiModel;
use HaydenPierce\ClassFinder\ClassFinder;
use Jean85\PrettyVersions;

require_once __DIR__.'/../vendor/autoload.php';

/*
    Defines
*/
defined('JIKAN_PARSER_VERSION') or define('JIKAN_PARSER_VERSION', (string) PrettyVersions::getVersion('jikan-me/jikan'));

$classNamesCachePath = __DIR__.'/../storage/app';
// this line only works if dev dependencies are installed
$classes = ClassFinder::getClassesInNamespace('App\\Models', ClassFinder::RECURSIVE_MODE);
$jikanModels = array_values(
    array_filter($classes, fn ($class) => is_subclass_of($class, JikanApiModel::class))
);
file_put_contents($classNamesCachePath.'/jikan_model_classes.json', json_encode($jikanModels));
