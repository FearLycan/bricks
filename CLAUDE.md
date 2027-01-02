# BrickAtlas (brickatlas.shop) — kontekst dla Claude

Porównywarka cen LEGO na Yii2 advanced (`frontend`, `backend`, `common`, `console`), PHP 8.x, MySQL.
Hosting: MyDevil (FreeBSD). Deploy ręczny (`git pull` na serwerze).

**Zasada nr 1: zanim dopiszesz helper, sprawdź tabelę poniżej.** Większość rzeczy już istnieje.

## Konwencje

- Teksty widoczne dla użytkownika zawsze przez `frontend\components\T::tr('English source', [...])`.
  Źródło po angielsku, tłumaczenia w `frontend/messages/<lang>/app.php`.
  Po dodaniu stringów: `./yii message frontend/config/i18n.php`, potem uzupełnij `pl` (i resztę).
- Języki: `en` (bez prefiksu), `pl`, `de`, `fr`, `es`, `it`, `ja` — `codemix/localeurls` (`zh` usunięty 11.2026, `/zh/*` → 301 przez `site/legacy-language`),
  lista w `SeoHelper::SUPPORTED_LANGUAGES`, `frontend/config/main.php` i `SitemapController` (trzymaj w sync).
- Endpointy JSON bez języka dopisz do `ignoreLanguageUrlPatterns` w `frontend/config/main.php`. Modale HTML — nie.
- Waluta cen katalogowych: pl/de/fr/es/it w **euro** (LEGO.com Niemcy, `set_price` DE; brak ceny = USD), en/ja w USD. Zawsze przez `Set::getLocalRetailPrice()` / `getFormattedLocalRetailPrice()`, w SQL (sortowanie, filtry) `Set::localPriceSql()`. Oferty sklepów i promocje zostają w USD.
- Ceny w bazie w **centach** (int). Formatowanie: `Set::formatAmountFromCents($cents, $currency)`.
- Enumy w `common/enums/*` implementują `BaseEnumInterface` (`label()`, `options()` przez `EnumOptionsTrait`).
- Statusy rekordów: `StatusEnum::ACTIVE` / `INACTIVE`. Zapytania o sety filtrują aktywny temat (`SetSearch::joinActiveTheme`).

## SEO — co już jest (nie duplikuj)

| Potrzeba | Gdzie |
|---|---|
| title / meta description dla każdej strony katalogu | `frontend/components/SeoHelper::build*Title/Description/Intro` |
| canonical | widok ustawia `$this->params['canonicalUrl']`, layout emituje |
| robots | `$this->params['robots']` (domyślnie `index,follow`); dla zestawów/tagów/minifigów/podtematów `common/components/IndexPolicy` (cienkie strony = noindex + poza sitemapą) |
| hreflang + x-default | automatycznie w `views/layouts/main.php` → `SeoHelper::registerHreflangLinks` |
| rel prev/next | `SeoHelper::registerPaginationLinks` |
| OG / Twitter | layout z `params['socialTitle'|'socialDescription'|'socialImage'|'ogType']` |
| JSON-LD | `common/schema/JsonLdRenderer::render([...nodes])` (`@graph`) |
| — Organization, BreadcrumbList | automatycznie w layoucie (z `params['breadcrumbs']`) |
| — ItemList listingu | `ItemListSchemaFactory::fromDataProvider($dp)` |
| — Product na stronie zestawu | `SetPageSchemaBuilder::build($set, $url)` (AggregateOffer + recenzje własne) |
| sitemap (z alternates językowymi) | `./yii sitemap/generate` → `console/controllers/SitemapController` — nową stronę statyczną dopisz do listy w ~l.105 |
| feedy Atom / RSS / JSON | `FeedController` + `FeedService`, `AtomFeedRenderer`, `Rss2FeedRenderer` |
| teksty skracane / normalizacja | `SeoHelper::truncate`, `SeoHelper::normalizeText` |
| bezwzględny URL | `SeoHelper::buildAbsoluteUrl` |

## Landing page'e katalogu (wzorzec dla nowych)

Trasy w `frontend/config/main.php`, akcje w `frontend/modules/lego/controllers/LegoController.php`:
`/lego`, `/lego/on-sale`, `/lego/magazines`, `/lego/exclusive`, `/lego/retiring-soon`, `/lego/new`, `/lego/advent-calendars` (`AdventCalendars`, kalendarze szukane po nazwie, opisy serii w `copy()`), `/lego/gifts` (hub poradników `GiftGuide`, nowy poradnik = wpis w `GiftGuide::definitions()` + `SLUGS` + sitemap),
`/lego/<audience>` (konfiguracja w `SeoHelper::audiencePages()` — dodanie wpisu + regex trasy = nowa strona),
`/lego/tag/<slug>`, `/lego/theme/<slug>[/<sub>]`, `/lego/minifig/<number>`, `/lego/<slug>` (zestaw — **ostatnia, łapie wszystko**).

Nowa strona-hub = akcja w `LegoController` + metoda w `SetSearch` + widok wg wzoru `retiring-soon.php` /
`magazines.php` (hero `views/_partials/_page-hero.php`, `_list.php`, canonical, ItemList, wpis do sitemapy).

## Dane i zapytania

| Potrzeba | Gdzie |
|---|---|
| lista / filtry katalogu | `frontend/models/searches/SetSearch::search($params)` |
| promocje | `SetSearch::searchPromo()` — **tylko oferty w USD** vs `set.price` |
| wycofywane | `SetSearch::searchRetiringSoon($days)`, `Set::RETIRING_SOON_DAYS = 215` (żeby zawsze sięgać następnej fali: 31.07 i 31.12), `Set::isRetiringSoon()` |
| ukrywanie posiadanych | `SetSearch::applyHideOwnedFilter` (ustawienie usera) |
| bloki strony głównej (nowości, promo, top, wkrótce, 18+, minifigi, personalizacja) | `frontend/modules/homepage/services/HomepageContentService` |
| podobne zestawy | `frontend/modules/lego/services/RelatedSetsService::getRelatedSets` |
| wydarzenie sezonowe (Halloween, Święta 15.11–1.01, Wielkanoc, Walentynki) | `common/components/SeasonalEventResolver::getActiveEvent()` |
| menu kategorii | `frontend/components/MenuService` |
| FAQ / słownik / zainteresowania (treści statyczne) | `LegoFaq`, `LegoGlossary`, `LegoInterests` |

`Set` — najważniejsze metody: `getBestAlternativeOffer($cur)`, `getLowestAlternativeOfferPriceCents`,
`getPromotionalPriceCents`, `getPromotionalSavingsPercent`, `getFormattedPrice`, `getDisplayMainImageUrl`,
`isReleased`, `isUpcoming`, `getDaysUntilLaunch/Exit`, `isLimitedRun`, `get*Text($default)`,
listy do selectów `getAvailableYearsList/ThemesList/SubthemesList`.
`SetOffer::syncBySetAndStore`, `SetPrice::syncLegoComPrices`, `Theme/Tag/Store::getOrCreate`.
`Wishlist` / `OwnedSet`: `getCurrentUserSetIds()` (cache), `invalidateCurrentUserCache()`.
`SetReview` (recenzje użytkowników, skala 1–10, `STATUS_PUBLISHED`) + analityka profilu/rekomendacje.

## Czego NIE ma (świadomie do zbudowania, nie szukaj)

- **Historii cen** — brak tabeli; `set_offer.price` jest nadpisywane przy sync.
- **Alertów o spadku ceny** — brak tabeli/kolejki/maili.
- Promocji w walutach innych niż USD.

## Konsola / crony

`brickset/sync-sets`, `brickset/sync-recently-updated-sets`, `brickset/sync-instructions`, `brickset/sync-themes`,
`rebrickable/sync-minifigs`, `sitemap/generate`, `bot-guard/update-ranges` (co tydzień; listy IP centrów danych dla `BotGuard`), `fingerprint/report`, `set/rebuild-slugs`, `tag/recount-sets`, `theme/recount-sets`.
AliExpress: usunięty 1.2027 (decyzja Damiana, nie przywracać). Ogólny mechanizm sklepów i ofert (`Store`, `SetOffer`, `SetOfferReview`) zostaje dla przyszłych programów partnerskich.

## Diagnostyka bazy (dla Claude)

Narzędzia admina są w backendzie (admin.brickatlas.shop, `backend/modules/admin/controllers/ConsoleController`). `POST /admin/console/db-query` (pole `sql`, CSRF `_csrf-backend`) — tylko admin, tylko gdy `params['dbQuery.enabled']` (backend `params-local.php`, awaryjnie czytane też z `frontend/config/params-local.php`). Zasady w `common/components/ReadOnlySql`: jedno SELECT/WITH/EXPLAIN/SHOW/DESCRIBE, tabele z `ALLOWED_TABLES` (bez `user`, list życzeń, posiadanych, ustawień), transakcja READ ONLY, 5 s, 1000 wierszy. Log: `backend/runtime/logs/db-query.log` (starszy: `frontend/runtime/logs/db-query.log`), widok: Activity w panelu. Nowa tabela z danymi użytkowników = **nie** dopisywać do listy.

## Deploy, polecenia z panelu, harmonogram, alerty (przeniesione z SnagLoft, 11.2026)

- **Deploy przez Claude** (zgoda Damiana 27.11.2026): `POST /admin/console/run` z `route=deploy/run` (`git pull --ff-only origin master` + `migrate/up`), podgląd `deploy/status`. Status przebiegu: `GET /admin/console/status?id=…`, lista: `GET /admin/console/list`, historia poleceń i zapytań SQL: strona Activity (`/admin/console/index`). W panelu też Traffic (`/admin/traffic`) i Messages (`/admin/message`).
- Dozwolone polecenia tylko z `common/components/ConsoleRunner::ALLOWED` (typowane opcje, bez powłoki). Wyłącznik: `console.enabled` w `backend/config/params-local.php` (albo jeszcze `frontend/config/params-local.php`) (+ `console.phpBinary`, gdy web chodzi pod php-fpm).
- **Harmonogram** w `console/config/schedule.php`, w crontabie jedna linia `php yii schedule/run`. Nowe zadanie = wpis tam + deploy. Podgląd: `schedule/list`.
- **Alerty**: `health/check` co godzinę (Brickset, sitemap, zakresy BotGuard, fala błędów w tabeli `log`, zadania harmonogramu) i maile o błędach PHP max 1 na 15 min (`ThrottledEmailTarget`). Adresat: `alerts.email` w `common/config/params-local.php` (puste = wyłączone).

## Premiery według miesięcy

`/lego/releases` (lista miesięcy) i `/lego/releases/2027-01`. Strona miesiąca powstaje sama, gdy ma ≥ `ReleaseCalendar::MIN_SETS` (10) zestawów od 30 elementów (bez dodatków do gazetek i promocyjnych), od `FIRST_MONTH` 2026-01; poniżej progu 404. `common/components/ReleaseCalendar` (dane, cache 30 min, `HIGHLIGHTS` = ręcznie wybrane zestawy do „Najciekawsze premiery”), `frontend/components/ReleasePage` (`intro()` = opcjonalny ręczny wstęp, ceny jak w reszcie serwisu, patrz niżej). Linki: menu Kategorie, „Zobacz wszystkie” przy Nowościach i Wkrótce na stronie głównej, data premiery na stronie zestawu, sitemapa. Baner na stronie głównej (`_releases-banner.php`) w miejscu sezonowego, gdy nie trwa żadne wydarzenie: do 20. bieżący miesiąc, potem następny, min. `MIN_FEATURED` (20) zestawów; gdy pokazuje przyszły miesiąc, sekcja „Wkrótce” znika. Poradniki na stronie głównej: wszystkie w listopadzie i do 24.12, poza tym dwa + link do `/lego/gifts`.

Strona roku `/lego/releases/2027` (`ReleaseCalendar::years()`, widok `release-year.php`): tabela serie × miesiące + „bez daty”, od `MIN_YEAR_SETS` (50) zestawów. Zestawy bez daty liczą się tylko w trwającym roku i później. Seria linkuje do `/lego/theme/<slug>?year=`. Osobnych stron serii w roku nie ma celowo: w 12.2026 powtarzałyby stronę stycznia, wrócić do tego, gdy dojdą letnie premiery.

## Rankingi

`/lego/largest` i `/lego/largest/<klucz>` (serie w `LargestSets::RANKINGS`, nowa seria = wpis tam): top 25 według liczby elementów, podium + tabela, filtr „tylko w sklepach”. Pomijane: pakiety (numery 66xxx i 7-cyfrowe, „Bundle”), rzeczy niesprzedawane, 40179. Dostępność z dat Brickset (`LargestSets::state`): bez `exit_date` zestaw uchodzi za dostępny 3 lata od rocznika. Linki: menu Kategorie, strona serii, `/lego/big-builds`, sitemapa. Style `css/largest.css`.

`/lego/price-per-piece[/<klucz>]` (`BestValueSets`): zestawy w sprzedaży, od 200 elementów, od najniższej ceny katalogowej za element; ceny DE w wersjach euro, US w pozostałych, więc kolejność zależy od języka. Bez `exit_date` tylko dwa ostatnie roczniki. Wspólne widoki `_ranking.php` (podium + tabela) i `_ranking-tabs.php`; w menu jedna pozycja „Rankingi”.

## Cache gotowych stron

`frontend/components/CachedPage::render()`: treść strony (HTML, title, `params`, JS) z cache na 30 min, osobno na język i host; layout zawsze świeży. Używane przez `/lego/releases/<miesiąc|rok>`, `/lego/retiring/<rok>`, `/lego/largest`, `/lego/price-per-piece`. Tylko strony niezależne od zalogowanego użytkownika i query stringa (kolekcje mają „Mam”, więc nie). Widok rejestruje nowy plik CSS = dopisać go też w akcji. Nowy dzień albo zmieniony plik widoku unieważnia wpis.

## Kolekcje

`/lego/collections/<klucz>` (`SetCollections::COLLECTIONS`: klucz → podseria Brickset; nazwy i opisy w `frontend/components/CollectionPage`): cała kolekcja od najstarszego, przyciski „Mam” (`js-owned-set-toggle`, ta sama lista co „posiadane zestawy”) i pasek postępu; gość widzi zachętę do konta. Hub `/lego/collections` ma `noindex`, dopóki kolekcji jest mniej niż 4. Etykieta dostępności wspólna z rankingami: `ReleasePage::state`. Linki: menu Kategorie, strona zestawu, sitemapa.

## Wycofania według roku

`/lego/retiring/2027`: tabela na serię, termin w kolumnie, filtr lipiec / grudzień (JS, bez niego widać wszystko). Rok dostaje stronę sam, gdy ma ≥ `RetirementCalendar::MIN_SETS` (200) zestawów z `exit_date`, od `FIRST_YEAR` 2026; poniżej 404. Bez gratisów i dodatków. Po zakończeniu roku teksty same przechodzą na czas przeszły. `common/components/RetirementCalendar`, widok `retiring-year.php`, style w `releases.css`. Linki: `/lego/retiring-soon`, data wycofania na stronie zestawu, sitemapa. Daty są planowane, więc nie pisać „potwierdzone”.

## Brickset z innej maszyny (push)

Od 31.12.2026 Cloudflare odrzuca zapytania z serwera do brickset.com (403). Obejście bez proxy: `php yii brickset/push [--days=2 | --year=2027]` uruchamiane lokalnie (tam gdzie Brickset odpowiada) pobiera zmienione zestawy, pyta serwer `POST /api/brickset/needs`, które potrzebują zdjęć/instrukcji, dociąga je i wysyła `POST /api/brickset/import`; serwer zapisuje paczkę w `console/runtime/brickset-bundles` i w tle odpala `brickset/import-bundles` (ta sama logika co sync, odpowiedzi API z paczki). Token: `brickset.pushToken` (≥32 znaki) w `frontend/config/params-local.php` na serwerze i w `common/config/params-local.php` lokalnie (+ `brickset.*`). Pusty token = API wyłączone (404). `frontend/controllers/BricksetPushController`, `common/components/brickset/BricksetMedia`. Datę premiery ustala `BricksetDates::launchDate` (data z LEGO.com sprzed roku zestawu = przedsprzedaż, nie premiera). Zestaw bez zdjęcia na Brickset jest ukryty (`status = 0`), odświeża go dopiero kolejny sync.

## Listy w panelu admina

Każda lista korzysta z `backend/components/grid/*`: `GridView` (wygląd, stopka, stronicowanie), `FilterBar` (filtry nad tabelą, nie `filterModel`), `DateColumn`, `StatusColumn` (włącznik), `ActionColumn` (ikony, `link()` / `post()` na dodatkowe). Nie używaj wprost `yii\grid\*`. Nazwa w pierwszej kolumnie = link `admin-name`, tekst pomocniczy = `admin-sub`. Menu: `backend/components/AdminNavigation::items()`. Daty zawsze przez `Yii::$app->formatter->asDatetime()` (format `01.01.2027 02:52` ustawiony w `backend/config/main.php`).

## Logowanie i konta

- Próby logowania (frontend i backend) tylko przez `common/components/LoginGuard::login()`: 5 nieudanych z jednego IP i 10 na konto, potem 15 min przerwy; udane logowanie nie zeruje licznika IP, reset hasła odblokowuje konto. Inne limity: `common/helpers/RateLimiter` (licznik pod blokadą `FileMutex`).
- Zasady haseł w jednym miejscu: `frontend/models/PasswordRulesTrait` (rejestracja, reset, zmiana w `/user/settings`).
- Maile kont: `frontend/components/AuthMailer` (szablony w `common/mail`, tłumaczone przez `T::tr`). `false` = nie wyszło, strona musi to powiedzieć. Test wysyłki z serwera: polecenie `mail/test <adres>` (też z panelu).
- Nowe pole z hasłem lub tokenem = wpis w `common/config/log-mask.php`. Flagi ciasteczek: `common/config/cookie-params.php`.

- Statystyki kont dla panelu: `common/models/UserActivity` (ostatnie logowanie, ostatnia wizyta, dni aktywności, język, urządzenie; bez IP i historii stron). Nowa dana o użytkowniku = aktualizacja `frontend/views/site/privacy.php`.

## Kliknięcia w sklepy

`js/offer-tracking.js` przy kliknięciu „View offer” (`a.lego-offer-action`, `data-offer-id`) i „Check official LEGO price” (`a.lego-official-price`, `data-set-id`) wysyła `navigator.sendBeacon('/click')` (`frontend/controllers/ClickController`) oraz GA4 `offer_click`. Zestaw, sklep i cenę bierzemy z bazy. Admini pomijani, boty (UA, BotGuard, obcy referrer, >40/h z jednego połączenia) zapisywane z `is_bot = 1`. Raport: Store clicks w panelu (`/admin/click`). Nowy przycisk do sklepu = te same klasy i atrybuty `data-*`.

## Pinterest

Kanały RSS pod tablice: `/pinterest/all.rss`, `/pinterest/<slug-tematu>.rss` (temat z ≥20 zestawami), `/pinterest/<slug-poradnika>.rss` (np. `gifts-for-adults`). `FeedController::actionPinterest`, widok `frontend/views/feed/pinterest.php`. Codziennie okno `pinterest.perDay` (10) zestawów przesuwa się po liście, linki po angielsku z `utm_source=pinterest`. Weryfikacja domeny: `pinterest.domainVerify` w `frontend/config/params-local.php` (meta `p:domain_verify`).

## Ruch botów

`frontend/components/BotGuard` decyduje per zapytanie: człowiek (GA + AdSense), automat (strona bez tagów: zadeklarowany bot, brak `Accept-Language` i `Sec-Fetch-*`, IP centrum danych poza iCloud Private Relay) albo blokada (pusty UA, `params['botGuard.blockCidrs']` → 403, boty z `BotGuard::BLOCKED_BOTS` (ta sama lista co w `docs/robots.txt.prod`) → 403, limit `botGuard.rateLimit`/5 min na IP → 429, a dla automatów dodatkowo `botGuard.networkRateLimit`/5 min na sieć /24 → 429, bo crawlery rozkładają ruch na setki adresów; zweryfikowane DNS-em wyszukiwarki zwolnione). MyDevil ma też własny test przeglądarki (Anubis): `devil www options brickatlas.shop pow off|on|always`, `on` = tylko podczas ataku. Wymuszane w `on beforeRequest`. W layoucie tagi tylko gdy `!BotGuard::isAutomated()`.

## Frontend

- Menu: linki w `MenuService` (`getMainItems`, `getCategoryItems`), komputer = navbar w `main.php`, telefon (<768 px) = panel boczny `_mobile-menu.php`. Nowy link dopisuj w `MenuService`, będzie w obu.
- Layout: `frontend/views/layouts/main.php` (+ `_categories-dropdown`, `_language-switcher`, `_user-dropdown-menu`).
- Partiale wielokrotnego użytku: `views/_partials/_page-hero.php`, `modules/lego/views/lego/_list.php`, `_item.php`,
  `_banner-retiring.php`, `_banner-upcoming.php`, `modules/homepage/views/home/_section-slider.php`, `_set-card.php`.
- Kafelki strony głównej i /interests: zdjęcie reprezentatywnego zestawu (`HomepageContentService::pickCover`, cache 6 h); własna grafika = plik 800×600 w `frontend/web/images/browse/<key>.*` (lista kluczy w README tam), dla tematów pole `theme.image` w adminie.
- Ikony: **Phosphor** (self-hosted podzbiór, `frontend/assets/IconAsset.php`, `css/icons.css`): `<i class="ph ph-heart">`, `ph-fill`, `ph-duotone`.
  Po dodaniu nowej ikony w kodzie przebuduj podzbiór: `python3 tools/icons/build.py <ścieżka do @phosphor-icons/web/src>` (instrukcja w pliku).
  Ikony tylko funkcjonalne (wyszukiwarka, zamknij, strzałki, serce/pudełko, gwiazdki, alerty, parametry na kafelkach) — **bez ikon w nagłówkach, menu, przyciskach z tekstem i listach** (11.2026 usunięte jako ozdobniki).
- Ikona i ekran startowy zainstalowanej aplikacji: `site.webmanifest` + `app-icon-*.png` z `tools/icons/app-icon.py` (`dark` = obecna, `yellow` = odłożony wariant B z żółtą ścianą klocka, Damian może do niego wrócić). `background_color` musi równać się tłu ikony.
- Assety: `frontend/assets/AppAsset.php` (Bootstrap 5, select2, venobox, Chart.js 4 z CDN — gotowe do wykresów).
- Galeria zestawu: `modules/lego/views/lego/_gallery.php` + `css/set-gallery.css` + `js/set-gallery.js` (listwa miniatur, pełny ekran `<dialog>`, Wstecz zamyka). Kolejność i rodzaj zdjęć (zestaw / w akcji / pudełko / wymiary, z nazwy pliku): `common/components/SetGallery`. Miniaturki 240 px: `SetImage::getThumbUrl()` (gotowe na serwerze Brickset, adres z reguły); w widokach zawsze z `data-full` i powrotem do dużego zdjęcia przy błędzie.
- CSS per strona rejestrowany w widoku (`registerCssFile('@web/css/x.css', ['depends' => [AppAsset::class]])`).
- `common/components/Html::img`, `common/widgets/Alert`, `common/widgets/InlineScript`.

## Przed wydaniem (zmiany na stronie głównej albo nowe strony/linki)

Sprawdź spójność strony głównej (prośba Damiana, 11.2026): czy niczego nie ma za dużo albo za mało i czy to samo nie powtarza się w kilku miejscach (menu, pasek skrótów `_section-nav`, baner sezonowy z wyborem prezentu, kafelki wieku/tematów, slidery, CTA kreatora). Listy na stronie głównej pokazują tylko prawdziwe zestawy (`HomepageContentService::realSetCondition`: ≥30 elementów, bez „Magazine gift”).

## Linki i adresy w wersjach językowych

`Url::to('/lego/...')` ze zwykłym stringiem NIE dostaje prefiksu języka (codemix/localeurls), więc na `/pl/` prowadzi do wersji angielskiej. Używaj tablicowej trasy (`Url::to(['/lego/lego/view', 'modules' => 'lego', 'slug' => $s])`) albo `frontend\components\LangUrl::to('/lego/...')`. Dotyczy też canonical, og:url i JSON-LD (w 11.2026 canonical stron zestawów wskazywał EN i Google wykluczył ~18 tys. stron PL/DE/FR/IT).
