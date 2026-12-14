<?php return array (
  'types' => 
  array (
    'DateTime' => 
    array (
      'kind' => 'ScalarTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'DateTime',
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'scalar',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'StringValue',
                'value' => 'Nuwave\\Lighthouse\\Schema\\Types\\Scalars\\DateTime',
                'block' => false,
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'class',
              ),
            ),
          ),
        ),
      ),
    ),
    'GlobalIdDecode' => 
    array (
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'GlobalIdDecode',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'ARRAY',
          ),
          'directives' => 
          array (
          ),
        ),
        1 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'TYPE',
          ),
          'directives' => 
          array (
          ),
        ),
        2 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'ID',
          ),
          'directives' => 
          array (
          ),
        ),
      ),
    ),
    'PageInfo' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'PageInfo',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'shareable',
          ),
          'arguments' => 
          array (
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'hasNextPage',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Boolean',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'hasPreviousPage',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Boolean',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'startCursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'endCursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
      ),
    ),
    'Anime' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'Anime',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'key',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'StringValue',
                'value' => 'malId',
                'block' => false,
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'fields',
              ),
            ),
          ),
        ),
        1 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'id',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The globally unique identifier of the anime.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'malId',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Int',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'inaccessible',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id used as the federation key.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'aid',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The raw MyAnimeList id kept for backwards-compatible client operations.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'title',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The title as MyAnimeList writes it (romanised Japanese).',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'titleEnglish',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The English title; null when it has none.',
            'block' => true,
          ),
        ),
        5 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'titleJapanese',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The title in Japanese; null when unknown.',
            'block' => true,
          ),
        ),
        6 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'synopsis',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The plot, as MyAnimeList writes it.',
            'block' => true,
          ),
        ),
        7 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'imageUrl',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cover: the large JPG when there is one, else the regular one.',
            'block' => true,
          ),
        ),
        8 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'score',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Float',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The mean score from 1 to 10; null when nobody scored it.',
            'block' => true,
          ),
        ),
        9 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'episodes',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many episodes it has; null when unknown or still airing without a count.',
            'block' => true,
          ),
        ),
        10 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'status',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The airing status as the source writes it (`Finished Airing`, `Currently Airing`...).',
            'block' => true,
          ),
        ),
        11 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'year',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The year it started airing; null when unknown.',
            'block' => true,
          ),
        ),
        12 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'mediaType',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The kind of media as the source calls it: Jikan\'s `type` (TV, Movie, OVA...) or MyAnimeList\'s `media_type` (tv, movie, ova...).',
            'block' => true,
          ),
        ),
        13 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'rank',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The position on MyAnimeList\'s ranking by score; null when unranked.',
            'block' => true,
          ),
        ),
        14 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'popularity',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The position on MyAnimeList\'s popularity ranking.',
            'block' => true,
          ),
        ),
        15 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'startDate',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'When it started airing, as `YYYY-MM-DD` (`YYYY-MM` or `YYYY` when MyAnimeList only knows that); null when unknown.',
            'block' => true,
          ),
        ),
        16 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'endDate',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'When it finished airing, in the format of `startDate`.',
            'block' => true,
          ),
        ),
        17 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'genres',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'kinds',
              ),
              'type' => 
              array (
                'kind' => 'ListType',
                'type' => 
                array (
                  'kind' => 'NonNullType',
                  'type' => 
                  array (
                    'kind' => 'NamedType',
                    'name' => 
                    array (
                      'kind' => 'Name',
                      'value' => 'GenreKind',
                    ),
                  ),
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'ListType',
            'type' => 
            array (
              'kind' => 'NonNullType',
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Genre',
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The genres, themes and demographics of the anime; `kinds` keeps only those listed (all of them without it).',
            'block' => true,
          ),
        ),
        18 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'studios',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'ListType',
            'type' => 
            array (
              'kind' => 'NonNullType',
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Company',
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The studios that made the anime.',
            'block' => true,
          ),
        ),
        19 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'licensors',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'ListType',
            'type' => 
            array (
              'kind' => 'NonNullType',
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Company',
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The companies that license the anime.',
            'block' => true,
          ),
        ),
        20 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'characters',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'defaultValue' => 
              array (
                'kind' => 'IntValue',
                'value' => '10',
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'AnimeCharacterConnection',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The characters, the best loved first, with their role and who voices them.',
            'block' => true,
          ),
        ),
        21 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pictures',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'defaultValue' => 
              array (
                'kind' => 'IntValue',
                'value' => '10',
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'AnimePictureConnection',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The gallery of pictures of the anime.',
            'block' => true,
          ),
        ),
        22 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'relations',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'defaultValue' => 
              array (
                'kind' => 'IntValue',
                'value' => '20',
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'AnimeRelationConnection',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The works the anime relates to (sequel, prequel, adaptation...).',
            'block' => true,
          ),
        ),
        23 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'recommendations',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'defaultValue' => 
              array (
                'kind' => 'IntValue',
                'value' => '10',
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'AnimeRecommendationConnection',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The animes people recommend after this one, the most voted first.',
            'block' => true,
          ),
        ),
        24 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'episodeList',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'defaultValue' => 
              array (
                'kind' => 'IntValue',
                'value' => '25',
              ),
              'directives' => 
              array (
              ),
              'description' => 
              array (
                'kind' => 'StringValue',
                'value' => 'How many episodes the page holds, reading forward or around an episode.',
                'block' => true,
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
              'description' => 
              array (
                'kind' => 'StringValue',
                'value' => 'The cursor of the episode the page starts after.',
                'block' => true,
              ),
            ),
            2 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'last',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'directives' => 
              array (
              ),
              'description' => 
              array (
                'kind' => 'StringValue',
                'value' => 'How many episodes the page holds, reading backward from `before` (or from the end).',
                'block' => true,
              ),
            ),
            3 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'before',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
              'description' => 
              array (
                'kind' => 'StringValue',
                'value' => 'The cursor of the episode the page ends before.',
                'block' => true,
              ),
            ),
            4 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'around',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'directives' => 
              array (
              ),
              'description' => 
              array (
                'kind' => 'StringValue',
                'value' => 'The episode number the page opens on: the page of `first` episodes that holds it, centred when it can be, and
ending at the last episode when the number is past the end. Takes precedence over `after`, `before` and `last`.',
                'block' => true,
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'AnimeEpisodeConnection',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The episodes in number order, one page at a time. The numbering is MyAnimeList\'s for this entry (each season is its
own anime there). An anime the source has no episodes for answers an empty list; `episodes` stays the count.
Pages forward with `first`/`after`, backward with `last`/`before`, or opens on an episode with `around`.',
            'block' => true,
          ),
        ),
        25 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'background',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The trivia and behind-the-scenes text of the anime; null when the source has none.',
            'block' => true,
          ),
        ),
        26 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'themeSongs',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'ThemeSong',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The openings and endings, openings first, each in the order MyAnimeList lists them; empty when the source has none.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'An anime from the public Jikan catalog backed by MyAnimeList.
The lists of the anime (genres, companies, characters, pictures, relations, recommendations) are read from our own
base and cost nothing unless selected: a screen that lists animes asks only for title and image. Each of them is
null, with a retryable `NOT_FOUND` error on that field alone, while the Jikan is down and the base has not got it yet.',
        'block' => true,
      ),
    ),
    'ThemeSongKind' => 
    array (
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'ThemeSongKind',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'OPENING',
          ),
          'directives' => 
          array (
          ),
        ),
        1 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'ENDING',
          ),
          'directives' => 
          array (
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'Whether a theme song opens or closes the episodes it plays in.',
        'block' => true,
      ),
    ),
    'EpisodeRange' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'EpisodeRange',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'from',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Int',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'to',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A range of episodes; `to` is null while the song is still on air.',
        'block' => true,
      ),
    ),
    'ThemeSong' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'ThemeSong',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'kind',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ThemeSongKind',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'sequence',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Int',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The number of the song among the openings (or endings) of the anime.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'title',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'japaneseTitle',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'performer',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        5 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'performerNative',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        6 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'episodes',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'EpisodeRange',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
        ),
        7 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'raw',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The string as MyAnimeList writes it.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'An opening or an ending as MyAnimeList lists it. A string the catalogue could not read keeps only `kind`, `sequence`
and `raw`.',
        'block' => true,
      ),
    ),
    'GenreKind' => 
    array (
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'GenreKind',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'GENRE',
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'A genre (Action, Drama...).',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'EXPLICIT',
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'An explicit genre.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'THEME',
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'A theme (School, Isekai...).',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'DEMOGRAPHIC',
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'A target audience (Shounen, Seinen...).',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'Where the anime lists a genre.',
        'block' => true,
      ),
    ),
    'Genre' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'Genre',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'id',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id of the genre.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'name',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The name of the genre.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'url',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The page of the genre on MyAnimeList.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'kind',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'GenreKind',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where the anime lists it.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A genre, theme or demographic of MyAnimeList.',
        'block' => true,
      ),
    ),
    'Company' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'Company',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'id',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id of the company.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'name',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The name of the company.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'url',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The page of the company on MyAnimeList.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A studio, producer or licensor of MyAnimeList.',
        'block' => true,
      ),
    ),
    'ImageSet' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'ImageSet',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'jpg',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'ImageUrls',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The JPG sizes; null when there is none.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'webp',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'ImageUrls',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The WebP sizes; null when there is none.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'One picture in the formats MyAnimeList serves.',
        'block' => true,
      ),
    ),
    'ImageUrls' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'ImageUrls',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'image',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The regular size.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'small',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The small size.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'medium',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The medium size.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'large',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The large size.',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'maximum',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The maximum size.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'The URLs of one image format, by size.',
        'block' => true,
      ),
    ),
    'Character' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'Character',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'id',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id of the character.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'name',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The name of the character.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'url',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The page of the character on MyAnimeList.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'images',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'ImageSet',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The pictures of the character; null when there is none.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A character of MyAnimeList.',
        'block' => true,
      ),
    ),
    'Person' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'Person',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'id',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id of the person.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'name',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The name of the person.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'url',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The page of the person on MyAnimeList.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'images',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'ImageSet',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The pictures of the person; null when there is none.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A person of MyAnimeList, here a voice actor.',
        'block' => true,
      ),
    ),
    'VoiceCredit' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'VoiceCredit',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'person',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Person',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The voice actor.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'language',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The language of the voice, as MyAnimeList writes it (`Japanese`, `English`...).',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'Who voices a character in one language.',
        'block' => true,
      ),
    ),
    'AnimeCharacterConnection' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeCharacterConnection',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'edges',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'AnimeCharacterEdge',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The characters of this page.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pageInfo',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'PageInfo',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where this page is in the list.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'totalCount',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many characters the anime has.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A page of the characters of an anime.',
        'block' => true,
      ),
    ),
    'AnimeCharacterEdge' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeCharacterEdge',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cursor that points at this character.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'node',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Character',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The character.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'role',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The role in the anime (`Main`, `Supporting`).',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'favorites',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many people marked the character as a favorite; null when unknown.',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'voices',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'language',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'VoiceCredit',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Who voices the character in the anime; `language` keeps only that language (all of them without it).',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A character in an anime: the role and the voices belong to the anime, not to the character.',
        'block' => true,
      ),
    ),
    'AnimePictureConnection' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimePictureConnection',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'edges',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'AnimePictureEdge',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The pictures of this page.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pageInfo',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'PageInfo',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where this page is in the list.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'totalCount',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many pictures the anime has.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A page of the pictures of an anime.',
        'block' => true,
      ),
    ),
    'AnimePictureEdge' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimePictureEdge',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cursor that points at this picture.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'node',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ImageSet',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The picture.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A picture in the gallery of an anime.',
        'block' => true,
      ),
    ),
    'AnimeRelationConnection' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeRelationConnection',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'edges',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'AnimeRelationEdge',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The relations of this page.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pageInfo',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'PageInfo',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where this page is in the list.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'totalCount',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many relations the anime has.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A page of the works an anime relates to.',
        'block' => true,
      ),
    ),
    'AnimeRelationEdge' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeRelationEdge',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cursor that points at this relation.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'node',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'WorkRef',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The related work.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'relation',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The kind of relation, as MyAnimeList writes it (`Sequel`, `Prequel`, `Adaptation`...).',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'How an anime relates to another work.',
        'block' => true,
      ),
    ),
    'WorkRef' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'WorkRef',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'malId',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id of the work.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'type',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => '`anime` or `manga`, as MyAnimeList writes it.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'name',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The name of the work.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'url',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The page of the work on MyAnimeList.',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'anime',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Anime',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The complete anime; null when the work is not an anime. Read in batch from the catalog, only if selected.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A work an anime relates to: an anime, or a manga or novel the catalog has no entity for.',
        'block' => true,
      ),
    ),
    'AnimeRecommendationConnection' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeRecommendationConnection',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'edges',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'AnimeRecommendationEdge',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The recommendations of this page.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pageInfo',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'PageInfo',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where this page is in the list.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'totalCount',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many recommendations the anime has.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A page of the animes people recommend after an anime.',
        'block' => true,
      ),
    ),
    'AnimeRecommendationEdge' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeRecommendationEdge',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cursor that points at this recommendation.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'node',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'AnimeRef',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The recommended anime, as the summary the catalog keeps (a card needs nothing else).',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'votes',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Int',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many people recommended it.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A recommended anime with the people who voted for it.',
        'block' => true,
      ),
    ),
    'AnimeEpisodeConnection' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeEpisodeConnection',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'edges',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'AnimeEpisodeEdge',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The episodes of this page.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pageInfo',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'PageInfo',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where this page is in the list.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'totalCount',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many episodes the catalog holds for the anime.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A page of the episodes of an anime.',
        'block' => true,
      ),
    ),
    'AnimeEpisodeEdge' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeEpisodeEdge',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cursor that points at this episode.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'node',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'AnimeEpisode',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The episode.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'An episode in the list of an anime.',
        'block' => true,
      ),
    ),
    'AnimeEpisode' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeEpisode',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'number',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Int',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The number of the episode in its anime, from 1.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'title',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The title as the source writes it (English when it has one).',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'titleJapanese',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The title in Japanese.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'aired',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'DateTime',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'When it aired; null when unknown.',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'filler',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Boolean',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Whether the episode is filler, outside the story of the source material.',
            'block' => true,
          ),
        ),
        5 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'recap',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Boolean',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Whether the episode recaps earlier ones.',
            'block' => true,
          ),
        ),
        6 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'synopsis',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The synopsis of the episode. The list does not carry it: it is null until it has been fetched, and asking for it of
an episode that has none starts the fetch in the background, so a later read has it. Null for good when the source
has no synopsis.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'One episode of an anime.',
        'block' => true,
      ),
    ),
    'AnimeRef' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeRef',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cacheControl',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'IntValue',
                'value' => '300',
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'maxAge',
              ),
            ),
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'id',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'ID',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'kind' => 'Directive',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'globalId',
              ),
              'arguments' => 
              array (
              ),
            ),
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The MyAnimeList id of the anime.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'title',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The title.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'url',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The page of the anime on MyAnimeList.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'images',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'ImageSet',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The pictures of the anime; null when there is none.',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'anime',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Anime',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The complete anime, read in batch from the catalog only if selected.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'The summary of an anime kept where another anime cites it: enough for a card, without reading the anime.',
        'block' => true,
      ),
    ),
    'AnimeConnection' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeConnection',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'shareable',
          ),
          'arguments' => 
          array (
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'edges',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'AnimeEdge',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The animes of this page.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'pageInfo',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'PageInfo',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Where this page is in the list.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'totalCount',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Int',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'How many animes the list has, when the source says.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'A page of animes.',
        'block' => true,
      ),
    ),
    'AnimeEdge' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'AnimeEdge',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'shareable',
          ),
          'arguments' => 
          array (
          ),
        ),
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'cursor',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The cursor that points at this anime.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'node',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'Anime',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The anime.',
            'block' => true,
          ),
        ),
      ),
      'description' => 
      array (
        'kind' => 'StringValue',
        'value' => 'An anime in a page.',
        'block' => true,
      ),
    ),
    'Query' => 
    array (
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'Query',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'animes',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'AnimeConnection',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The animes of the top of MyAnimeList.',
            'block' => true,
          ),
        ),
        1 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'anime',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'id',
              ),
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'Int',
                  ),
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Anime',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'An anime by its MyAnimeList id; `NOT_FOUND` when MyAnimeList does not know it.',
            'block' => true,
          ),
        ),
        2 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'animeByAid',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'aid',
              ),
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'Int',
                  ),
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'Anime',
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'An anime by its MyAnimeList id, as the course and the sign-up name it; same as `anime`.',
            'block' => true,
          ),
        ),
        3 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'searchAnimes',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'query',
              ),
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'String',
                  ),
                ),
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
            2 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'after',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'String',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'NamedType',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'AnimeConnection',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'Animes whose title matches the text.',
            'block' => true,
          ),
        ),
        4 => 
        array (
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'animeRecommendations',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'animeId',
              ),
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'Int',
                  ),
                ),
              ),
              'directives' => 
              array (
              ),
            ),
            1 => 
            array (
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'first',
              ),
              'type' => 
              array (
                'kind' => 'NamedType',
                'name' => 
                array (
                  'kind' => 'Name',
                  'value' => 'Int',
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'kind' => 'NonNullType',
            'type' => 
            array (
              'kind' => 'ListType',
              'type' => 
              array (
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'kind' => 'NamedType',
                  'name' => 
                  array (
                    'kind' => 'Name',
                    'value' => 'Anime',
                  ),
                ),
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'kind' => 'StringValue',
            'value' => 'The animes recommended after the given one, the most voted first.',
            'block' => true,
          ),
        ),
        5 => 
        array (
          'loc' => 
          array (
            'start' => 4,
            'end' => 138,
          ),
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 4,
              'end' => 13,
            ),
            'kind' => 'Name',
            'value' => '_entities',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 23,
                'end' => 48,
              ),
              'kind' => 'InputValueDefinition',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 23,
                  'end' => 38,
                ),
                'kind' => 'Name',
                'value' => 'representations',
              ),
              'type' => 
              array (
                'loc' => 
                array (
                  'start' => 40,
                  'end' => 48,
                ),
                'kind' => 'NonNullType',
                'type' => 
                array (
                  'loc' => 
                  array (
                    'start' => 40,
                    'end' => 47,
                  ),
                  'kind' => 'ListType',
                  'type' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 41,
                      'end' => 46,
                    ),
                    'kind' => 'NonNullType',
                    'type' => 
                    array (
                      'loc' => 
                      array (
                        'start' => 41,
                        'end' => 45,
                      ),
                      'kind' => 'NamedType',
                      'name' => 
                      array (
                        'loc' => 
                        array (
                          'start' => 41,
                          'end' => 45,
                        ),
                        'kind' => 'Name',
                        'value' => '_Any',
                      ),
                    ),
                  ),
                ),
              ),
              'directives' => 
              array (
              ),
            ),
          ),
          'type' => 
          array (
            'loc' => 
            array (
              'start' => 56,
              'end' => 66,
            ),
            'kind' => 'NonNullType',
            'type' => 
            array (
              'loc' => 
              array (
                'start' => 56,
                'end' => 65,
              ),
              'kind' => 'ListType',
              'type' => 
              array (
                'loc' => 
                array (
                  'start' => 57,
                  'end' => 64,
                ),
                'kind' => 'NamedType',
                'name' => 
                array (
                  'loc' => 
                  array (
                    'start' => 57,
                    'end' => 64,
                  ),
                  'kind' => 'Name',
                  'value' => '_Entity',
                ),
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 67,
                'end' => 138,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 68,
                  'end' => 73,
                ),
                'kind' => 'Name',
                'value' => 'field',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 74,
                    'end' => 137,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 84,
                      'end' => 137,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'Nuwave\\Lighthouse\\Federation\\Resolvers\\Entities',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 74,
                      'end' => 82,
                    ),
                    'kind' => 'Name',
                    'value' => 'resolver',
                  ),
                ),
              ),
            ),
          ),
        ),
        6 => 
        array (
          'loc' => 
          array (
            'start' => 3,
            'end' => 93,
          ),
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 3,
              'end' => 11,
            ),
            'kind' => 'Name',
            'value' => '_service',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'loc' => 
            array (
              'start' => 13,
              'end' => 22,
            ),
            'kind' => 'NonNullType',
            'type' => 
            array (
              'loc' => 
              array (
                'start' => 13,
                'end' => 21,
              ),
              'kind' => 'NamedType',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 13,
                  'end' => 21,
                ),
                'kind' => 'Name',
                'value' => '_Service',
              ),
            ),
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 23,
                'end' => 93,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 24,
                  'end' => 29,
                ),
                'kind' => 'Name',
                'value' => 'field',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 30,
                    'end' => 92,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 40,
                      'end' => 92,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'Nuwave\\Lighthouse\\Federation\\Resolvers\\Service',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 30,
                      'end' => 38,
                    ),
                    'kind' => 'Name',
                    'value' => 'resolver',
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    ),
    'SortOrder' => 
    array (
      'loc' => 
      array (
        'start' => 21,
        'end' => 301,
      ),
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 91,
          'end' => 100,
        ),
        'kind' => 'Name',
        'value' => 'SortOrder',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 127,
            'end' => 189,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 186,
              'end' => 189,
            ),
            'kind' => 'Name',
            'value' => 'ASC',
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 127,
              'end' => 161,
            ),
            'kind' => 'StringValue',
            'value' => 'Sort records in ascending order.',
            'block' => false,
          ),
        ),
        1 => 
        array (
          'loc' => 
          array (
            'start' => 215,
            'end' => 279,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 275,
              'end' => 279,
            ),
            'kind' => 'Name',
            'value' => 'DESC',
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 215,
              'end' => 250,
            ),
            'kind' => 'StringValue',
            'value' => 'Sort records in descending order.',
            'block' => false,
          ),
        ),
      ),
      'description' => 
      array (
        'loc' => 
        array (
          'start' => 21,
          'end' => 65,
        ),
        'kind' => 'StringValue',
        'value' => 'Directions for ordering a list of records.',
        'block' => false,
      ),
    ),
    'OrderByRelationAggregateFunction' => 
    array (
      'loc' => 
      array (
        'start' => 21,
        'end' => 276,
      ),
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 125,
          'end' => 157,
        ),
        'kind' => 'Name',
        'value' => 'OrderByRelationAggregateFunction',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 184,
            'end' => 254,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 227,
              'end' => 232,
            ),
            'kind' => 'Name',
            'value' => 'COUNT',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 233,
                'end' => 254,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 234,
                  'end' => 238,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 239,
                    'end' => 253,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 246,
                      'end' => 253,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'count',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 239,
                      'end' => 244,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 184,
              'end' => 202,
            ),
            'kind' => 'StringValue',
            'value' => 'Amount of items.',
            'block' => false,
          ),
        ),
      ),
      'description' => 
      array (
        'loc' => 
        array (
          'start' => 21,
          'end' => 99,
        ),
        'kind' => 'StringValue',
        'value' => 'Aggregate functions when ordering by a relation without specifying a column.',
        'block' => false,
      ),
    ),
    'OrderByRelationWithColumnAggregateFunction' => 
    array (
      'loc' => 
      array (
        'start' => 21,
        'end' => 616,
      ),
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 123,
          'end' => 165,
        ),
        'kind' => 'Name',
        'value' => 'OrderByRelationWithColumnAggregateFunction',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 192,
            'end' => 250,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 227,
              'end' => 230,
            ),
            'kind' => 'Name',
            'value' => 'AVG',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 231,
                'end' => 250,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 232,
                  'end' => 236,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 237,
                    'end' => 249,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 244,
                      'end' => 249,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'avg',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 237,
                      'end' => 242,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 192,
              'end' => 202,
            ),
            'kind' => 'StringValue',
            'value' => 'Average.',
            'block' => false,
          ),
        ),
        1 => 
        array (
          'loc' => 
          array (
            'start' => 276,
            'end' => 334,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 311,
              'end' => 314,
            ),
            'kind' => 'Name',
            'value' => 'MIN',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 315,
                'end' => 334,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 316,
                  'end' => 320,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 321,
                    'end' => 333,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 328,
                      'end' => 333,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'min',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 321,
                      'end' => 326,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 276,
              'end' => 286,
            ),
            'kind' => 'StringValue',
            'value' => 'Minimum.',
            'block' => false,
          ),
        ),
        2 => 
        array (
          'loc' => 
          array (
            'start' => 360,
            'end' => 418,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 395,
              'end' => 398,
            ),
            'kind' => 'Name',
            'value' => 'MAX',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 399,
                'end' => 418,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 400,
                  'end' => 404,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 405,
                    'end' => 417,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 412,
                      'end' => 417,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'max',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 405,
                      'end' => 410,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 360,
              'end' => 370,
            ),
            'kind' => 'StringValue',
            'value' => 'Maximum.',
            'block' => false,
          ),
        ),
        3 => 
        array (
          'loc' => 
          array (
            'start' => 444,
            'end' => 498,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 475,
              'end' => 478,
            ),
            'kind' => 'Name',
            'value' => 'SUM',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 479,
                'end' => 498,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 480,
                  'end' => 484,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 485,
                    'end' => 497,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 492,
                      'end' => 497,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'sum',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 485,
                      'end' => 490,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 444,
              'end' => 450,
            ),
            'kind' => 'StringValue',
            'value' => 'Sum.',
            'block' => false,
          ),
        ),
        4 => 
        array (
          'loc' => 
          array (
            'start' => 524,
            'end' => 594,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 567,
              'end' => 572,
            ),
            'kind' => 'Name',
            'value' => 'COUNT',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 573,
                'end' => 594,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 574,
                  'end' => 578,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 579,
                    'end' => 593,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 586,
                      'end' => 593,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'count',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 579,
                      'end' => 584,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 524,
              'end' => 542,
            ),
            'kind' => 'StringValue',
            'value' => 'Amount of items.',
            'block' => false,
          ),
        ),
      ),
      'description' => 
      array (
        'loc' => 
        array (
          'start' => 21,
          'end' => 97,
        ),
        'kind' => 'StringValue',
        'value' => 'Aggregate functions when ordering by a relation that may specify a column.',
        'block' => false,
      ),
    ),
    'OrderByClause' => 
    array (
      'loc' => 
      array (
        'start' => 12,
        'end' => 278,
      ),
      'kind' => 'InputObjectTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 67,
          'end' => 80,
        ),
        'kind' => 'Name',
        'value' => 'OrderByClause',
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 99,
            'end' => 170,
          ),
          'kind' => 'InputValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 155,
              'end' => 161,
            ),
            'kind' => 'Name',
            'value' => 'column',
          ),
          'type' => 
          array (
            'loc' => 
            array (
              'start' => 163,
              'end' => 170,
            ),
            'kind' => 'NonNullType',
            'type' => 
            array (
              'loc' => 
              array (
                'start' => 163,
                'end' => 169,
              ),
              'kind' => 'NamedType',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 163,
                  'end' => 169,
                ),
                'kind' => 'Name',
                'value' => 'String',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 99,
              'end' => 138,
            ),
            'kind' => 'StringValue',
            'value' => 'The column that is used for ordering.',
            'block' => false,
          ),
        ),
        1 => 
        array (
          'loc' => 
          array (
            'start' => 188,
            'end' => 264,
          ),
          'kind' => 'InputValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 247,
              'end' => 252,
            ),
            'kind' => 'Name',
            'value' => 'order',
          ),
          'type' => 
          array (
            'loc' => 
            array (
              'start' => 254,
              'end' => 264,
            ),
            'kind' => 'NonNullType',
            'type' => 
            array (
              'loc' => 
              array (
                'start' => 254,
                'end' => 263,
              ),
              'kind' => 'NamedType',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 254,
                  'end' => 263,
                ),
                'kind' => 'Name',
                'value' => 'SortOrder',
              ),
            ),
          ),
          'directives' => 
          array (
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 188,
              'end' => 230,
            ),
            'kind' => 'StringValue',
            'value' => 'The direction that is used for ordering.',
            'block' => false,
          ),
        ),
      ),
      'description' => 
      array (
        'loc' => 
        array (
          'start' => 12,
          'end' => 48,
        ),
        'kind' => 'StringValue',
        'value' => 'Allows ordering a list of records.',
        'block' => false,
      ),
    ),
    'Trashed' => 
    array (
      'loc' => 
      array (
        'start' => 25,
        'end' => 530,
      ),
      'kind' => 'EnumTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 128,
          'end' => 135,
        ),
        'kind' => 'Name',
        'value' => 'Trashed',
      ),
      'directives' => 
      array (
      ),
      'values' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 166,
            'end' => 250,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 225,
              'end' => 229,
            ),
            'kind' => 'Name',
            'value' => 'ONLY',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 230,
                'end' => 250,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 231,
                  'end' => 235,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 236,
                    'end' => 249,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 243,
                      'end' => 249,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'only',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 236,
                      'end' => 241,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 166,
              'end' => 196,
            ),
            'kind' => 'StringValue',
            'value' => 'Only return trashed results.',
            'block' => false,
          ),
        ),
        1 => 
        array (
          'loc' => 
          array (
            'start' => 280,
            'end' => 380,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 355,
              'end' => 359,
            ),
            'kind' => 'Name',
            'value' => 'WITH',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 360,
                'end' => 380,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 361,
                  'end' => 365,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 366,
                    'end' => 379,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 373,
                      'end' => 379,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'with',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 366,
                      'end' => 371,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 280,
              'end' => 326,
            ),
            'kind' => 'StringValue',
            'value' => 'Return both trashed and non-trashed results.',
            'block' => false,
          ),
        ),
        2 => 
        array (
          'loc' => 
          array (
            'start' => 410,
            'end' => 504,
          ),
          'kind' => 'EnumValueDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 473,
              'end' => 480,
            ),
            'kind' => 'Name',
            'value' => 'WITHOUT',
          ),
          'directives' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 481,
                'end' => 504,
              ),
              'kind' => 'Directive',
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 482,
                  'end' => 486,
                ),
                'kind' => 'Name',
                'value' => 'enum',
              ),
              'arguments' => 
              array (
                0 => 
                array (
                  'loc' => 
                  array (
                    'start' => 487,
                    'end' => 503,
                  ),
                  'kind' => 'Argument',
                  'value' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 494,
                      'end' => 503,
                    ),
                    'kind' => 'StringValue',
                    'value' => 'without',
                    'block' => false,
                  ),
                  'name' => 
                  array (
                    'loc' => 
                    array (
                      'start' => 487,
                      'end' => 492,
                    ),
                    'kind' => 'Name',
                    'value' => 'value',
                  ),
                ),
              ),
            ),
          ),
          'description' => 
          array (
            'loc' => 
            array (
              'start' => 410,
              'end' => 444,
            ),
            'kind' => 'StringValue',
            'value' => 'Only return non-trashed results.',
            'block' => false,
          ),
        ),
      ),
      'description' => 
      array (
        'loc' => 
        array (
          'start' => 25,
          'end' => 98,
        ),
        'kind' => 'StringValue',
        'value' => 'Specify if you want to include or exclude trashed results from a query.',
        'block' => false,
      ),
    ),
    '_Any' => 
    array (
      'loc' => 
      array (
        'start' => 4,
        'end' => 76,
      ),
      'kind' => 'ScalarTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 11,
          'end' => 15,
        ),
        'kind' => 'Name',
        'value' => '_Any',
      ),
      'directives' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 16,
            'end' => 76,
          ),
          'kind' => 'Directive',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 17,
              'end' => 23,
            ),
            'kind' => 'Name',
            'value' => 'scalar',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 24,
                'end' => 75,
              ),
              'kind' => 'Argument',
              'value' => 
              array (
                'loc' => 
                array (
                  'start' => 31,
                  'end' => 75,
                ),
                'kind' => 'StringValue',
                'value' => 'Nuwave\\Lighthouse\\Federation\\Types\\Any',
                'block' => false,
              ),
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 24,
                  'end' => 29,
                ),
                'kind' => 'Name',
                'value' => 'class',
              ),
            ),
          ),
        ),
      ),
    ),
    '_FieldSet' => 
    array (
      'loc' => 
      array (
        'start' => 4,
        'end' => 86,
      ),
      'kind' => 'ScalarTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 11,
          'end' => 20,
        ),
        'kind' => 'Name',
        'value' => '_FieldSet',
      ),
      'directives' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 21,
            'end' => 86,
          ),
          'kind' => 'Directive',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 22,
              'end' => 28,
            ),
            'kind' => 'Name',
            'value' => 'scalar',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'loc' => 
              array (
                'start' => 29,
                'end' => 85,
              ),
              'kind' => 'Argument',
              'value' => 
              array (
                'loc' => 
                array (
                  'start' => 36,
                  'end' => 85,
                ),
                'kind' => 'StringValue',
                'value' => 'Nuwave\\Lighthouse\\Federation\\Types\\FieldSet',
                'block' => false,
              ),
              'name' => 
              array (
                'loc' => 
                array (
                  'start' => 29,
                  'end' => 34,
                ),
                'kind' => 'Name',
                'value' => 'class',
              ),
            ),
          ),
        ),
      ),
    ),
    '_Entity' => 
    array (
      'loc' => 
      array (
        'start' => 13,
        'end' => 34,
      ),
      'kind' => 'UnionTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 19,
          'end' => 26,
        ),
        'kind' => 'Name',
        'value' => '_Entity',
      ),
      'directives' => 
      array (
      ),
      'types' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 29,
            'end' => 34,
          ),
          'kind' => 'NamedType',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 29,
              'end' => 34,
            ),
            'kind' => 'Name',
            'value' => 'Anime',
          ),
        ),
      ),
    ),
    '_Service' => 
    array (
      'loc' => 
      array (
        'start' => 13,
        'end' => 70,
      ),
      'kind' => 'ObjectTypeDefinition',
      'name' => 
      array (
        'loc' => 
        array (
          'start' => 18,
          'end' => 26,
        ),
        'kind' => 'Name',
        'value' => '_Service',
      ),
      'interfaces' => 
      array (
      ),
      'directives' => 
      array (
      ),
      'fields' => 
      array (
        0 => 
        array (
          'loc' => 
          array (
            'start' => 45,
            'end' => 56,
          ),
          'kind' => 'FieldDefinition',
          'name' => 
          array (
            'loc' => 
            array (
              'start' => 45,
              'end' => 48,
            ),
            'kind' => 'Name',
            'value' => 'sdl',
          ),
          'arguments' => 
          array (
          ),
          'type' => 
          array (
            'loc' => 
            array (
              'start' => 50,
              'end' => 56,
            ),
            'kind' => 'NamedType',
            'name' => 
            array (
              'loc' => 
              array (
                'start' => 50,
                'end' => 56,
              ),
              'kind' => 'Name',
              'value' => 'String',
            ),
          ),
          'directives' => 
          array (
          ),
        ),
      ),
    ),
  ),
  'directives' => 
  array (
    'globalId' => 
    array (
      'kind' => 'DirectiveDefinition',
      'name' => 
      array (
        'kind' => 'Name',
        'value' => 'globalId',
      ),
      'arguments' => 
      array (
        0 => 
        array (
          'kind' => 'InputValueDefinition',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'decode',
          ),
          'type' => 
          array (
            'kind' => 'NamedType',
            'name' => 
            array (
              'kind' => 'Name',
              'value' => 'GlobalIdDecode',
            ),
          ),
          'defaultValue' => 
          array (
            'kind' => 'EnumValue',
            'value' => 'ARRAY',
          ),
          'directives' => 
          array (
          ),
        ),
      ),
      'repeatable' => false,
      'locations' => 
      array (
        0 => 
        array (
          'kind' => 'Name',
          'value' => 'FIELD_DEFINITION',
        ),
        1 => 
        array (
          'kind' => 'Name',
          'value' => 'INPUT_FIELD_DEFINITION',
        ),
        2 => 
        array (
          'kind' => 'Name',
          'value' => 'ARGUMENT_DEFINITION',
        ),
      ),
    ),
  ),
  'classNameToObjectTypeName' => 
  array (
  ),
  'schemaExtensions' => 
  array (
    0 => 
    array (
      'kind' => 'SchemaExtension',
      'directives' => 
      array (
        0 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'link',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'StringValue',
                'value' => 'https://specs.apollo.dev/federation/v2.7',
                'block' => false,
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'url',
              ),
            ),
            1 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'ListValue',
                'values' => 
                array (
                  0 => 
                  array (
                    'kind' => 'StringValue',
                    'value' => '@key',
                    'block' => false,
                  ),
                  1 => 
                  array (
                    'kind' => 'StringValue',
                    'value' => '@shareable',
                    'block' => false,
                  ),
                  2 => 
                  array (
                    'kind' => 'StringValue',
                    'value' => '@inaccessible',
                    'block' => false,
                  ),
                ),
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'import',
              ),
            ),
          ),
        ),
        1 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'link',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'StringValue',
                'value' => 'https://desu.app/specs/cache-control/v1.0',
                'block' => false,
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'url',
              ),
            ),
            1 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'ListValue',
                'values' => 
                array (
                  0 => 
                  array (
                    'kind' => 'StringValue',
                    'value' => '@cacheControl',
                    'block' => false,
                  ),
                ),
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'import',
              ),
            ),
          ),
        ),
        2 => 
        array (
          'kind' => 'Directive',
          'name' => 
          array (
            'kind' => 'Name',
            'value' => 'composeDirective',
          ),
          'arguments' => 
          array (
            0 => 
            array (
              'kind' => 'Argument',
              'value' => 
              array (
                'kind' => 'StringValue',
                'value' => '@cacheControl',
                'block' => false,
              ),
              'name' => 
              array (
                'kind' => 'Name',
                'value' => 'name',
              ),
            ),
          ),
        ),
      ),
      'operationTypes' => 
      array (
      ),
    ),
  ),
  'hash' => '740c45f0b90860bb3a47f5fe665cb1b7f75469d913d5de39965e1391a7dff6c1',
);