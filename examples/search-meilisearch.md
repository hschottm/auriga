# AurigaSearchEngine: Musik, Geschichten und Lexikon durchsuchen

Die Suche verwendet **Meilisearch**. Volltextsuche, Tippfehlertoleranz und Filter sind sofort nutzbar. Die Anbindung kann später denselben Index für hybride (Volltext + semantische) Suche verwenden. Embeddings werden nicht automatisch eingerichtet oder kostenpflichtig erzeugt.

Auriga verwendet den bereits vorhandenen Composer-Baustein `symfony/http-client` für die Meilisearch-API; kein zusätzlicher PHP-SDK und keine SQLite-Erweiterung sind erforderlich. Getestet mit PHP 8.3 und Meilisearch 1.59.0.

## Docker-Dienst auf dem NAS

Diesen Service zur bestehenden Compose-Datei hinzufügen. Er muss im **gleichen internen Docker-Netzwerk wie der Webcontainer** liegen. Verwendet der Webservice ein explizites Netzwerk, dieses auch hier unter `networks` eintragen. Kein Port muss nach außen veröffentlicht werden.

```yaml
services:
  meilisearch:
    image: getmeili/meilisearch:v1.59.0
    restart: unless-stopped
    environment:
      MEILI_ENV: production
      MEILI_MASTER_KEY: ${MEILI_MASTER_KEY:?Bitte in der Compose-env setzen}
      MEILI_NO_ANALYTICS: 'true'
      MEILI_MAX_INDEXING_MEMORY: '256 MiB'
      MEILI_MAX_INDEXING_THREADS: '1'
    volumes:
      - ./meilisearch-data:/meili_data
```

In der `.env` neben der Compose-Datei `MEILI_MASTER_KEY` auf einen langen zufälligen Wert setzen (z. B. Ausgabe von `openssl rand -hex 32`). Das Speicherbudget begrenzt die Indexierungsarbeit, nicht den gesamten Containerverbrauch. Den Datenordner auf dem lokalen NAS-Dateisystem ablegen, nicht auf einem SMB/NFS-Mount. Die Version bewusst festhalten; vor späteren Meilisearch-Upgrades dessen Migrationshinweise beachten.

```sh
cd /volume1/docker/nasbrill
sudo docker compose up -d meilisearch
```

Meilisearch erzeugt mit dem Master-Key Standard-API-Schlüssel. Einmalig abrufen:

```sh
sudo docker compose exec meilisearch sh -c 'wget -qO- --header="Authorization: Bearer $MEILI_MASTER_KEY" http://127.0.0.1:7700/keys'
```

Die Werte `key` der **Default Search API Key** und **Default Admin API Key** in die Contao-`.env.local` übernehmen. Der Master-Key bleibt beim Suchdienst. Bei mehreren Anwendungen auf demselben Dienst besser eigene Schlüssel anlegen und auf die benötigten Indizes `auriga` und `auriga_music` beschränken. Die Admin-Berechtigung wird ausschließlich vom Konsolenbefehl verwendet.

```dotenv
AURIGA_SEARCH_URL=http://meilisearch:7700
AURIGA_SEARCH_INDEX=auriga
AURIGA_SEARCH_KEY=HIER_DEN_SEARCH_KEY_EINTRAGEN
AURIGA_SEARCH_ADMIN_KEY=HIER_DEN_ADMIN_KEY_EINTRAGEN
AURIGA_SEARCH_EMBEDDER=
```

Diese Symfony-Variablen gehören in die Contao-Installation oder die Umgebung des Webcontainers. Sie sind unabhängig von der Compose-`.env`. Keine Schlüssel in Templates oder JavaScript eintragen.

Nach Installation der Auriga-Version mit diesem Feature:

```sh
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 \
  php vendor/bin/contao-console cache:clear --env=prod
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 \
  php vendor/bin/contao-console assets:install public --env=prod
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 \
  php vendor/bin/contao-console auriga:search:index --dry-run --env=prod
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 \
  php vendor/bin/contao-console auriga:search:index --env=prod
```

`assets:install` ggf. an den abweichenden öffentlichen Ordner der Installation anpassen. Es gibt keine neuen Datenbankfelder; das neue Frontendmodul verwendet die vorhandenen Zielseiten- und Templatefelder.

## Frontendmodul und Inhaltselement

1. Unter **Themes → Frontend-Module** ein Modul vom Typ **Auriga-Suche** anlegen.
2. Zielseite für Sendungen wählen (z. B. `/sendung`).
3. Zielseite für das Lexikon wählen (z. B. `/lexikon`). Beide müssen veröffentlicht und öffentlich sein; geschützte Zielseiten werden in dieser ersten Ausbaustufe nicht durchsucht.
4. Auf der gewünschten Suchseite ein Contao-Inhaltselement **Modul** anlegen und das neue Modul auswählen. Alternativ `{{insert_module::MODUL-ID}}` verwenden.
5. Das Standardtemplate `mod_auriga_search` verwenden. Bei einer Anpassung lässt es sich über das Auriga-Templatefeld ersetzen.

Die responsive Suchmaske benötigt kein JavaScript. Ab Version 1.4.39 bietet sie die Bereiche Alles, Musik und Abenteuer & Lexikon. Übersichten zeigen bis zu drei Treffer je Gruppe; über Alle Treffer anzeigen erscheinen standardmäßig zehn Treffer pro Seite. Eine Abenteuernummer beschränkt ausschließlich Geschichten dieses Abenteuers; Musik und Lexikon bleiben davon unabhängig. Treffer zeigen Ausschnitt, Kapitel, Stunde und Zeitbereich. Geschichten verlinken auf einen stabilen Abschnittsanker, Lexikonartikel auf ihren bestehenden Alias. Audio wird nicht automatisch gestartet.

Vorhandene lokale Überschreibungen des Sendungstemplates behalten ihre Gestaltung. Die Abschnittsanker werden im erzeugten Story-HTML ergänzt; Voraussetzung ist, dass das Template `broadcast.storyhtml` ausgibt.

## Was wird indexiert?

- Ausschließlich Markdown-Sidecars der in `tl_broadcast.files` oder `tl_broadcast_file` zugewiesenen MP3-Dateien. UUIDs und alte Dateipfade werden aufgelöst. Dieselbe Datei wird innerhalb einer Sendungsstunde nur einmal eingelesen.
- Die Auswahl der Textabschnitte entspricht der Sendungsseite: mit Zeitmarken versehene Abenteuer/Geschichte/Erzählung/Rückblick sowie unbeschriftete Zeitabschnitte. Titel, Transkriptionshinweise, Songs und Abspann werden nicht als Geschichte indexiert. Als `Zusammenfassung` bezeichnete Abschnitte werden wie bisher auf der Sendungsseite ausgelassen.
- Veröffentlichte Lexikoneinträge mit gültigem Alias und ihrer zugewiesenen Markdown-Datei. Einträge ohne Datei verwenden übergangsweise das vorhandene Beschreibungsfeld. Quellenverzeichnisse werden nicht als Artikeltext indexiert.
- Nicht zugewiesene Markdown-Dateien im Archiv erscheinen nicht automatisch als Suchtreffer. Sie benötigen zuerst einen passenden Auriga-Datensatz bzw. eine Aufnahmezuordnung, damit der Treffer eine funktionierende Zielseite besitzt.
- Der alte Datenbanktext `tl_broadcast.storycontent` wird nicht zusätzlich indexiert; diese Suche ist auf die Markdown-Transkripte ausgerichtet.

Die MP3-Inhalte werden nicht gelesen. Es gibt keinen Seiten-Crawler und keinen rekursiven Archivscan.

## Musik auf Meilisearch umstellen

Die gemeinsame Auriga-Suche verwendet zunächst weiter SQL. Das ältere eigenständige DPI-Modul bleibt unverändert. Für die gemeinsame Suche wird neben dem Textindex ein separater Index mit dem Suffix `_music` verwaltet. Bei `AURIGA_SEARCH_INDEX=auriga` muss `auriga_music` für diese Installation reserviert sein. Der Suchschlüssel benötigt Suchzugriff und der Indexschlüssel die Verwaltungsrechte für beide Indizes.

Nach Installation der neuen Bundle-Version zuerst den Cache leeren und den Musikindex erstellen. Der Testlauf zeigt die Dokumentzahlen und schreibt nichts. Ein leerer Quellbestand wird ohne ausdrückliches `--allow-empty` abgewiesen.

```sh
cd /volume1/docker/nasbrill
sudo docker compose exec -T -u www-data web php vendor/bin/contao-console cache:clear --env=prod
sudo docker compose exec -T -u www-data web php vendor/bin/contao-console auriga:search:index --music-only --dry-run --env=prod
sudo docker compose exec -T -u www-data web php vendor/bin/contao-console auriga:search:index --music-only --env=prod
```

Erst nach erfolgreichem Aufbau mit plausibler Anzahl in `documents` in `web/.env.local` die Zeile `AURIGA_MUSIC_SEARCH=1` setzen und den Cache wie oben leeren. Bei Bedarf mit `0` und erneutem Leeren des Caches zu SQL zurückkehren. Die Einstellung gilt für Frontend und Konsole. Externe Umgebungsvariablen mit demselben Namen haben Vorrang.

Der reguläre Aufruf von `auriga:search:index` aktualisiert jetzt zusätzlich Musik. Läuft er schon regelmäßig, ist kein zweiter Termin nötig. Für eine separate Musikaufgabe im Synology-Aufgabenplaner etwa nachts oder nach einem Import folgenden Befehl mit Docker-Berechtigung verwenden. Parallel laufende Indexaufgaben vermeiden.

```sh
/usr/local/bin/docker exec -u www-data -w /var/www/html nasbrill-web-1 php vendor/bin/contao-console auriga:search:index --music-only --env=prod
```

Jeder Lauf liest alle gespielten Titel, vergleicht ihre Prüfsummen und überträgt nur neue oder geänderte Dokumente. Gelöschte Titel werden anschließend aus dem Index entfernt. Die Datenbank liefert die sichtbaren Treffer anhand ihrer IDs, einschließlich aktueller Cover und Genres. Änderungen an Suchfeldern, Sortierung und Trefferzahlen sind nach dem nächsten Abgleich vollständig sichtbar. Ein fehlender Treffer ist ein normales Ergebnis. Bei einem Ausfall wird die SQL-Suche verwendet und eine Warnung protokolliert.

Zum Prüfen einen bekannten längeren Interpreten mit einem Tippfehler suchen, die Feldsuche wechseln, zwei Verwendungen ohne Suchtext kombinieren und die Sortierung sowie den Seitenwechsel testen.

## Aktualisieren und Betrieb

Nach Änderungen an Markdown oder Zuordnungen denselben Indexierungsbefehl ausführen, optional als NAS-Aufgabe, z. B. einmal nachts. Er liest die relevanten Texte und Metadaten, vergleicht Dokumenthashes mit Meilisearch und überträgt nur geänderte Abschnitte. Nicht mehr vorhandene Abschnitte bzw. unveröffentlichte/gelöschte Datensätze werden nach erfolgreichen Updates entfernt. Ein gewöhnlicher Seitenaufruf indexiert nichts.

Indexläufe werden in derselben Contao-Installation durch eine Dateisperre serialisiert. Nur eine Installation sollte einen bestimmten Meilisearch-Index verwalten. Alle Meilisearch-Schreibaufträge werden auf ihren tatsächlichen Abschluss geprüft; ein fehlgeschlagener Auftrag ergibt einen Fehlerstatus, keinen Erfolg. Nach einem Teilfehler kann der Lauf wiederholt werden; der Abgleich liest den tatsächlichen Backendstand.

Unlesbare zugewiesene Dateien, fehlende UUIDs oder fehlende Aufnahmeverzeichnisse brechen den Lauf ab, bevor Dokumente gelöscht werden. Eine fehlende einzelne Markdown-Sidecar gilt dagegen als noch nicht transkribierte bzw. entfernte Geschichte. Ein vollständig leerer Bestand darf den Index nur mit explizitem `--allow-empty` leeren. `--dry-run` verändert den Suchindex nicht, benötigt aber die Verbindung zum Dienst für den Vergleich.

Das erste Indexieren kann auf dem NAS dauern. Standardmäßig läuft höchstens ein Meilisearch-Indexierungsthread; Suchanfragen bleiben unabhängig vom Lesen der Archivdateien. Den tatsächlichen Ressourcenbedarf nach dem ersten Aufbau prüfen.

## Später: semantische Suche

Meilisearch unterstützt Embedders und hybride Suchanfragen. Zunächst bewusst **keinen Embedder konfigurieren**: Das kann Modellbetrieb oder API-Kosten und die Übertragung der Texte an einen Anbieter bedeuten.

Für einen späteren Ausbau einen geeigneten Embedder in den Meilisearch-Indexeinstellungen konfigurieren und die Embeddings vollständig aufbauen lassen. Erst danach dessen Namen in `AURIGA_SEARCH_EMBEDDER` setzen. Auriga sendet dann `hybrid` mit `semanticRatio: 0.5`; bei leerem Namen bleibt es bei reiner Volltextsuche. Normale Indexläufe überschreiben keine Embedder-Einstellungen. Konfiguration, Kosten und Qualität eines konkreten Modells sind nicht Bestandteil dieser ersten Ausbaustufe.

Offizielle API-Dokumentation: https://www.meilisearch.com/docs

## Gemeinsame Suche ab Version 1.4.39

Das bestehende Frontendmodul **Auriga-Suche** ist jetzt die gemeinsame Suchoberfläche. Es gibt keinen neuen Modultyp, keine Datenbankmigration und keinen notwendigen Neuaufbau des Suchindex.

### Bestehende DPI-Seite umstellen

1. Auriga aktualisieren, Cache leeren und Assets installieren (Befehle unten).
2. Unter Themes → Frontend-Module die **Auriga-Suche** bearbeiten. Die öffentlichen Zielseiten **Sendung** und **Lexikon** einstellen. Optional die Zielseite **Song** ergänzen: dann öffnet ein Musiktitel die Songdetails; ohne diese Einstellung öffnet er die zugehörige Sendung.
3. Auf der bestehenden Seite `/dpi` im Inhaltselement **Modul** das bisherige DPI-Modul durch **Auriga-Suche** ersetzen. Nicht beide Suchmodule gleichzeitig einbinden. Der Seitenalias kann `/dpi` bleiben, der Navigationstitel beispielsweise „Suche“ werden.
4. Damit bleiben Links nach `/dpi?search=…&field=…` sowie über Contaos Parameterauflösung gelesene alte `/search/…/field/…`-Links nutzbar. Sie öffnen den Musikbereich. Die neue Oberfläche verwendet eigene GET-Parameter und eine wählbare Trefferzahl pro Ergebnisseite; alte `results`-Werte werden ab Version 1.4.40 übernommen.
5. Falls die gemeinsame Suche stattdessen auf einer anderen Seite eingebunden wird, die alte DPI-Seite für vorhandene Links zunächst behalten und die Suchzielseite in den übrigen Auriga-Modulen nach Bedarf umstellen. Der bisherige DPI-Modultyp bleibt unverändert verfügbar.
6. Das mitgelieferte Template `mod_auriga_search` verwenden. Lokale Überschreibungen dieses Templates müssen an die neue Gruppenstruktur angepasst oder entfernt werden. Ein bisheriges `mod_auriga_dpi`-Template ist für die gemeinsame Suche nicht geeignet. Kein zusätzliches CSS im Seitenlayout notwendig; das Modul lädt seine CSS-Datei selbst.

```sh
cd /volume1/docker/nasbrill
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 php vendor/bin/contao-console cache:clear --env=prod
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 php vendor/bin/contao-console assets:install public --env=prod
```

### Filter und Treffer

- **Alles:** getrennte Vorschauen für Musik, Geschichten und Lexikon. „Alle Treffer anzeigen“ öffnet die jeweilige Gruppe mit eigener Seitennavigation.
- **Musik:** alle Musikfelder oder gezielt Titel, Interpret, Album, Jahr bzw. Labelcode. Verwendung als Checkboxen: Hintergrundmusik, Wunderwerke, Musicbox von Cayo Coco. Mehrere Häkchen bedeuten ODER; ohne Häkchen werden alle Liedtypen berücksichtigt. Suchbegriff und Verwendungsfilter werden miteinander kombiniert.
- Ohne Suchbegriff kann eine der Musiksammlungen ausgewählt werden. Ohne Suchbegriff und ohne Verwendungsauswahl wird keine unbeschränkte Musikliste geladen.
- **Abenteuer & Lexikon:** optional nur Geschichten oder Lexikon sowie Abenteuernummer (nur für Geschichten). Die Abenteuernummer filtert weder Musik noch Lexikonartikel.
- Ein Musiktreffer entspricht einem gespielten Titel in einer konkreten Sendung. Dasselbe Stück kann daher mehrfach vorkommen; die Verwendungskennzeichnung bezieht sich auf den jeweiligen Sendungsnachweis. Die Werte entsprechen den schon in Auriga verwendeten `songtype`-IDs: 1 Musicbox, 2 Wunderwerk, 3 Hintergrundmusik.
- Die Filter sind einklappbar; aktive Filter bleiben als entfernbare Beschriftungen sichtbar. Vollständige Suchlinks enthalten Suchzustand und Pagination und haben Vorrang vor gespeicherten Einstellungen. Die Reiter sind Formularbuttons und übernehmen auch noch nicht abgesendete Eingaben.
- Bei aktivem Musikindex gilt die Wort- und Präfixsuche mit Tippfehlertoleranz. Beliebige Teilzeichenfolgen innerhalb eines Wortes und Satzzeichen können andere Ergebnisse als die SQL-Teilstringsuche liefern.
- Ein Ausfall von Meilisearch betrifft nur Geschichten/Lexikon; die Musiktreffer bleiben verfügbar. Fehler werden pro Ergebnisgruppe angezeigt.

Zum Prüfen: einen bekannten Interpreten suchen; dann Musik → Filter → Musicbox von Cayo Coco ohne Suchbegriff; mehrere Verwendungen kombinieren; Seite 2 und Zurück testen; einen alten DPI-Link öffnen und eine Geschichte über ihren Zeitabschnitt aufrufen.

Ab Version 1.4.40 werden Musiktreffer in allen Bereichen tabellarisch ausgegeben, auf schmalen Bildschirmen horizontal scrollbar. **Treffer pro Seite** bietet 10, 20, 50, 100 oder 1000 Einträge; mit **Übernehmen** wird wieder auf Seite 1 begonnen. Die Auswahl gilt für vollständige Trefferlisten aller Bereiche, bleibt in Links erhalten und ändert nicht die drei Vorschautreffer der Übersicht.

Ab Version 1.4.44 werden Suchbereich, Musikfeld, Musikverwendungen, Geschichten-/Lexikonfilter, Abenteuernummer und Seitengröße pro Frontendmodul in der Besuchersitzung gespeichert. Beim erneuten Öffnen ohne Suchparameter sind sie vorausgewählt. Suchbegriff und Seitennummer werden nicht gespeichert. Vollständige Suchlinks und alte DPI-Links bleiben unabhängig von gespeicherten Filtern. **Filter zurücksetzen** löscht die gespeicherte Auswahl und stellt Alles, alle Felder, keine Verwendungs-/Abenteuerfilter und 10 Treffer pro Seite wieder her; ein eingegebener Suchbegriff bleibt erhalten. Die Speicherung endet mit der Besuchersitzung und wird nicht geräteübergreifend synchronisiert.

### Sortierung ab 1.4.44

Musik: Spaltenüberschriften für Titel, Interpret, Album, Jahr, Labelcode, Sendung und Verwendung wechseln zwischen auf- und absteigender Sortierung. Cover und Musiktypen haben keinen eigenen Sortierschalter. Ein Wechsel beginnt auf Seite 1 und sortiert die vollständige Trefferliste vor dem Paging.

Abenteuer: Relevanz (Standard) oder Abenteuer-/Kapitelreihenfolge auf- bzw. absteigend; Stunde und Zeitmarke werden innerhalb eines Kapitels berücksichtigt. Lexikontreffer bleiben nach Relevanz sortiert. Beide Sortiereinstellungen werden mit den Sitzungsfiltern gespeichert und zurückgesetzt.

Nach dem Update einmal ohne `--dry-run` ausführen, damit Meilisearch die neuen Sortiereinstellungen übernimmt (unveränderte Dokumente werden nicht erneut hochgeladen):

```bash
sudo docker exec -u www-data -w /var/www/html nasbrill-web-1 php vendor/bin/contao-console auriga:search:index --env=prod
```

### Alle Treffer erreichen ab 1.4.46

Die bisherige Grenze von 1.000 Gesamttreffern für Geschichten und Lexikon entfällt. `auriga:search:index` setzt `pagination.maxTotalHits` bei jedem regulären Lauf auf die Anzahl der Dokumente des vollständigen Indexbestands (mindestens 1). Nach dem Update den Indexbefehl einmal ohne `--dry-run` ausführen. Die Einstellung wächst mit dem Bestand. Die Auswahl von bis zu 1.000 Treffern **pro Seite** bleibt unverändert; weitere Treffer sind über das Paging erreichbar. Breite Suchanfragen können mit größerem Bestand mehr Rechenzeit benötigen.
