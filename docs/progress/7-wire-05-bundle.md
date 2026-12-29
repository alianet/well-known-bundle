# 7-wire-05 · Symfony Bundle z Clientem i Wire

2026-12-29 · alianet/well-known-bundle · **completed** lokalnie w zakresie 05.
Bundle e5690c492cb448f44d999f1acdf73559efaacb5d z poniższymi zmianami.
Core edb64ad66780d6b7e44b0b8f83f36247cebc7c88 oraz osobny eksport tagu 0.2.0
bcc3a28658bbaffa67b72e6b03856e2ad87fcb1f. Client a031d5e9bfe23602f45aba67f9ab850ff675ed39
z zastanymi roboczymi zmianami 01 i 02, w tym KeySelection, HeaderChecker i HeaderSyntax.
Zweryfikowano kod po 5-integracje-03-bundle, 7-wire-01 i 02 oraz sondy S2 i N8 z 16-DOC-QA.

## Macierz rzeczywistych instalacji

Linux, Docker well-known-cli:8.5 jako obraz PHP 8.5.12 z Composer 2.10.0,
Symfony FrameworkBundle 8.2.2 i PHPUnit 11.5.58. Bez pakietu CLI.
Każdy wiersz ma własny vendor, autoloader i procesy PHP. Wyniki composer qa po zmianach.

| Core | Client | Publikacja przy pominięciu i false | Włączenie | Exit · testy / asercje |
| --- | --- | --- | --- | --- |
| 0.2.0 z oryginalnym manifestem Bundle | brak | działa | InvalidConfigurationException, brak Clienta | 0 · 89 / 5529 |
| 0.2.0 z git archive | brak | działa | ten sam kontrolowany błąd | 0 · 89 / 5529 |
| bieżący | brak | działa | ten sam kontrolowany błąd | 0 · 89 / 5539 |
| 0.2.0 z git archive | roboczy | działa | InvalidConfigurationException, brak Wire | 0 · 89 / 5507 |
| bieżący | roboczy | działa | sam Client i tryb łączony działają | 0 · 89 / 5554 |

Do odtworzenia użyć osobnych kopii Bundle. W czterech lokalnych kopiach
dodać wyłącznie w tymczasowych manifestach repozytoria path z options.versions
dla eksportu Core 0.2.0 lub kopii aktualnego drzewa Core 0.2.x-dev (wtedy też
require 0.2.x-dev), opcjonalnie Client dev-main w require-dev. Skopiować
również README, docs i resources Core. Client dopuszcza ^0.2.0.
Nie zmieniono manifestów ani locków workspace. Użyte oznaczenia path są lokalne.

W każdym procesie kontrolnym sprawdzono Composer InstalledVersions, obecność
klas i ReflectionClass::getFileName, odrzucono ścieżki Fixtures. SHA-256 po
odwzorowaniu na workspace i eksport tagu zgodne (sha256sum -c, exit 0).
Przykładowe pliki z instalacji obu roboczych paczek poniżej.

| Plik | SHA-256 |
| --- | --- |
| /work/core/src/Wire/HeaderRule.php | 89f61bcf731e358f82036102ab93e08fd7ab4aa8c3a03a19c8c71712db2b8232 |
| /work/core/src/Wire/ParseResult.php | 590b263a05f61f2a25cb4571047a7621e494c088aee7de127c5dc74fef4f99d6 |
| /work/client/src/Reader/WellKnownReader.php | 35ca83e2cb4203f1325dd6abd87836b8040e7a59b1a5d5e8e5a999b9eb7efdc3 |
| /work/client/src/Reader/HeaderChecker.php | 0d2b29c9b03c5c039a69912ebecf84a86f752eb75fbdc71242954fcfec7266c7 |
| /work/client/src/Result/KeySelection.php | e53d6ad3f6df8b5e48fbd463081dd8fede3d8bb5d09ea8c28c8f239007187a7c |

## Wyniki i zmienione pliki

- src/DependencyInjection/ClientServices.php. Minimalna sonda z dwoma markerami i brakującym HeaderRule::matchesValues, ParseResult::jwkSet albo ParseLimits. Osobno dla każdego braku w procesie podmieniono wpis mapy klas na kopię bez metody lub pusty plik. Wywołanie WellKnownExtension::load z client.enabled=true przed zmianą rejestrowało usługi (sonda exit 1), po zmianie kontrolowana odmowa (0). ParseLimits jest domyślnym argumentem konstruktora czytnika. Pozostałe metody są potrzebne przy ocenie wyników. Kontrola obecności API działa tylko po opt-in, nie gwarantuje zgodności sygnatur i semantyki dowolnych rewizji.
- tests/Fixtures/WireApi.php zachowuje atrapy DI dla braku Clienta. tests/BundleTest.php sprawdza rozgrzanie routera i liczbę tras. Produkcyjny kernel z samym Clientem ma cztery trasy aplikacji testowej, zero tras Bundle i zero publikacji. Tryb łączony dodaje wyłącznie skonfigurowane przekierowanie 302. Bez inicjalizacji czytnika przy rozgrzewaniu. Alias test.reader wskazuje współdzielony czytnik, wszystkie zależności ClientConsumer powstają, DAV ma dwie odrębne usługi. Publikacja OAuth daje identyczne bajty z PublicationPlan i HTTP 200. Błędny token ze spacją daje InvalidDocument na scopes_supported.0 w obu trybach bieżącego Core, również z Clientem. Bez tego wymagania na tagu.
- tools/ClientWireTest.php i tools/client-local.yaml. Osobny zestaw z realnymi klasami i lokalną polityką przypięcia. Liczniki DNS/HTTP po boot, warmUp i trasach oraz po konstrukcji usług 0/0. Po jawnych odczytach 0/4. Mieszany JWKS daje jeden oceniony obiekt, wybór zachowuje jego tożsamość. Nieznany typ i niepełny RSA dają KeyIncompatible, brak ID w zbiorze KidNotFound, kolizja z pominiętym wpisem KidDuplicate. Matrix akceptuje mieszany zapis MIME i wielowierszowe tokeny, podobny token zamiast wymaganego daje CorsMismatch przy found. Jawne MTA-STS uruchamia atrapę DNS, kończy DnsFailure i licznikami 1/4. Domyślne usługi oddzielnie zwracają TransportDisabled dla JWKS, Matrix i MTA-STS. Dwie negatywne próby symboli w osobnych procesach używają aliasów testowych wyłącznie do sprawdzenia odmowy.
- docs/client.md aktualizuje wymagania, tabelę zachowań i polecenie osobnego testu.

## Weryfikacja

| Polecenie | Exit i wynik |
| --- | --- |
| composer install --prefer-dist --no-interaction --no-progress | 0, lokalne warianty z cache |
| composer test przed | 0 · 88 / 5509, oryginalny manifest |
| composer validate --strict, composer check-platform-reqs, composer qa | 0 we wszystkich wierszach, PHPUnit jak wyżej, PHPStan max ze strict rules, PHPCS z PHPCompatibility, CS Fixer dry-run 0/40 |
| composer audit --no-interaction | 0 w pięciu instalacjach, bez advisory. Także audit --locked 0 dla obu bieżących paczek |
| composer install --no-plugins --no-scripts --dry-run --no-interaction | Symulacja platform.ext-curl=false w osobnych manifestach bez narzędzi QA. Publikacja 0, z Clientem oczekiwane 2 z powodu ext-curl. W rzeczywistym środowisku cURL 8.5.12 |
| vendor/bin/phpunit --filter 'ClientServices\|OptionalClient\|ClientDoes' | 0 · 8 / 93 na obu bieżących paczkach |
| vendor/bin/phpunit tools/ClientWireTest.php | 0 · 4 / 58 z wyłączonymi funkcjami sieciowymi PHP, również po composer dump-autoload --optimize --strict-psr --no-plugins (0) |
| vendor/bin/phpcs tools/ClientWireTest.php, vendor/bin/php-cs-fixer fix tools/ClientWireTest.php --dry-run --config=.php-cs-fixer.dist.php, vendor/bin/phpstan analyse --no-progress -c real.neon | 0. Dodatkowy tymczasowy profil PHPStan z tym samym max, PHP 80300 i strict rules, paths tylko dla osobnego testu, aby analizować rzeczywiste typy z vendor. Zwykłe QA nadal obejmuje src i tests z atrapami |
| git diff --check, diff -qr źródeł i testów | 0 |

Testy i QA uruchamiano z --network none. Instalacja, audyt i rozwiązywanie wymagań platformy osobno. Pośrednio uzupełniono brakujące docs Core w kopii po błędzie StandardGuidesTest, poprawiono typy, złożoność i formatowanie oraz oczekiwanie DnsFailure zgodnie z mapowaniem DnsLookup. Dodatkowa analiza tools z paths zwykłego QA widziała atrapy. Próba symulacji braku cURL offline zwróciła 100 przy pobieraniu metadanych, powtórzono z dostępem Composer. CS Fixer ostrzega o PHP powyżej minimum 8.3.

## Granice

Źródła odczytane 2026-12-29 obejmują [RFC 7517 §5, maj 2015](https://www.rfc-editor.org/rfc/rfc7517.html#section-5), [RFC 6749 §3.3, październik 2012](https://www.rfc-editor.org/rfc/rfc6749.html#section-3.3) i [Matrix 1.19, Web browser clients](https://spec.matrix.org/v1.19/client-server-api/#web-browser-clients). Bez zmian reguł protokołu.
Przełączanie SingleExact/AllExact na tej samej regule N8 jest sondą wewnętrzną Clienta z raportu 02. Publiczny czytnik wybiera politykę Core. Pełne kombinacje algorytmów, rotacja cache i 304 pozostają wynikami Clienta z 01. Nie badano zaufania ani podpisów. Bez rzeczywistego DNS, HTTP i TLS czytników, innych wersji PHP/Symfony, zdalnego CI i instalacji dystrybucyjnej. Audyt metadanych nie ocenia lokalnego kodu. Następny krok to osobne ustalenie minimum wydanego Core dla Clienta. Bez zmian Composer i kwalifikacji wydania w tym etapie.
