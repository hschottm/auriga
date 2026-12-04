# Illustrationen für Abenteuer und Sendungen

## Einmalige Einrichtung

1. Die aktualisierte Auriga-Version installieren, die Datenbank über die Contao-Migration aktualisieren und die öffentlichen Bundle-Assets installieren. Dies ergänzt nur optionale Felder in `tl_adventure`. Es werden keine vorhandenen Inhalte umgeschrieben.
2. Im Modul **Sendungsliste** und im Modul **Sendung** denselben **Archivordner** auswählen, zum Beispiel `files/auriga/archiv`. Gemeint ist der Ordner, der `ptw` enthält, nicht `ptw` selbst. Der vorhandene Archivordner der Sendungsliste wird wiederverwendet.
3. Die bestehenden Bootstrap-Templates können weiterverwendet werden, sofern sie die Bundle-Templates erweitern und nicht den gesamten `content`-Block ersetzen. Die neuen Köpfe werden automatisch eingebunden. Individuelle Kopien des vollständigen alten Templates müssen aktualisiert werden. Der neue Block `adventure_header` erlaubt eigene Anpassungen.
4. Die breite Artikelstruktur beibehalten, siehe `content/adventure-layout.html`. Auf der Sendungsseite das vorhandene Sendungsmodul ebenfalls in einer `col-12` belassen. Kein zusätzliches Bild-Inhaltselement einfügen, sonst würde die Illustration doppelt erscheinen.
5. Produktionscache leeren. Das zusätzliche CSS wird automatisch nur bei vorhandener Illustration geladen; keine CSS-Kopie im Artikel erforderlich.

## Bilder abenteuerweise ergänzen

Feste Konvention, ohne Eintrag in der Contao-Dateidatenbank für jedes neue Bild:

```text
files/auriga/archiv/ptw/084/ptw_084.webp
files/auriga/archiv/ptw/085/ptw_085.webp
```

Auf dem bisherigen NAS-Mount entspricht das `archiv/ptw/084/ptw_084.webp`.
Die Nummer stammt aus der Abenteuernummer, nicht der Datenbank-ID.
Es wird genau dieser Dateiname geprüft, keine rekursive Verzeichnissuche durchgeführt.
Nach Ergänzen oder Ersetzen eines Bildes gegebenenfalls den Contao-Seitencache leeren.

Optional kann im Abenteuer unter **Illustration** eine andere JPG-, PNG- oder WebP-Datei ausgewählt werden. Diese hat Vorrang. Fehlt sie oder ist sie ungültig, wird die konventionelle Datei versucht. Fehlt auch diese, bleibt die bisherige Darstellung von Titel und Beschreibung erhalten.

**Bildfokus** (links / Mitte / rechts) steuert den Ausschnitt. **Alternativtext** beschreibt ein inhaltlich relevantes Motiv kurz; bei rein dekorativer Illustration leer lassen. Beides kann auch bei automatisch gefundenen Bildern eingestellt werden, ohne eine Datei auszuwählen.

Die Illustrationen sind öffentlich sichtbare Seitengestaltung. Contao erzeugt dafür gecachte Bildableitungen mit maximal 1600 bzw. 640 Pixeln Breite; die Quelldatei darf im geschützten Archiv bleiben. Die Zugriffsregeln für MP3s werden nicht geändert. Die erste Berechnung eines Bildes kann zusätzliche Zeit benötigen, danach greift der Bildcache.

## Darstellung

- Abenteuerübersicht: Panorama, weißer Text mit einem weichen, lokal begrenzten Verlauf von links unten.
- Sendung: kompakter Kopf, Text links und Illustration rechts; bestehende Kapitelnavigation darunter.
- Unter 768 CSS-Pixeln: beide Varianten mit dunklem Titel und Beschreibung auf hellem Grund oben, darunter das Bild im Format 2:1. Lange Titel dürfen umbrechen.
- Ohne Bild: bisherige Kopfansicht, unveränderte Player und Tabellen.

## Vorgabe für die Motiverstellung

Die vollständige Transkription des jeweiligen Abenteuers lesen und daraus prägende Schauplätze, Gegenstände und Stimmung ableiten. Keine ungeprüften Details aus einer einzelnen Folge verallgemeinern; keine entscheidenden Wendungen illustrieren. Pro Abenteuer ein Motiv, ohne eingebrannten Titel und ohne erfundene Porträts wiederkehrender Figuren.

Empfohlenes Ausgangsformat: 2400 × 1200 Pixel, WebP. Hauptmotiv eher rechts, ruhige Fläche links, wichtige Objekte nicht unmittelbar an den Rand setzen. Das Bild muss sowohl als breites Panorama als auch im kompakteren Ausschnitt funktionieren. Die Lesbarkeit der weißen Schrift wird durch CSS gesichert und hängt nicht allein vom Motiv ab.

## Stand der Auslieferung

Basisfunktion ab Release 1.4.33; separate Compact-Illustrationen und überarbeitete Darstellung ab 1.4.34. Die Installation auf dem NAS erfolgt separat. Es wurden noch keine endgültigen Abenteuerillustrationen im Archiv angelegt. Die vorigen Mockups sind Layoutstudien und keine fertigen Quelldateien.

## Separate Aquarellvariante für Sendungsseiten

Optional `ptw/NNN/ptw_NNN_compact.webp` mit transparenten gemalten Rändern ablegen. Das Sendungsmodul bevorzugt diese gegenüber der automatisch gefundenen Panoramadatei. Eine manuelle Bildzuweisung bleibt vorrangig. Ohne zweite Datei wird weiterhin das Panorama verwendet. CSS schneidet keine künstlichen Ränder mehr aus. Bereits eingebundene ältere Compact-Overrides ersetzen, damit ihre Polygonmaske nicht weiter greift.
