# Plano de migração: anime-federation (Laravel 13 + Lighthouse 6 + Jikan)

O `anime-federation` é o jikan-rest (raspa o MyAnimeList com `jikan-me/jikan` e guarda no MongoDB) servido também
como **subgraph Apollo Federation 2.7** pelo Lighthouse. Ele passa a ser o **dono da entidade `Anime`** no supergraph
do Desu. O `desu-api` (NestJS) fica só com o que depende da conta do jogador no MyAnimeList: OAuth2/Better Auth, a
lista pessoal (`myListStatus`, `myAnimeList`, mutações) e o que o cadastro e o curso guardam. Some o catálogo
sincronizado em Postgres (`libs/anime` change `anime-catalog-sync`) e o worker que o alimenta: em vez de copiar o
Jikan, federamos o Jikan.

Tudo o que está marcado como **verificado** foi conferido no código instalado (`nuwave/lighthouse` v6.77.1,
`jikan-me/jikan`, o `desu-api` e os clientes) em 14/12/2026.

---

## 0. Comparativo desde o início e estado

### 0.1. De onde viemos até aqui

| | jikan-rest `master` (`1e33a79`, ponto de partida) | Commit `9485677` "base laravel migration" (14/12) | Hoje (14/12, não commitado) |
| --- | --- | --- | --- |
| Framework | Lumen 9, `pushrbx/lumen-roadrunner` | Laravel 13 | Laravel 13 |
| Mongo | `jenssegers/mongodb` 3.9 | `mongodb/laravel-mongodb` 5 | idem |
| Parser | `jikan-me/jikan` 4 | `jikan-me/jikan` 5.0.0 | idem |
| Busca | Scout 9 + driver Typesense de terceiros + Elasticsearch | Scout 11 + `typesense-php` 6 (Elasticsearch ainda no `composer.json`, sem uso) | idem; o Elasticsearch sai no passo final |
| Models | `app/*.php` | `app/*.php` | `app/Models`, `$guarded = []` (sem listas de `$fillable` que descartavam campo raspado), accessors `Attribute` |
| Acesso a dados | Repository + UnitOfWork + Mediator, builders em cache em singletons | idem | **Eloquent direto** (scopes, `CachedDocument`); o Mediator continua (fora do escopo de Active Record) |
| GraphQL | nenhum | Lighthouse 6.77 + Federation; `anime-public.graphql` copiado do desu-api (com `id: ID! @globalId` e `@key(fields: "malId")`, que não compunham) | `Work`/`Anime`/`Manga`, ids globais + `malId`, duas `@key`, `anime(by:)`, carregamento sob demanda (`@hydrate`), composição com o desu-api cortado verificada |
| Testes | suíte do Lumen contra o banco do `.env` | Testcontainers (Mongo 8 + Typesense) | 351 testes; guarda contra rodar `migrate:fresh` fora do container |
| Config | `env()` espalhado | idem | `config()` em `app/`, `routes/` e factories; `config:cache` verificado |

### 0.2. Situação por fase (14/12, fim do dia)

| Fase | Situação |
| --- | --- |
| **F0. Models em `App\Models`** | **Concluída.** |
| **Active Record** | **Concluído.** Sem Repository/UnitOfWork/`CachedData`/`DefaultCachedScraperService`/hierarquia de `SearchService`. Leitura crawl-first única para REST e GraphQL: `HasCrawlerSync` (`resolveFresh`) e `CachedDocument::resolve` sob chaves canônicas (`App\Support\AnimeDocuments` para as partes do anime). `$guarded = []`, accessors `Attribute`, `preventSilentlyDiscardingAttributes`/`preventLazyLoading` fora de produção. Busca: duas engines do Scout (`JikanTypesenseEngine`, `MongoTextEngine`), `SCOUT_DRIVER=typesense|mongo`. |
| **F1 / ports do jikan-rest#614** | **Concluídos.** Lacunas de `$fillable`, negative cache (REST e GraphQL), stale-on-failover, 404 do MAL fora do log, status inválido → 502, `EnumValueRule`, guarda do banco de teste, heartbeat no MongoDB com debounce, Insights removido. |
| **F2. Estado e config** | **Concluído.** Nenhum `env()` fora de `config/` (exceto o boot do Vercel em `bootstrap/app.php`); Redis por `REDIS_URL`/`KV_URL` (TLS); sem singletons com estado de request. |
| **F3, F4, F5** | **Concluídas.** Hidratação sob demanda, `anime(by:)`, ids globais + `malId`; `characters`, `pictures`, `recommendations`, `episodeList` (`first/after/last/before/around`), sinopse; `animes`, `searchAnimes` (MAL primeiro, base local/Scout como fallback), `animeRecommendations`. Argumentos de lista limitados por `@rules`. |
| **Grafo completo do Jikan (G0 + G1, `docs/GRAPH_MODEL.md`)** | **Concluído.** 147 tipos no SDL de federação, em 5 arquivos por família (`common`, `works`, `people`, `catalog`, `community`); uma query por entidade no plural espelhando a busca do REST (`animes`, `mangas`, `characters`, `people`, `clubs`, `companies`, `magazines`, `myAnimeListUsers`, `genres`), `top*`, temporada, agenda, feeds, `random*`, `x(by:)` e `node`/`nodes`; arestas nos dois sentidos com stubs hidratados sob demanda; MAL primeiro com `Feed` genérico. 726 testes em série. |
| **F6. Testes** | **Concluída.** 539 testes (148 unit + 391 integração), 86,98% das linhas (era 63,4%). Crawl offline de todas as rotas `/v4` sem pins pendentes; testes de paridade Typesense × Mongo; contagem de consultas nos caminhos com batching. |
| **Operação / Nx** | **Concluída.** Targets `install`, `serve`, `test`, `test-integration`, `coverage`, `print-schema`, `format`, `lint` (Pint), `typecheck` (Larastan nível 5, com baseline do legado), `migrate`, `seed`; o `pnpm lint`/`typecheck` do monorepo passa a cobrir o app. `phpunit.xml` força `APP_ENV=testing` também em `$_SERVER` (o Nx injeta o `.env`). |
| **Vercel** | **Preparado, não verificado.** `vercel.json`, `api/index.php`, `api/php.ini`, `/tmp` para tudo que grava, `.vercelignore`. Falta um deploy de teste para confirmar a versão do `ext-mongodb` no `vercel-php` 8.4 (precisa `^2.5`) e se `afterResponse` roda depois da resposta. |
| **F7–F9** (gateway, corte no desu-api e clientes, limpeza do catálogo Postgres) | **Concluídas no desu** (branch `feat/anime-federation-cutover`): o gateway compõe o SDL impresso (versionado em `apps/gateway/subgraphs/anime-federation/`, modo de credenciais `public`), o desu-api só estende `Anime @key(fields: "malId")` e lê o catálogo por um `AnimeSubgraphClient`, o course-federation referencia por `malId`, o Expo usa `malId`/`anime(by:)`, o worker e o catálogo Postgres saíram, e o stack de e2e sobe este subgraph com um Mongo semeado e o MAL bloqueado. |

Dívida registrada: as ~850 entradas do baseline do Larastan são quase todas "propriedade indefinida" em model Mongo (sem schema para inferir); a saída idiomática é anotar `@property` nos models.

### 0.3. Incidente: o banco `jikan` local foi apagado (14/12, 01:11–03:13)

O log do Mongo (`desu_jikan_mongo`) mostra 12 `dropDatabase` no `jikan`, todos deste app (`laravel-mongodb` 5.13.1).
Os testes de integração usam `RefreshDatabase` → `migrate:fresh`, que no `laravel-mongodb` é `dropAllTables()` =
`getDatabase()->drop()`; naquela madrugada eles ainda rodavam contra o banco do `.env` (o bootstrap com Testcontainers
veio às 11:58). Com o config em cache o mesmo aconteceria hoje, por isso `tests/IntegrationTestCase.php` agora recusa
o refresh se o config estiver em cache ou se o banco não for o `test` do container (provado com um teste descartável).
O catálogo local se reconstrói com `php artisan indexer:anime` (lento: limite do MAL); o GraphQL não depende dele
para `animes`/`searchAnimes` (D7).

O que a F0 corrigiu, além de mover os models:

- `bootstrap/tests.php` procura os `JikanApiModel` em `App\Models` (recursivo) e regrava
  `storage/app/jikan_model_classes.json`, que o `UsesScoutFlush` e o harness usam.
- Referências que os testes não alcançavam e ainda apontavam para `App\<Model>`: `AuthServiceProvider` (`User`),
  `DefaultSearchAnalyticsService` (`SearchMetric`), `EpisodeFactory` (`Episode`) e a comparação
  `modelName() === "App\Anime"` do `JikanMediaModelFactory` (que fazia o `type` de anime cair nos tipos de mangá sem
  erro).
- `config/lighthouse.php`: `namespaces.models` é só `App\Models`.
- Classmap do Composer velho (`composer dump-autoload`): o `lighthouse:validate-schema` quebrava procurando
  `app/GraphQL/Queries/Animes.php`, que não existe.

---

## 1. Quem é dono de quê no supergraph

| Campo / tipo | Hoje | Depois |
| --- | --- | --- |
| `Anime` (todos os campos do catálogo), `Genre`, `Company`, `Character`, `Person`, `ImageSet`, `Trailer`, `ThemeSong`, conexões de personagens, fotos, relações, recomendações e episódios | `desu-api` (Postgres + Redis + Jikan, sync por Inngest) | **anime-federation** |
| `interface Work`, `Manga` (novos) | — | **anime-federation** |
| `AnimeRef`, `WorkRef` | `desu-api` | **removidos**: relações devolvem `Work` (`Anime` ou `Manga`), recomendações devolvem `Anime` |
| `Query.animes`, `anime` (antes `anime(id:)` e `animeByAid`; agora `anime(by:)`), `searchAnimes`, `animeRecommendations` | `desu-api` | **anime-federation** |
| `Anime.myListStatus` | `desu-api` | `desu-api` (estende `Anime @key(fields: "malId")`) |
| `Viewer.myAnimeList`, `preferredAnimes`, `signupAnimes`, `MyAnimeListAccount.animeList`, `CourseGeneration.animes`, `updateMyAnimeListStatus`, `removeFromMyAnimeList`, `randomAnimeMeme` | `desu-api` | `desu-api`, devolvendo **referências** `{ malId }` de `Anime`; o gateway busca o resto no anime-federation por `_entities` |
| `PageInfo`, `AnimeConnection`, `AnimeEdge` | `desu-api` | os dois, `@shareable` nos dois |

---

## 2. Decisões

### D1. `id: ID! @globalId` como identidade do grafo; `malId: Int!` como segunda chave

`id` é global em todos os tipos com id (`Anime`, `Manga`, `Genre`, `Company`, `Character`, `Person`):
`@globalId` do Lighthouse codifica `base64("Tipo:mal_id")`, então o anime 21 e o mangá 21 têm ids diferentes e um
`id` identifica o nó no grafo inteiro, sem olhar `__typename`. `Work.id` é `ID!`.

`Anime` e `Manga` têm **duas** chaves de federação, `@key(fields: "id") @key(fields: "malId")` (a Federation 2 aceita
várias), e `malId: Int!` público:

- O `desu-api` só conhece o número do MyAnimeList (vem da API oficial, na lista do jogador). Ele referencia
  `{ malId: 21 }` e não depende de como o Lighthouse codifica o id global.
- Quem tem o id global (clientes, outro subgraph) referencia por `id`.
- **Verificado com o `@apollo/composition` 2.14.5 do gateway**: o SDL impresso do anime-federation compõe com um
  desu-api que declara só `type Anime @key(fields: "malId") { malId: Int! myListStatus: ... }`; o `Anime` do
  supergraph sai com `id: ID!`, `malId: Int!`, `aid` e `myListStatus`. O enum `GlobalIdDecode` do Lighthouse não vaza
  para o SDL de federação.
- A mesma checagem achou um erro anterior a este plano: `graphql/schema.graphql` usava `@composeDirective` sem
  importá-lo no `@link` da federação (o Lighthouse aceita, a composição não). Corrigido.

`Anime.aid` fica `@deprecated(reason: "Use malId.")` até os clientes trocarem (6.3).

**Uma raiz só para buscar um anime:** `anime(by: AnimeBy!)`, com `input AnimeBy { id: ID @globalId(decode: ARRAY),
malId: Int }`. Sai o `animeByAid`. Exatamente uma chave: `input AnimeBy @oneOf` (spec do GraphQL, edição de
setembro de 2025), como os outros sete `*By`. O graphql-php valida o `@oneOf`; o Lighthouse 6.77 não o conhece (nem o
master, sem issue aberta), então `App\GraphQL\Directives\OneOfDirective` o aceita, `App\GraphQL\OneOfTypeRegistry`
passa o `isOneOf` ao tipo e `App\GraphQL\OneOfDirectiveLocator` não o redefine no `lighthouse:validate-schema` (como o
Lighthouse já faz com `@deprecated`). Os três saem quando o Lighthouse passar o `isOneOf`. O gateway compõe com
`@theguild/federation-composition`, que leva o `@oneOf` ao supergraph: o `@apollo/composition` JS recusa a diretiva
(apollographql/federation#3204). Chave nova (id de outro catálogo, slug) é campo novo no `AnimeBy`, não raiz nova. Um id global de
outro tipo (`Manga:21`) responde `NOT_FOUND`.

### D2. Diretivas do Lighthouse no SDL são permitidas; classe de resolver só para lógica

**Verificado**: o `FederationPrinter` só imprime em `_service { sdl }` as diretivas de federação e as de
`@composeDirective`. `@rename`, `@field` e diretivas próprias ficam no servidor. Então:

- Campo que é o atributo do Jikan com outro nome: `@rename(attribute: "title_english")` (aceita caminho com ponto:
  `@rename(attribute: "broadcast.string")`). Já aplicado no schema.
- Campo com o mesmo nome do atributo (`title`, `synopsis`, `score`, `rank`, `source`, `members`, `studios`,
  `producers`, `licensors`, `season`, `year`, ...): resolver padrão, nenhuma classe.
- Classe em `App\GraphQL\Types\<Tipo>\<Campo>` (convenção verificada em `FieldValue::parentNamespaces()`) só para
  campos com lógica: `imageUrl`, `startDate`, `endDate`, `genres`, `themeSongs` e as conexões. `Manga` e `Anime`
  repetem os campos de `Work` com o próprio `@rename`: diretiva de campo de interface não vale para quem implementa.
- `Work` não precisa de classe de `resolveType`: **verificado** em `TypeRegistry::typeResolverFallback()`, o
  Lighthouse usa `class_basename($root)`, e `App\Models\Anime`/`App\Models\Manga` dão `Anime`/`Manga`.

### D3. O gateway consome o SDL impresso, não os arquivos `.graphql`

`graphql/schema.graphql` tem `#import`, `@scalar` e `@rename`, que o `@apollo/composition` não conhece. O gateway
(`apps/gateway/scripts/copy-subgraphs.mjs`) copia `.graphql` crus de cada subgraph; para o anime-federation ele deve
copiar a saída de `php artisan lighthouse:print-schema --federation` (já conferida: sai com as duas `@key` e sem
`@rename`/`@globalId`). Um target Nx `print-schema` no `project.json` do anime-federation gera o arquivo, e o `build`/`supergraph`
do gateway passa a depender dele.

### D4. Resolver de entidade explícito é obrigatório

**Verificado** em `EntityResolverProvider`: sem classe em `App\GraphQL\Entities\Anime`, o Lighthouse cai no
resolver por model (`App\Models\Anime::query()->where('id', ...)`), e no MongoDB `id` é o `_id` (ObjectId): nunca
acha nada. `App\GraphQL\Entities\Anime` implementa `BatchedEntityResolver` (recebe todas as representações de uma vez
e devolve na mesma ordem e com as mesmas chaves).

### D5. Sem tipos de "resumo": a obra de verdade, carregada campo a campo (`@hydrate`)

Onde uma obra cita outra (relações, recomendações), o campo devolve o próprio `Anime`/`Manga`, não um `AnimeRef`/
`WorkRef`. O que cada nó já sabe depende de onde veio, e o resto é carregado só quando a seleção pede:

| Origem do nó | Já sabe | Custo se a seleção não passar disso |
| --- | --- | --- |
| `_entities` (o gateway, para os nós do desu-api) | `id` | zero I/O |
| Relação (`related.entry`: `mal_id`, `type`, `name`, `url`) | `id`, `url`, `title` | zero I/O |
| Recomendação (`entry`: `mal_id`, `url`, `images`, `title`) | os de cima + `images`, `imageUrl` | zero I/O |
| Top/busca do MAL (D7) | o resumo da lista: + `mediaType`, `episodes`, `score`, `members`, `synopsis`, `startDate`, `endDate`, `year`, `airing` | zero I/O |
| Documento do Mongo com `detail_synced_at` fresco | tudo | zero I/O |

Mecanismo (verificado no vendor):

- **`@hydrate` no tipo** (`type Anime ... @hydrate`, idem `Manga`): diretiva própria que implementa `TypeManipulator`
  e `FieldMiddleware` e, como o `@guard` do Lighthouse, se copia para todos os campos do tipo com
  `ASTHelper::addDirectiveToFields`. Nenhum campo precisa ser anotado um a um, e campo novo já nasce coberto. Não
  aparece no SDL da federação (D2).
- **Middleware**: se `$root->knows($campo)`, chama o resolver original sem I/O. Senão pede o id a um
  `HydrationLoader` obtido por `BatchLoaderRegistry::instance([...caminho do pai, $root::class], ...)` e devolve um
  `Deferred`. Todos os nós do mesmo nível da query (os 12 da lista de relações, os 25 do `_entities`) caem no mesmo
  loader; o `$root::class` separa animes de mangás que dividem o caminho numa conexão de `Work`. No disparo, o loader
  chama `Model::resolveFreshMany($ids, requireDetail: ...)` **uma vez** (uma consulta `whereIn`, e raspagem só do que
  falta ou venceu), copia os atributos para os nós e o resolver original roda sobre eles.
- **`knows()`** (trait `Hydratable` nos models): `BY_ID` são os campos que só precisam do id (`id`, `aid`,
  `characters`, `pictures`, `recommendations`, `episodeList`; as conexões têm loaders próprios), `SUMMARY` são os da
  lista do MAL, e o resto exige a página completa. `Anime::stub(array $entry, array $known)` cria o nó a partir de uma
  citação sem tocar no banco. A lista `SUMMARY` sai do `AnimeSearchListItem` e do `TopListItem` do `jikan-me/jikan`;
  um teste trava a lista (falha se o resumo deixar de trazer um campo marcado como resumo).
- **Sub-recursos** (`characters`, `pictures`, `recommendations`): um batch loader por campo lê as sub-coleções com
  `whereIn` e raspa só as que faltam. `episodeList` dispensa loader: aparece na tela de um anime só.

O que isso troca em relação ao rascunho anterior: some o `@detail` campo a campo e a inspeção de
`getFieldSelection()` nas raízes, e o `_entities` passa a custar zero I/O quando o gateway só quer o `id` (o
`myListStatus` do desu-api, por exemplo).

Um nó de relação cujo id o MAL não conhece mais (404 na hidratação): os campos que o nó já sabe continuam
respondendo, e o campo que precisava do documento devolve null com `NOT_FOUND`.

### D6. Uma só rota de raspagem para REST e GraphQL

O `/v4/*` e o GraphQL leem e gravam os **mesmos documentos**, pela **chave canônica** gravada em `request_hash`
(que tem índice único):

| Recurso | Chave | Coleção |
| --- | --- | --- |
| Anime | por `mal_id` (como o `find()` já faz) | `anime` |
| Personagens e staff | `anime:{id}:characters` | `anime_characters_staff` |
| Fotos | `anime:{id}:pictures` | `anime_pictures` |
| Recomendações | `anime:{id}:recommendations` | `anime_recommendations` |
| Episódios (página do MAL, 100 por página) | `anime:{id}:episodes:{page}` | `anime_episodes` |
| Episódio (sinopse) | `anime:{id}:episode:{n}` | `anime_episode` |
| Top (página do MAL, 50 por página) | `anime:top:{page}` | `catalog_feeds` |
| Busca (página do MAL) | `anime:search:{sha1(termo normalizado)}:{page}` | `catalog_feeds` |

Os handlers REST de sub-recurso passam a chamar `findList()` com a chave canônica em vez do fingerprint da URL. A
lógica de frescor, negative cache, failover e lock fica num lugar só (`HasCrawlerSync`, seção 4.1), e o
`DefaultCachedScraperService::find()` delega para ela. Sem isso teríamos dois crawlers com regras divergentes.

### D7. `searchAnimes` e `animes`: MAL primeiro, base local quando o MAL não responde

É o comportamento atual do `desu-api` (README de `libs/anime`, "Busca local (D7)"), então os clientes não notam:

- `searchAnimes(query, first, after)`: a página do MAL (`MalClient::getAnimeSearch`) cobre a janela pedida; a página
  é guardada em `catalog_feeds` (lista de `mal_id` + `total`) e cada item faz upsert de **resumo** no `anime`
  (`upsertSummary`: preenche só campos de resumo, nunca apaga `related`, `opening_themes`, `background` nem
  `detail_synced_at`) com `save()`, o que indexa no Typesense. A resposta segue a ordem do MAL.
- Com o MAL em failover, a página vazia ou termo com menos de 3 caracteres: responde pelo `SearchService` (Typesense
  ou `$text` do Mongo, conforme `SCOUT_DRIVER`), que já abstrai os dois drivers. Nunca chamar `Anime::search()` direto.
- `animes(first, after)`: o mesmo com `MalClient::getTopAnime(new TopAnimeRequest($page))` (top por score, como o
  `desu-api` usa hoje).
- Cursor: opaco, `base64("offset:N")`, como o `App\Support\CursorPaginator` já faz. A janela `[offset, offset+first]`
  decide as páginas do MAL (50 por página no top e na busca; verificado em `TopAnimeRequest`/`AnimeSearchRequest`,
  o rascunho anterior dizia 25).

Isso também resolve o aviso do `docker-compose.yml`: hoje a busca e o top do jikan-rest só respondem depois do
`indexer:anime`.

### D8. Sinopse de episódio em segundo plano, sem fila dedicada

`AnimeEpisode.synopsis` é null até ser buscada (contrato do schema). Quando falta e nunca foi pedida, o resolver
agenda `FetchEpisodeSynopsis` com `dispatch(...)->afterResponse()`, marca `synopsis_requested_at` e devolve null.
Sem worker de fila para operar. Se o volume pedir, trocar por `QUEUE_CONNECTION=redis` sem mudar o resolver.

### D9. Erros

`App\GraphQL\Exceptions\CatalogNotFoundException` implementa `GraphQL\Error\ClientAware` e `ProvidesExtensions`
(`code: NOT_FOUND`, `retryable`):

- 404 do MAL: `retryable: false` e negative cache (`SCRAPE_MISS_TTL`).
- MAL em failover, 429, 5xx ou timeout **sem** documento no Mongo: `retryable: true`. Com documento: serve o velho.

O erro é lançado no campo que precisa do dado, então uma lista falha só no campo afetado (campos de conexão são
anuláveis).

---

## 3. Schema → Jikan → resolver

| Campo | Fonte no documento do Jikan | Resolver |
| --- | --- | --- |
| `id`, `aid` | `mal_id` | `@rename` |
| `title`, `synopsis`, `score`, `episodes`, `status`, `rank`, `popularity`, `members`, `favorites`, `source`, `airing`, `duration`, `rating`, `background`, `season`, `year` | mesmo nome (`season`/`year` são accessors do model) | padrão |
| `titleEnglish`, `titleJapanese`, `titleSynonyms`, `scoredBy`, `mediaType` | `title_english`, `title_japanese`, `title_synonyms`, `scored_by`, `type` | `@rename` |
| `broadcast` | `broadcast.string` | `@rename` |
| `trailer` | `trailer` (`youtube_id`, `url`, `embed_url`) | padrão + `@rename` em `Trailer` |
| `imageUrl` | `images.jpg.large_image_url` ou `images.jpg.image_url` | `Types\Anime\ImageUrl` |
| `startDate`, `endDate` | `aired.prop.from` / `aired.prop.to` (`YYYY-MM-DD`, `YYYY-MM` ou `YYYY`) | `Types\Anime\StartDate`, `EndDate` |
| `genres(kinds)` | `genres` (GENRE), `explicit_genres` (EXPLICIT), `themes` (THEME), `demographics` (DEMOGRAPHIC) | `Types\Anime\Genres` |
| `studios`, `producers`, `licensors` | mesmo nome (`mal_id`, `name`, `url`) | padrão (`Company.id` usa `@rename`) |
| `themeSongs` | `opening_themes`, `ending_themes` (strings) | `Types\Anime\ThemeSongs` (parser com fallback `kind`/`sequence`/`raw`) |
| `relations` (Anime e Manga) | `related` (`relation`, `entry[]`) achatado; cada `entry` vira `Anime::stub` ou `Manga::stub` pelo `type` | `Types\Anime\Relations`, `Types\Manga\Relations` (mesma classe base) |
| `url`, `images` | mesmo nome | padrão |
| `characters` | `anime_characters_staff` (`character`, `role`, `favorites`, `voice_actors`) | `Types\Anime\Characters` + loader |
| `pictures` | `anime_pictures` | `Types\Anime\Pictures` + loader |
| `recommendations` | `anime_recommendations` (`entry`, `votes`); `node` é `Anime::stub(entry)` | `Types\Anime\Recommendations` + loader |
| `episodeList` | `anime_episodes` por página (`mal_id`, `title`, `title_japanese`, `title_romanji`, `aired`, `score`, `filler`, `recap`) | `Types\Anime\EpisodeList` |
| `AnimeEpisode.synopsis` | `anime_episode` | `Types\AnimeEpisode\Synopsis` (D8) |
| `AnimeCharacterEdge.voices(language)` | `voice_actors` filtrado | `Types\AnimeCharacterEdge\Voices` |
| `Manga.startDate`, `endDate` | `published.prop.from` / `published.prop.to` | `Types\Manga\StartDate`, `EndDate` (mesmo formatador do Anime) |
| `Manga.publishing`, `chapters`, `volumes` | mesmo nome | padrão |
| `ImageUrls.*` | `image_url`, `small_image_url`, `medium_image_url`, `large_image_url`, `maximum_image_url` | `@rename` |

Campos do Jikan ainda fora do schema, para entrar quando um cliente pedir: `staff`, `statistics`, `news`, `reviews`,
`videos`, `streaming` e `external` (estes dois precisam antes entrar no `$fillable` do `Anime`, F1).

---

## 4. Componentes

### 4.1. `App\Concerns\HasCrawlerSync` (nos models)

Correções em relação ao rascunho anterior:

- `config('jikan.scrape_miss_ttl')` em vez de `env()` (com `config:cache` o `env()` fora de `config/` devolve null).
- `Cache::lock(...)->block(5, ...)` lança `LockTimeoutException` quando outro processo segura o lock: capturar e
  reler o documento (o outro processo provavelmente já gravou), servindo o velho se ainda não houver.
- Gravar com `fill()` + `save()` (dispara o Scout); nunca `Builder::update()`, que é o motivo de hoje o re-scrape
  não reindexar o Typesense.
- `resolveFreshMany(array $ids, Closure $crawl, bool $requireDetail)`: lê em lote (`whereIn('mal_id', $ids)`) e só
  raspa os que faltam ou venceram. É o que os batch loaders e o entity resolver chamam; a versão de um id só é
  `resolveFreshMany([$id], ...)[$id]`.

```php
trait HasCrawlerSync
{
    /** @return array<int, ?static> keyed by mal_id, in the order of $ids */
    public static function resolveFreshMany(array $ids, \Closure $crawl, bool $requireDetail = false): array
    {
        $found = static::query()->whereIn('mal_id', $ids)->get()->keyBy('mal_id');
        $result = [];
        foreach ($ids as $id) {
            $model = $found->get($id);
            $result[$id] = $model?->isFresh($requireDetail)
                ? $model
                : static::crawlOne($id, $model, $crawl, $requireDetail);
        }
        return $result;
    }

    private static function crawlOne(int $id, ?self $stale, \Closure $crawl, bool $requireDetail): ?static
    {
        $key = static::canonicalKey($id);
        if (Cache::has("negative:{$key}")) {
            return null;
        }
        if (SourceHeartbeatProvider::isFailoverEnabled()) {
            return $stale ?? throw CatalogNotFoundException::retryable();
        }
        try {
            return Cache::lock("crawl:{$key}", 10)->block(5, function () use ($id, $crawl, $requireDetail) {
                $model = static::query()->where('mal_id', $id)->first();
                if ($model?->isFresh($requireDetail)) {
                    return $model; // another worker crawled it while we waited
                }
                $model ??= new static();
                $model->fill($crawl($id))->markSynced()->save();
                return $model;
            });
        } catch (LockTimeoutException) {
            return static::query()->where('mal_id', $id)->first() ?? $stale;
        } catch (BadResponseException $e) {
            if ($e->getCode() === 404) {
                Cache::put("negative:{$key}", true, config('jikan.scrape_miss_ttl'));
                return null;
            }
            event(new SourceHeartbeatEvent(SourceHeartbeatEvent::BAD_HEALTH, $e->getCode() ?: 502));
            return $stale ?? throw CatalogNotFoundException::retryable();
        }
    }
}
```

`isFresh($requireDetail)` compara `modifiedAt` com o TTL de `CacheOptions` e, com `$requireDetail`, também
`detail_synced_at`. `markSynced()` grava `modifiedAt` (e `detail_synced_at` quando o crawl é a página completa).

### 4.2. Diretiva `@hydrate` e `HydrationLoader`

```php
// app/GraphQL/Directives/HydrateDirective.php
final class HydrateDirective extends BaseDirective implements FieldMiddleware, TypeManipulator
{
    public static function definition(): string
    {
        return /** @lang GraphQL */ 'directive @hydrate on FIELD_DEFINITION | OBJECT';
    }

    public function manipulateTypeDefinition(DocumentAST &$documentAST, TypeDefinitionNode &$typeDefinition): void
    {
        ASTHelper::addDirectiveToFields($this->directiveNode, $typeDefinition); // the way @guard does it
    }

    public function handleField(FieldValue $fieldValue): void
    {
        $field = $fieldValue->getFieldName();
        $fieldValue->wrapResolver(fn (callable $resolver) => function ($root, array $args, GraphQLContext $context, ResolveInfo $info) use ($resolver, $field) {
            if ($root->knows($field)) {
                return $resolver($root, $args, $context, $info);
            }
            $loader = BatchLoaderRegistry::instance(
                [...array_slice($info->path, 0, -1), $root::class],
                static fn () => new HydrationLoader($root::class),
            );
            return $loader->load($root, needsDetail: !$root->knowsFromSummary($field))
                ->then(fn ($hydrated) => $resolver($hydrated, $args, $context, $info));
        });
    }
}
```

`HydrationLoader` guarda os nós pedidos por id e, no primeiro `Deferred` que roda, chama
`$modelClass::resolveFreshMany($ids, requireDetail: <algum nó pediu detalhe>)` uma vez, preenche cada nó com
`setRawAttributes()` + `markKnown('*')` (os campos seguintes do mesmo nó já não passam pelo loader) e resolve. O
`instance()` já tira os índices de lista do caminho (`FieldPath::withoutLists`).

### 4.3. Batch loaders (`app/GraphQL/BatchLoaders`)

Padrão do Lighthouse 6 (`BatchLoaderRegistry::instance($resolveInfo->path, fn () => new XLoader)`; o registro é
limpo ao fim de cada operação):

- `HydrationLoader`: campos de `Anime` e `Manga` (4.2). Substitui o `AnimeBatchLoader` e o `AnimeDetailLoader` do
  rascunho anterior.
- `AnimePartLoader` (uma classe, parametrizada pelo model do sub-recurso): `characters`, `pictures`,
  `recommendations`. Lê `whereIn('request_hash', [chaves])`, raspa as que faltam.
- `episodeList` não precisa de loader: aparece numa tela de um anime só.

### 4.4. Raízes e entidades

| Classe | Faz |
| --- | --- |
| `Queries\Anime` | `Anime::resolveFreshMany([$id], ...)` (aqui a existência é checada na hora, para o `NOT_FOUND` sair na raiz); null do 404 vira `CatalogNotFoundException(retryable: false)` |
| `Directives\OneOfDirective`, `OneOfTypeRegistry`, `OneOfDirectiveLocator` | `@oneOf` nos `*By`: exatamente uma chave (D1) |
| `Queries\Animes`, `Queries\SearchAnimes` | D7 via `App\Models\CatalogFeed::ensurePage(...)` + `CursorPaginator`; nós com `known = SUMMARY` |
| `Queries\AnimeRecommendations` | recomendações do anime (sub-recurso); devolve `Anime::stub(entry)` dos `first` primeiros |
| `Entities\Anime`, `Entities\Manga` | `BatchedEntityResolver`: devolve `Model::stub(['mal_id' => $id])` para cada representação, nas mesmas chaves, sem I/O; o `@hydrate` carrega o que o gateway pedir |

### 4.5. Sub-recursos como models

Models finos em `app/Models` (estendem `JikanApiModel`, usam `HasCrawlerSync`, `$table` e `$fillable` completos):
`AnimeCharacters`, `AnimePictures`, `AnimeRecommendations`, `AnimeEpisodesPage`, `CatalogFeed`. Os handlers REST
correspondentes passam a ler por eles (D6), então os testes de integração do `/v4` existentes cobrem a troca.

---

## 5. Fases

Cada fase termina com `php artisan test --no-coverage` verde.

| # | Fase | Aceite |
| --- | --- | --- |
| **F0** | Models em `App\Models` | **Feito** (seção 0). |
| **F1** | **Base de crawl**: `HasCrawlerSync`; `DefaultCachedScraperService::find()` delega a ela e grava por `save()`; negative cache para `BadResponseException(404)`; stale-on-405; `config/jikan.php` com `scrape_miss_ttl`; `Model::shouldBeStrict(!$app->isProduction())` e auditoria de `$fillable` (`Anime`: `external_links`, `streaming_links`; `Person`: `alternate_names`, `external_links`; `Producers`: `name`, `external_links`) | Teste: re-scrape de anime vencido atualiza o Mongo **e** o índice Scout; 404 grava negative cache e a segunda chamada não vai ao MAL. |
| **F2** | **Estado e cache de produção**: heartbeat em MongoDB com debounce (PR jikan-rest#614), `scoped()` para `Mediator`/`UnitOfWork`/`SearchService`, `env()` fora de `config/` vira `config()`, `CACHE_STORE` persistente (`redis`) fora de teste (locks e negative cache não sobrevivem ao `array` no Octane) | `php artisan config:cache && php artisan test` verde. |
| **F3** | **Hidratação e resolvers de campo**: trait `Hydratable` (`stub`, `knows`, `BY_ID`, `SUMMARY`) em `Anime` e `Manga`, `@hydrate` + `HydrationLoader` (4.2), `Types\Anime\*` e `Types\Manga\*` (seção 3), `Entities\Anime`/`Manga`, `Queries\Anime` (`by`), `AnimeBy @oneOf`, `CatalogNotFoundException` | `lighthouse:validate-schema` passa. Contagem de consultas: `_entities` com 25 representações pedindo só `id` faz **zero** consultas; pedindo `title`, **uma**; `relations { node { title } }` não consulta nada; `relations { node { ... on Anime { score } } }` faz uma consulta para os 12 nós. |
| **F4** | **Sub-recursos**: models da 4.5, `AnimePartLoader`, conexões `characters`/`pictures`/`recommendations`/`relations` (Anime e Manga), `episodeList` com `first/after/last/before/around`, sinopse (D8); handlers REST na chave canônica (D6) | Testes de paginação nas 3 direções e `around` além do fim; `/v4` sem regressão. |
| **F5** | **Busca e top** (D7): `CatalogFeed`, `upsertSummary`, `Queries\Animes`/`SearchAnimes`, fallback `SearchService`; `sort: true` em `mal_id`, `score`, `popularity`, `rank`, `members` no `config/scout.php`; `ScoutBuilderMixin::jikanPaginate()` paginando no Typesense em vez de carregar tudo | Testes com `SCOUT_DRIVER=typesense` e `null`; upsert de resumo não apaga campos de detalhe. |
| **F6** | **Testes GraphQL**: `MakesGraphQLRequests` do Lighthouse, `MalClient` falso (sem rede), casos de cache fresco, vencido, ausente, failover, 404, N+1 (contagem de consultas) | Suíte verde sem acesso a `myanimelist.net`. |
| **F7** | **Gateway**: target Nx `print-schema` no anime-federation (D3), `ANIME_FEDERATION_SUBGRAPH_URL` no `apps/gateway/src/config/app.config.ts`, cópia do SDL impresso no `copy-subgraphs.mjs`, inputs do `build`/`supergraph` | `pnpm nx run @desu/gateway:supergraph` compõe (exige a F8 no mesmo PR, ver abaixo). |
| **F8** | **Corte no desu-api** (seção 6) | Supergraph compõe; e2e do cadastro e da tela de anime verdes. |
| **F9** | **Limpeza**: apagar de `libs/anime` o catálogo (`domain/catalog`, `infrastructure/{catalog,parts,sync,search,jikan,persistence}`), as funções `anime-part-sync` e `anime-episode-synopsis-sync` do worker, o `anime-fake` dos testes do desu-api; migração que derruba o schema `anime` do Postgres **depois** de um deploy estável | `pnpm typecheck` e `pnpm test` verdes; `node tools/nx/check-libs.ts` sem ciclo. |

**F7 e F8 vão no mesmo PR.** Os dois subgraphs não podem declarar os mesmos campos do `Anime` sem `@shareable`, então
compor o anime-federation sem cortar o desu-api falha. A alternativa é `@override(from: "desu-api")` campo a campo
(migração progressiva da Federation 2), que só compensa se o corte precisar ser gradual em produção.

---

## 6. Corte no desu-api (F8)

### 6.1. SDL que fica em `apps/desu-api/src/graphql/anime.graphql`

```graphql
type Anime @key(fields: "malId") {
  malId: Int!
  myListStatus: MyAnimeListStatus @cacheControl(maxAge: 0)
}

type AnimeConnection @shareable { edges: [AnimeEdge!]! pageInfo: PageInfo! totalCount: Int }
type AnimeEdge @shareable { cursor: String! node: Anime! }
```

Mais o que já é do jogador: `MyListStatus`, `MyAnimeListStatus`, `MyAnimeListConnection`/`Edge`, `MyListSort`,
`UpdateMyAnimeListStatusInput`, `AnimeMeme`, as extensões de `Viewer`, as mutações e `randomAnimeMeme`. Sai todo o
resto (os tipos do catálogo e as 5 raízes). `PageInfo` precisa de `@shareable` no desu-api também.

### 6.2. Resolvers

- `anime.resolver.ts`: saem as raízes do catálogo e os `@ResolveField` de `AnimeCharacterEdge`, `AnimeEpisode`,
  `WorkRef`, `AnimeRef` (os dois tipos deixam de existir). `@ResolveReference` de `Anime` devolve `{ malId }`; `myListStatus` continua pelo
  `list-entry-loader`.
- `signupAnimes`, `preferredAnimes`, `myAnimeList`, `CourseGeneration.animes`, mutações: devolvem `{ malId }` (mais o
  `myListStatus` que já têm em mãos). O gateway completa os campos por `_entities` em lote (D4).
- `signupAnimes` monta a lista com o top do MAL: em vez do `Animes` local, chama `Query.animes` do anime-federation
  pelo cliente da 6.4.

### 6.3. Documentos dos clientes que mudam junto

Com `AnimeRef`/`WorkRef` fora, `id` global e `anime(by:)`, os documentos do Expo mudam no mesmo PR (e
`pnpm nx run @acme/expo:codegen` regenera `src/gql`):

| Arquivo | Hoje | Depois |
| --- | --- | --- |
| `modules/anime/components/anime-relations.tsx` | `node { malId type name anime { id aid title imageUrl } }` | `node { __typename id malId title ... on Anime { imageUrl } }`; o link usa `node.malId` e só navega quando `__typename === 'Anime'` |
| `modules/anime/components/anime-recommendations.tsx` | `node { id title images { jpg { image } } }` em `AnimeRef` | `node { id malId title images { jpg { image } } }` em `Anime` (os campos vêm da recomendação, sem I/O) |
| `modules/anime/graphql/anime.ts` (`likedAnimeQuery` e as demais) | `animeByAid(aid: $aid)`, `anime(id: $id)`, `node { id anime { id aid ... } }` | `anime(by: { malId: $aid })`, `node { id malId ... }` |
| Todo uso numérico de `anime.id` (verificado: `+anime.id`, `aid: +anime.id`, `animeId: node.id` nas mutações `animeId: Int!`, `String(anime.id)`, `anime.aid ?? anime.id`) | `id` como número do MAL | `malId` (o `id` passa a ser string opaca; serve de chave de cache, nunca de número) |

Mais os mocks em `src/test/anime-detail.test.tsx` e `animes-you-like.test.tsx` (`__typename: 'AnimeRef'` vira
`'Anime'`, ids numéricos viram `malId`), e o `toCard(node.anime)` do passo "animes que você gosta" passa a ler `node`.
Um `grep -rn "anime\.id\|aid\b\|animeByAid" apps/expo/src apps/nextjs/src apps/extension/src` lista o resto.

### 6.4. Quem lê o catálogo por dentro

Hoje leem os tokens de `@desu/anime/domain/catalog/anime-catalogs` (verificado):
`initial-course-request.ts`, `kashow/ensure-songs.command.ts`, `ocr/command/attribute-capture.command.ts`,
`vocabulary/query/search-works.query.ts` (via `WorkSearch`), `signup-animes.queries.ts`, `libs/sensei`
(`course.llm.ts`, `sensei-kit.ts`, `sensei-batch.module.ts`).

Troca: um cliente fino `infrastructure/anime/anime-subgraph.client.ts`, no mesmo molde do
`libs/anime/src/infrastructure/text/text-subgraph.client.ts` (token de serviço, direto na
`ANIME_FEDERATION_SUBGRAPH_URL`, toda falha vira `SERVICE_UNAVAILABLE`), com uma query GraphQL por necessidade
(título/sinopse/temas para o curso e o Kashow, `searchAnimes` para o `WorkSearch`). Os tokens (`Animes`, ...) podem
continuar como interface e ganhar essa implementação, o que reduz a mudança nos chamadores a trocar o provider.

---

## 7. Checklist

- [x] Models em `App\Models`; suíte verde.
- [x] `id: ID! @globalId` em todos os tipos, `malId: Int!` e duas `@key` em `Anime`/`Manga`; `anime(by:)` no lugar de `anime(id:)`/`animeByAid`; composição com o desu-api cortado verificada.
- [x] `@rename` no lugar de classes triviais; SDL de federação impresso sem diretivas do Lighthouse.
- [x] `HasCrawlerSync` única para REST e GraphQL; re-scrape reindexa o Scout.
- [x] `Work` (interface) com `Anime` e `Manga`; `AnimeRef` e `WorkRef` fora do schema.
- [x] `@hydrate`: `_entities` e nós de relação/recomendação sem I/O até a seleção pedir; uma consulta por nível da query.
- [x] Tela de cards não raspa detalhe; tela de detalhe raspa uma vez por anime.
- [x] Busca e top respondem sem o `indexer:anime` e caem na busca local (Scout) com o MAL fora.
- [x] `NOT_FOUND` com `retryable` conforme D9.
- [x] Supergraph compõe com o anime-federation e o desu-api cortado (desu, branch `feat/anime-federation-cutover`).
- [x] Catálogo Postgres e funções do worker removidos (desu, migration `drop_anime_catalog`).

---

## 8. Em aberto

1. **Raízes de mangá**: `Manga` só é alcançado pelas relações. `Query.manga(id)`, `recommendations` e `characters`
   de mangá (o Jikan tem os dois) entram quando um cliente pedir; o `@hydrate` já cobre o tipo.
2. **Corte de uma vez ou progressivo** (`@override`): depende de como o gateway é implantado em produção (seção 5).
3. **Busca em português/romaji**: o MAL busca por título; se a busca local (Typesense) precisar dos pesos calibrados
   em `openspec/changes/anime-catalog-sync/search-calibration.md`, eles migram para o `config/scout.php`.
