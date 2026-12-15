# Modelo do grafo: o Jikan inteiro em GraphQL

Proposta de modelagem do subgraph `anime-federation` para cobrir tudo o que o Jikan expõe (as 100 rotas de
`storage/api-docs/api-docs.json`, 13 famílias) e o que o parser `jikan-me/jikan` raspa do MyAnimeList, como **grafo**:
cada coisa que tem página no MAL é um nó navegável, e as listas que o REST devolve soltas viram arestas entre nós.

**Estado (15/12/2026): implementado** — G0 e G1 concluídas; o contrato está em `graphql/*.graphql`. Levantamento feito em 15/12/2026 sobre o spec local, o `MalClient` do parser (v5.0.0) e os SDLs dos outros subgraphs.

---

## 1. Princípios

1. **Tudo que tem página no MAL é entidade.** `id: ID! @globalId` (único no grafo), `malId` (ou a chave natural, como o
   `username`), `@key` nas duas, e `implements Node`. Citações (o personagem dentro do anime, a produtora dentro do anime, o
   autor dentro do mangá, o usuário que escreveu a review) são o **próprio nó**, criado como stub e carregado sob demanda
   (`@hydrate`, uma consulta por nível da query), como já é hoje com `Anime`/`Manga`. Nada de tipos `*Ref`.
2. **Arestas nos dois sentidos** quando o MAL tem as duas páginas: anime → personagens e personagem → animes; pessoa → papéis
   de voz e anime → elenco; produtora → animes; revista → mangás; gênero → obras; usuário → clubes e clube → membros.
3. **Toda lista é conexão** (`first`/`after`, `@rules` com teto de 100), com os dados da relação no **edge** (papel,
   cargo, idioma, votos), não no nó.
4. **MAL primeiro.** Uma lista que o MAL tem como página (top, temporada, agenda, busca, gênero, produtora, revista,
   reviews, recomendações recentes, episódios/promos em destaque) é lida do MAL e guardada como feed em `catalog_feeds`
   (TTL próprio), e os itens viram documentos de resumo dos seus models (`upsertSummary`). A base local (Scout/Mongo) é o
   fallback, e é a única fonte onde o MAL não tem página (busca de clubes, de revistas e de produtoras por texto).
5. **Uma raiz por intenção, com argumentos**, não variações de nome: `anime(by: {id | malId})`, `topAnimes(filter: ...)`,
   `season(year:, season:)`. Filtros de busca são `input` com enums.
6. **Strings para o que é exibição, enums para o que é filtro.** `status`, `mediaType`, `rating` continuam como o MAL
   escreve (o contrato atual); os `input` de busca e top usam enums.
7. **Nomes sem prefixo**, exceto onde colide no supergraph: o desu-api tem `User` (a pessoa do app), então o usuário do MAL
   é **`MyAnimeListUser`**, coerente com o `MyAnimeListAccount` que já existe lá. `Character`, `Person`, `Genre`, `Company`,
   `ImageSet` existem hoje no desu-api, mas são os tipos de catálogo que saem dele no corte (F8), com o mesmo formato.

---

## 2. Entidades

`*` = campo novo em relação ao schema atual. Conexões têm `first`/`after`.

### 2.1. Obras: `interface Work` → `Anime`, `Manga`

Comum (já existe): ids, títulos, sinopse, background, imagens, notas, posições, datas, `genres(kinds)`, `relations`.
Novo em `Work`: `titles: [Title!]!`\* (`{type, title}`, todas as variantes do MAL), `statistics: WorkStatistics`\*,
`moreInfo: String`\*, `externalLinks: [ExternalLink!]`\*, `pictures`\* (sobe de `Anime` para `Work`),
`recommendations`\* (idem), `reviews(first, after, spoilers, preliminary): ReviewConnection`\*,
`news(first, after): NewsArticleConnection`\*, `forumTopics(filter: ForumFilter = ALL): [ForumTopic!]`\*,
`userUpdates(first, after): ListUpdateConnection`\*.

| `Anime` (novo) | fonte |
| --- | --- |
| `staff: AnimeStaffConnection` (edge: `positions: [String!]!`, `node: Person`) | `anime_characters_staff` (já raspado junto com personagens) |
| `streaming: [ExternalLink!]` | página completa |
| `videos: AnimeVideos` (`promos: [Promo!]`, `musicVideos: [MusicVideo!]`, `episodeVideos(first, after)`) | `getAnimeVideos`, `getAnimeVideosEpisodes` |
| `characters`, `episodeList`, `themeSongs`, `trailer`, `studios`/`producers`/`licensors` | já existem; as empresas viram nós `Company` |

| `Manga` (novo) | fonte |
| --- | --- |
| `authors: [MangaAuthor!]` (`role`, `person: Person`) | página completa (`authors`) |
| `serializations: [Magazine!]` | página completa |
| `characters: MangaCharacterConnection` (edge: `role`, `node: Character`) | `getMangaCharacters` |
| `publishing`, `chapters`, `volumes` | já existem |

`WorkStatistics`: `inProgress` (watching/reading), `completed`, `onHold`, `dropped`, `planned`, `total`,
`scores: [ScoreCount!]!` (`score`, `votes`, `percentage`).

### 2.2. `Character`

`name`, `nameKanji`\*, `nicknames`\*, `favorites`\*, `about`\*, `images`, `url`;
`animeography: CharacterWorkConnection`\* e `mangaography`\* (edge: `role`, `node: Anime`/`Manga`; os nomes são os do
MAL); `voices: [VoiceCredit!]`\* (`language`, `person: Person`); `pictures`\*.

### 2.3. `Person`

`name`, `givenName`\*, `familyName`\*, `alternateNames`\*, `birthday: Date`\*, `websiteUrl`\*, `favorites`\*, `about`\*,
`images`, `url`; `voiceRoles: VoiceRoleConnection`\* (edge: `role`, `character: Character`, `anime: Anime`);
`staffPositions: StaffPositionConnection`\* (edge: `positions`, `node: Anime`); `mangaWork: MangaWorkConnection`\*
(edge: `position`, `node: Manga`); `pictures`\*.

### 2.4. `Company` (estúdio, produtora, licenciante), `Magazine`, `Genre`

- `Company`\* vira entidade: `name` (título padrão), `titles`, `images`, `favorites`, `established: Date`, `about`,
  `animeCount`, `externalLinks`, **`animes(first, after): AnimeConnection`** (MAL: `getProducer`). Hoje é um tipo de
  valor dentro do anime.
- `Magazine`\*: `name`, `url`, `mangaCount`, **`mangas(first, after): MangaConnection`** (MAL: `getMagazine`).
- `Genre` (já existe): `count`\*, `media: WorkKind`\*, **`works(first, after): WorkConnection`**\* (MAL: `getAnimeGenre`
  / `getMangaGenre`). O id global distingue a mídia (`Genre:anime-1` ≠ `Genre:manga-1`): os ids de gênero do MAL são
  numerações separadas por mídia.

### 2.5. Comunidade: `MyAnimeListUser`, `Club`, `Review`, `Recommendation`, `NewsArticle`, `ForumTopic`

- **`MyAnimeListUser`**\* (`@key(fields: "username")` + `id`): `username`, `url`, `images`, `lastOnline`, `gender`,
  `birthday`, `location`, `joined`, `about`, `statistics` (anime e mangá), `favorites` (**nós**: `animes`, `mangas`,
  `characters`, `people`), `updates`, `history(kind: WorkKind)`, `friends` (edge: `friendsSince`, `node: MyAnimeListUser`),
  `reviews`, `recommendations`, `clubs` (`Club`), `externalLinks`, `animeList(status:)`/`mangaList(status:)` (edge: o que a
  pessoa marcou, `node: Anime`/`Manga`).
- **`Club`**\*: `name`, `url`, `images`, `memberCount`, `category`, `created`, `access`, `members` (`MyAnimeListUser`),
  `staff`, `relations` (`animes`, `mangas`, `characters`, como nós).
- **`Review`**\* (tem `mal_id` no MAL): `url`, `date`, `text`, `score`, `tags`, `isSpoiler`, `isPreliminary`,
  `reactions` (`overall`, `nice`, `loveIt`, `funny`, `confusing`, `informative`, `wellWritten`, `creative`),
  `progress` (episódios assistidos ou capítulos lidos), `author: MyAnimeListUser`, `work: Work`.
- **`Recommendation`**\* (a escrita por usuários, id composto `1-2`): `content`, `date`, `author`, `works: [Work!]!` (o par).
  A recomendação **de uma obra** (`Anime.recommendations`, com `votes`) continua sendo edge.
- **`NewsArticle`**\*, **`ForumTopic`**\*: `title`, `url`, `date`, `author: MyAnimeListUser`, `comments`, `excerpt`/`lastComment`.

### 2.6. `interface Node`

Todas as entidades implementam `Node { id: ID! }`; `Query.node(id: ID!): Node` e `nodes(ids: [ID!]!): [Node]!` decodificam
o id global e devolvem o stub do tipo certo (o `@hydrate` carrega o que for selecionado). Só este subgraph define `Node`,
então não há conflito de composição.

---

## 3. Raízes

**Convenção: uma query por entidade, com o nome no plural, espelhando a rota de busca do REST** (mesmos filtros, em
camelCase, com enums; `q` vira `query`; `page`/`limit` viram `first`/`after`), e uma query no singular com `by` para
buscar uma entidade. Sem `searchX`: listar e buscar são a mesma query, como no REST.

### 3.1. Listas por entidade

| Query | Espelha | Argumentos (além de `first`/`after`) | Fonte |
| --- | --- | --- | --- |
| `animes` | `GET /anime` | `query`, `type`, `score`, `minScore`, `maxScore`, `status`, `rating`, `sfw`, `genres`, `genresExclude`, `orderBy`, `sort`, `letter`, `producers`, `startDate`, `endDate`, `unapproved` | busca avançada do MAL quando todo argumento dado tem equivalente lá (o MAL não tem faixa de score, `sfw`, `unapproved` nem mais de uma produtora); senão a base local, com a semântica do REST |
| `mangas` | `GET /manga` | os mesmos, com `magazines` no lugar de `producers` e sem `rating` | idem (o MAL aceita uma revista) |
| `characters` | `GET /characters` | `query`, `orderBy`, `sort`, `letter` | MAL (`query`, `letter`); com `orderBy` ou `sort`, base local |
| `people` | `GET /people` | `query`, `orderBy`, `sort`, `letter` | idem |
| `myAnimeListUsers` | `GET /users` | `query`, `gender`, `location`, `minAge`, `maxAge` | MAL (aceita todos) |
| `clubs` | `GET /clubs` | `query`, `type`, `category`, `orderBy`, `sort`, `letter` | base local (o MAL não tem busca de clubes que o parser leia) |
| `companies` | `GET /producers` | `query`, `orderBy`, `sort`, `letter` | lista do MAL (`getProducers`) sem `query`; com `query`, base local |
| `magazines` | `GET /magazines` | `query`, `orderBy`, `sort`, `letter` | idem (`getMagazines`) |
| `genres` | `GET /genres/{anime\|manga}` | `media: WorkKind!`, `filter: GenreFilter` (`genres`, `explicit_genres`, `themes`, `demographics`) | MAL (`getAnimeGenres`/`getMangaGenres`); lista, sem paginação |

A base local depende dos indexers. Onde o MAL atende, a query não depende deles.

### 3.2. Listas que não são busca

| Query | Espelha | Argumentos | Fonte |
| --- | --- | --- | --- |
| `topAnimes` | `GET /top/anime` | `type`, `filter: TopAnimeFilter` (`AIRING`, `UPCOMING`, `BY_POPULARITY`, `FAVORITE`), `rating`, `sfw` | top do MAL; fallback base local |
| `topMangas` | `GET /top/manga` | `type`, `filter: TopMangaFilter` (`PUBLISHING`, `UPCOMING`, `BY_POPULARITY`, `FAVORITE`) | idem |
| `topCharacters`, `topPeople` | `GET /top/characters`, `/top/people` | — | idem |
| `topReviews` | `GET /top/reviews` | `type: WorkKind`, `preliminary`, `spoilers` | MAL |
| `season` | `GET /seasons/{year}/{season}` | `year`, `season: SeasonName!`, `filter` (tipo), `sfw`, `unapproved`, `continuing` | `getSeasonal`; fallback base local por datas |
| `currentSeason`, `upcomingSeason` | `GET /seasons/now`, `/seasons/upcoming` | os mesmos, sem `year`/`season` | idem |
| `seasonArchive` | `GET /seasons` | — | `getSeasonList` |
| `schedule` | `GET /schedules` | `filter: Weekday`, `kids`, `sfw`, `unapproved` | `getSchedule`; fallback base local por `broadcast` |
| `recentReviews` | `GET /reviews/{anime\|manga}` | `type: WorkKind!`, `preliminary`, `spoilers` | MAL |
| `recentRecommendations` | `GET /recommendations/{anime\|manga}` | `type: WorkKind!` | MAL |
| `recentEpisodes`, `popularEpisodes`, `recentPromos`, `popularPromos` | `GET /watch/...` | — | MAL |
| `randomAnime`, `randomManga`, `randomCharacter`, `randomPerson`, `randomMyAnimeListUser` | `GET /random/...` | `sfw` onde o REST aceita | base local; `@cacheControl(maxAge: 0)` |

### 3.3. Uma entidade

`anime(by)`, `manga(by)`, `character(by)`, `person(by)`, `company(by)`, `magazine(by)`, `club(by)`,
`myAnimeListUser(by: {username | id})`, e `node(id)`/`nodes(ids)` para qualquer nó.

### 3.4. O que muda nas raízes que já existem

- `animes` deixa de ser "o top do MAL" e passa a ser a lista/busca acima; o top vira `topAnimes`.
- `searchAnimes` sai (é `animes(query:)`).
- `animeRecommendations` sai (é `anime(by:).recommendations`).

O subgraph ainda não está no ar, então não há `@deprecated`: os documentos dos clientes mudam no corte (F8, plano §6.3).

Ficam para depois (o parser tem, o REST não expõe): notícias e artigos do MAL por tag e busca (`getNewsByTag`,
`getArticleSearch`...), como `news(tag:)`/`articles(tag:)`, se houver uso.

## 4. Federação

- Entidades com `@key` duplo (`id` global e `malId`; `username` para `MyAnimeListUser`), resolvidas por stubs sem I/O.
- O desu-api passa a estender `Anime @key(fields: "malId")` (`myListStatus`, já previsto) e pode estender
  `MyAnimeListAccount` com `user: MyAnimeListUser` (referência `{ username }`), ligando a conta do jogador ao perfil
  público do MAL no grafo. Isso entra no corte F8.
- Composição verificada a cada fase com o `@apollo/composition` do gateway, contra o SDL impresso (`print-schema`).

---

## 5. Implementação

### 5.1. G0: a base genérica (um agente, antes do resto)

1. **SDL por família**: `graphql/common.graphql` (`Node`, `PageInfo`, `ImageSet`, `Title`, `ExternalLink`, enums
   compartilhados), `works.graphql` (`Work`, `Anime`, `Manga` e seus tipos), `people.graphql` (`Character`, `Person`),
   `catalog.graphql` (`Company`, `Magazine`, `Genre`, temporada, agenda), `community.graphql` (`MyAnimeListUser`, `Club`,
   `Review`, `Recommendation`, `NewsArticle`, `ForumTopic`), cada um com o seu `extend type Query`. Assim os agentes da
   G1 não editam o mesmo arquivo.
2. **`Hydratable` + `HasCrawlerSync` + `@hydrate`** em todos os models de entidade (`Character`, `Person`, `Producers` →
   `Company`, `Club`, `Profile` → `MyAnimeListUser`), com `BY_ID`/`SUMMARY` por model e `upsertSummary` genérico.
3. **`Feed` genérico** a partir do `AnimeFeed`: uma página de lista do MAL → documento em `catalog_feeds` com os ids em
   ordem + `upsertSummary` dos itens no model alvo, com TTL e fallback. É o que todas as raízes de lista e as arestas
   "produtora → animes", "gênero → obras" usam.
4. **`Node`**, `node`/`nodes` e o id global composto (`Genre:anime-1`, `Recommendation:1-2`).

### 5.2. G1: quatro agentes em paralelo, cada um com os seus arquivos

| Agente | Escopo |
| --- | --- |
| **Obras** | `works.graphql`: campos novos de `Work`/`Anime`/`Manga` (2.1); `animes` e `mangas` (3.1, substituindo o `animes` atual e o `searchAnimes`), `topAnimes`/`topMangas`, `manga(by)`, `randomAnime`/`randomManga` |
| **Pessoas** | `people.graphql`: `Character`, `Person` (2.2, 2.3) com as arestas dos dois lados; `characters`, `people`, `topCharacters`, `topPeople`, `character(by)`/`person(by)`, `randomCharacter`/`randomPerson` |
| **Catálogo** | `catalog.graphql`: `Company`, `Magazine`, `Genre` (2.4); `companies`, `magazines`, `genres`, `season`/`currentSeason`/`upcomingSeason`/`seasonArchive`, `schedule`, `company(by)`/`magazine(by)` |
| **Comunidade** | `community.graphql`: 2.5 inteiro; `clubs`, `myAnimeListUsers`, `club(by)`/`myAnimeListUser(by)`, `topReviews`, `recentReviews`, `recentRecommendations`, `recentEpisodes`/`popularEpisodes`/`recentPromos`/`popularPromos`, `randomMyAnimeListUser` |

Cada um entrega testes com o MAL falso (helpers próprios, em arquivos novos), contagem de consultas onde há batching e a
composição verificada.

### 5.3. G2: fechamento

Revisão, composição do supergraph, cobertura, `docs/RECIPE_ADD_ENDPOINT.md` e `AGENTS.md`.

---

## 6. Desvios da G0

- **`Node` não usa o `@node` do Lighthouse.** O `@node` acrescenta ao tipo um `id: ID! @globalId` próprio (duplicaria o
  `id` que as entidades já têm), decodifica o argumento com erro (aqui, id malformado ou de tipo que não é nó responde
  `null`) e não tem `nodes`. `Query.node`/`nodes` são `App\GraphQL\Queries\Node`/`Nodes` sobre `App\GraphQL\Support\NodeStubs`
  (tabela `tipo → model`; um tipo só vale quando existe no schema), e o tipo concreto sai de `App\GraphQL\Interfaces\Node`.
  A mensagem clara do `StrictGlobalId` fica só onde o `@globalId` decodifica (`anime(by: {id})`). Entrar um tipo novo é
  uma linha em `NodeStubs::MODELS` + `implements Node` no SDL.
- **`Genre` não tem stub carregável**: `node(id: "Genre:anime-1")` devolve só `id`; `name`/`url`/`kind` pedem o catálogo
  de gêneros, que é da G1 (Catálogo). O id passou a ser `Genre:anime-1`/`Genre:manga-1` (antes `Genre:1`, que colidia).
- **`Magazine` tem `Hydratable` e `upsertSummary`, mas não `HasCrawlerSync`** (não há página por id no `scrape`): o stub
  de um `Magazine` não consegue ser hidratado até a G1 definir de onde vem (`getMagazine`).
- **`Character`, `Person` e `Company` ganharam `@hydrate`**, que deixa passar sem tocar os roots que não são model (os
  arrays das citações dentro do documento do anime): nada muda para os campos de hoje; os nós que vêm de `node`/`nodes`
  (stubs) são hidratados.
- **`SUMMARY` é o que toda lista do model traz**, não a união (o top de personagens tem favoritos, a busca tem apelidos):
  um campo que só uma das listas traz exige a página completa. O `SUMMARY` do `Anime` ficou como estava.
- **O feed guarda `ids`** (não mais `mal_ids`): `mal_id`s, ou usernames para `Profile`. Páginas do `catalog_feeds` antigas
  não são lidas (uma hora de TTL).
- **Migration nova** (`users.mal_id` único e esparso): o usuário que vem de uma lista do MAL tem só o username até alguém
  raspar o perfil. O `Profile` de resumo não é indexado no Scout (o id do documento de busca é o `mal_id`).
- `common.graphql` não tem `Title` nem `ExternalLink` (não existem ainda; entram com os campos novos de `Work`);
  `community.graphql` é só um comentário (o Lighthouse aceita) até a G1 Comunidade.
