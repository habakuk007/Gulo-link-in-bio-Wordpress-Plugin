# Administratorhandbuch

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Für Website-Administratoren, die Gulo Link-in-Bio installieren, absichern und erweitern. Die alltäglichen Einstellungen stehen im [Benutzerhandbuch](../../user/de/README.md); CSS-Anpassungen findest du in der [Styling-API](../../dev/styling.md) (auf Englisch).

## Inhalt

- [Voraussetzungen](#voraussetzungen)
- [Wer die Einstellungen ändern darf](#wer-die-einstellungen-ändern-darf)
- [Gespeicherte Daten](#gespeicherte-daten)
- [Sicherung, Migration und Zurücksetzen](#sicherung-migration-und-zurücksetzen)
- [Caching](#caching)
- [SEO-Plugins und Link-Vorschauen](#seo-plugins-und-link-vorschauen)
- [Filter des Plugins](#filter-des-plugins)
- [WordPress- und Drittanbieter-Hooks, die das Plugin nutzt](#wordpress--und-drittanbieter-hooks-die-das-plugin-nutzt)
- [Erscheinungsbild anpassen](#erscheinungsbild-anpassen)
- [Datenschutz und Netzwerkzugriff](#datenschutz-und-netzwerkzugriff)
- [Fehlerbehebung](#fehlerbehebung)

## Voraussetzungen

Die unterstützten WordPress- und PHP-Versionen stehen in der `readme.txt`. Das Plugin braucht keine zusätzlichen PHP-Erweiterungen, keinen Cronjob und keinen externen Dienst.

## Wer die Einstellungen ändern darf

Die Einstellungsseite (**Gulo Link-in-Bio** im Admin-Menü) und das Speichern sind durch zwei Berechtigungen geschützt, nicht durch `manage_options`:

| Berechtigung | Zugewiesen an | Was sie erlaubt |
|--------------|---------------|-----------------|
| `guloli_manage_settings` | Administrator, Redakteur | Die Einstellungsseite öffnen, speichern und den **Inhalt** bearbeiten: Profilname, Bio, Profilbild, die Liste der Links sowie die Social-Media-Icon-Zeile (ein oder aus) mit den Social-Media-Links. |
| `guloli_manage_design` | Administrator | Die **Design- und technischen** Optionen: die ausgewählte Seite, Profiltyp, Erscheinungsbild (Hintergrund: Verlauf, Einfarbig oder Bild; Button-Stil und -Farben, Profil-Textfarbe), „Links in einem neuen Tab öffnen“, Position, Größe, Stil, Farbe und Neuer-Tab-Option der Social-Media-Icons, Impressums- und Datenschutz-URL, `noindex` und Clean-Modus. |

Wer `guloli_manage_settings` hat, aber nicht `guloli_manage_design` (standardmäßig ein Redakteur), sieht das Inhaltsformular und darunter einen geschlossenen Abschnitt **Design- und technische Einstellungen (von Administratoren verwaltet)** mit den aktuellen Werten als schreibgeschütztem Text. Die Trennung wird beim Speichern auf dem Server durchgesetzt: Die Design- und technischen Werte bleiben wie gespeichert, auch wenn eine Anfrage andere enthält. Die Link-Liste gehört zum Inhalt und bleibt für Redakteure bearbeitbar.

Was mit den Berechtigungen passiert:

| Ereignis | Was mit der Berechtigung passiert |
|----------|-----------------------------------|
| Aktivierung | `guloli_manage_settings` wird den Rollen **Administrator** und **Redakteur** zugewiesen, `guloli_manage_design` nur dem **Administrator**. |
| Jeder Seitenaufruf (`init`) | Beide werden Administratoren erneut zugewiesen, falls eine fehlt, zum Beispiel nach einem Upgrade von einer älteren Version. Über den Filter `guloli_design_roles` ergänzte Rollen erhalten `guloli_manage_design`. |
| Deaktivierung | Beide werden allen Rollen entzogen. Redakteure verlieren den Zugriff, bis das Plugin wieder aktiviert wird. |
| Löschen (Deinstallation) | Beide werden allen Rollen entzogen. |

Um den Zugriff einer weiteren Rolle zu geben, füge ihr die Berechtigung hinzu, zum Beispiel in einem kleinen Plugin oder in der `functions.php` eines Child-Themes:

```php
add_action(
    'init',
    function () {
        $role = get_role( 'author' );
        if ( $role && ! $role->has_cap( 'guloli_manage_settings' ) ) {
            $role->add_cap( 'guloli_manage_settings' ); // Wird in der Datenbank gespeichert.
        }
    }
);
```

Hinweis: Beim Deaktivieren oder Löschen des Plugins werden beide Berechtigungen allen Rollen entzogen, auch eine selbst hinzugefügte. Um sie einer Rolle zu entziehen, während das Plugin aktiv bleibt, nutze `$role->remove_cap( 'guloli_manage_settings' )`.

Um Redakteuren den Zugriff zu entziehen, entferne die Berechtigung von der Rolle `editor`. Das Plugin weist sie bei der nächsten Aktivierung wieder zu, nicht bei jedem Seitenaufruf (beim Seitenaufruf wird `guloli_manage_settings` nur für Administratoren erneut geprüft).

Redakteure können den Inhalt der Link-in-Bio-Seite bearbeiten (Profilname, Bio, Bild, Links und Social-Media-Icons), aber nicht ihr Design. Die Seite selbst (Veröffentlichungsstatus, Vorlage, Löschen) ist eine normale WordPress-Seite und unterliegt den üblichen Seitenberechtigungen.

### Einer Rolle Design-Zugriff geben

Damit eine Rolle auch die Design- und technischen Einstellungen ändern kann, gib ihr zusätzlich zu `guloli_manage_settings` die Berechtigung `guloli_manage_design`. Mit einem Rollen-Editor-Plugin (zum Beispiel Members oder User Role Editor) hakst du beide Berechtigungen für die Rolle an. Im Code, zum Beispiel in einem kleinen Plugin oder in der `functions.php` eines Child-Themes:

```php
add_action(
    'init',
    function () {
        $role = get_role( 'editor' );
        if ( $role && ! $role->has_cap( 'guloli_manage_design' ) ) {
            $role->add_cap( 'guloli_manage_design' ); // In der Datenbank gespeichert.
        }
    }
);
```

`guloli_manage_design` allein öffnet die Einstellungsseite nicht; die Rolle braucht auch `guloli_manage_settings`.

Statt die Berechtigung selbst hinzuzufügen, kannst du die Rollen im Filter `guloli_design_roles` nennen (ab 1.1.0). Das Plugin weist ihnen dann `guloli_manage_design` zu, auch ohne erneute Aktivierung:

```php
add_filter(
    'guloli_design_roles',
    function ( $roles ) {
        $roles[] = 'editor';
        return $roles;
    }
);
```

Füge den Filter auf oberster Ebene eines Plugins oder der `functions.php` hinzu, nicht innerhalb eines späteren Hooks. Administratoren behalten die Berechtigung immer. Die Zuweisung wird in der Datenbank gespeichert: Eine Rolle aus dem Filter zu entfernen, entzieht ihr die Berechtigung nicht, nutze dafür `$role->remove_cap( 'guloli_manage_design' )`. Beim Deaktivieren oder Löschen des Plugins werden beide Berechtigungen allen Rollen entzogen.

## Gespeicherte Daten

Alle Daten liegen in zwei Zeilen der Tabelle `wp_options`. Benenne sie nicht um; beim Umbenennen gehen die gespeicherten Daten verloren.

| Option | Typ | Inhalt |
|--------|-----|--------|
| `guloli_settings` | Array | Seiten-ID, Profil, Farben, Hintergrund, Button-Stil, URLs für Rechtliches, SEO, Social-Icon-Reihe und die Social-Media-Links |
| `guloli_links` | JSON-String | Die Liste der Links und Überschriften: `title`, `url`, `active` (und `type` bei Überschriften); Zwischenüberschriften können eine `description` haben |

Das Plugin legt keine eigenen Tabellen und keine Post-Metadaten an und setzt weder Cookies noch Transients. Jeder Wert wird beim Speichern bereinigt und bei der Ausgabe maskiert.

## Sicherung, Migration und Zurücksetzen

Mit WP-CLI:

```bash
# Export
wp option get guloli_settings --format=json > guloli-settings.json
wp option get guloli_links > guloli-links.json

# Import auf einer anderen Website
wp option update guloli_settings --format=json < guloli-settings.json
wp option update guloli_links "$(cat guloli-links.json)"
```

Öffne nach dem Import einmal die Einstellungsseite und prüfe das Feld **Seite**: Die Seiten-ID der anderen Website ist meist falsch. Wähle die Seite dieser Website aus und speichere. Das Profilbild ist eine URL; lade das Bild auf der neuen Website erneut hoch oder korrigiere die URL.

Die Optionen sind Teil jeder Datenbanksicherung und jedes gängigen Werkzeugs für die Website-Migration. Beim Löschen des Plugins (nicht nur beim Deaktivieren) werden beide Optionen entfernt. Das Löschen entfernt weder deine Seiten noch die Bilder in der Mediathek.

Um auf die Standardwerte zurückzusetzen, ohne das Plugin zu löschen, lösche die Optionen und aktiviere das Plugin erneut:

```bash
wp option delete guloli_settings guloli_links
wp plugin deactivate gulo-link-in-bio && wp plugin activate gulo-link-in-bio
```

## Caching

Nach jedem Speichern leert das Plugin die zwischengespeicherte Kopie der gewählten Seite:

- den WordPress-Objekt-Cache des Beitrags,
- WP Super Cache, WP Rocket, W3 Total Cache und WP Fastest Cache (über deren PHP-Funktionen),
- LiteSpeed Cache (Action `litespeed_purge_post`) und Cache Enabler (Action `cache_enabler_clear_page_cache_by_post`).

Caches auf Serverebene (nginx-FastCGI-Cache, Varnish, Cloudflare und andere CDNs, Seiten-Caches des Hosters) werden nicht geleert. Leere sie nach einer Änderung oder nimm die Link-in-Bio-Seite vom Caching aus. Wenn sich die Auswahl unter **Seite** geändert hat, werden die alte und die neue Seite geleert.

Link-Vorschauen in sozialen Netzwerken werden von den Netzwerken selbst zwischengespeichert. Nach einer Änderung von Name, Bio oder Bild aktualisierst du die Vorschau mit dem Debugger oder dem Werkzeug zum erneuten Teilen des jeweiligen Netzwerks.

## SEO-Plugins und Link-Vorschauen

Das Plugin gibt nur auf der Link-in-Bio-Seite einen Titel, eine Beschreibung, ein Robots-Tag, Open-Graph- und Twitter-Card-Tags sowie einen JSON-LD-Block (`Person` oder `Organization`) aus. Es erkennt andere SEO-Plugins:

| Aktives Plugin | Verhalten |
|----------------|-----------|
| keines | Das Plugin gibt alles aus. |
| Yoast SEO | Yoast gibt die Tags aus; das Plugin übergibt Profilname, Bio und Bild an die Filter von Yoast und ergänzt `og:image:alt` und das JSON-LD. Werte, die du für die Seite in Yoast festlegst, haben Vorrang. |
| Rank Math, All in One SEO, SEOPress, The SEO Framework | Das Plugin gibt keine Robots-, Beschreibungs- und Social-Tags und kein JSON-LD aus, um Duplikate zu vermeiden. Setze „noindex“ und die Vorschauen in diesem Plugin. |
| Jetpack, Jetpack Social | Deren Open-Graph-Ausgabe wird auf der Link-in-Bio-Seite abgeschaltet. |

Für ein SEO-Plugin, das die Erkennung nicht kennt (zum Beispiel Slim SEO oder SmartCrawl), nutze den unten beschriebenen Filter `guloli_social_meta_seo_plugin`.

## Filter des Plugins

Eigene Actions gibt es nicht. Hier stehen die Filter, die die meisten Websites brauchen.

### `guloli_social_platforms`

Filtert den Katalog der Social-Media-Plattformen: die Liste unter **Plattform hinzufügen**, die auch zur Validierung und zum Zeichnen der Icons dient. Damit fügst du eine Plattform hinzu, entfernst unerwünschte Plattformen oder änderst einen Namen oder eine Farbe.

```php
apply_filters( 'guloli_social_platforms', array $platforms ): array
```

`$platforms` ist ein Array, dessen Schlüssel eine Plattform-ID ist (Kleinbuchstaben, Ziffern, `_` und `-`). Jeder Eintrag:

| Schlüssel | Typ | Bedeutung |
|-----------|-----|-----------|
| `name` | string | Bezeichnung in der Plattformliste (erforderlich; Einträge ohne Namen werden verworfen) |
| `group` | string | Eine von `mainstream`, `video`, `fediverse`, `messaging`, `creator`, `developer`, `music`, `writing`, `visual`, `shopping`, `universal`, `other`. Unbekannte Werte werden zu `other`. |
| `color` | string | Markenfarbe als 6-stelliger Hex-Wert, mit oder ohne `#`. Wird im Modus **Markenfarben** verwendet. Ungültige Werte werden zu `6b7280`. |
| `icon` | string | Dateiname ohne `.svg` in `assets/images/si/`. Standardmäßig die Plattform-ID. |
| `icon_file` | string | Absoluter Pfad zu deiner eigenen `.svg`-Datei. Es werden nur `<path>`-Elemente verwendet. |
| `protocols` | string[] | Erlaubte URL-Schemata, standardmäßig `http`, `https` (`mailto` für E-Mail). `javascript`, `data` und `vbscript` werden immer entfernt. |
| `placeholder` | string | Beispiel-URL, die im Eingabefeld angezeigt wird |
| `rel_me` | bool | Ob der Link ein weiteres Profil des Seiteninhabers ist (Standard `true`). `false` entfernt `rel="me"` und den `sameAs`-Eintrag; für Chats, Gruppeneinladungen, Kanäle und Feeds. |

Beispiele:

```php
// Eine Plattform mit eigenem Icon hinzufügen.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        $platforms['myforum'] = array(
            'name'        => 'My Forum',
            'group'       => 'messaging',
            'color'       => '0b7285',
            'icon_file'   => plugin_dir_path( __FILE__ ) . 'icons/myforum.svg',
            'placeholder' => 'https://forum.example.com/u/',
        );
        return $platforms;
    }
);

// Plattformen entfernen.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        unset( $platforms['twitter'], $platforms['facebook'] );
        return $platforms;
    }
);
```

Hinweise:

- Der Filter läuft bei jedem Aufruf, daher muss er schnell sein und darf `__()` nicht vor dem Hook `init` aufrufen (WordPress 6.7 und neuer warnen vor zu früh geladenen Übersetzungen). Füge deinen Filter früh hinzu, zum Beispiel bei `plugins_loaded`, erzeuge übersetzte Namen aber erst innerhalb der Callback-Funktion.
- Ein gespeicherter Link zu einer Plattform, die du später entfernst, wird nicht mehr angezeigt und beim nächsten Speichern der Einstellungen verworfen.
- Icons werden aus den erlaubten `<path>`-Daten als SVG-Sprite in die Seite eingebettet. Konturen, Verläufe und andere Formen in deiner Datei werden ignoriert; wandle sie daher zuerst in gefüllte Pfade um. Siehe [Social-Icons](../../dev/social-icons.md) (auf Englisch).

### `guloli_social_meta_seo_plugin`

Überschreibt das erkannte SEO-Plugin für die Social-Meta-Tags.

```php
apply_filters( 'guloli_social_meta_seo_plugin', string $detected ): string
```

| Rückgabewert | Wirkung |
|--------------|---------|
| `''` | Kein SEO-Plugin: Das Plugin gibt seine eigenen Tags aus |
| `'yoast'` | Wie Yoast SEO behandeln: Es wird nur `og:image:alt` ausgegeben |
| `'other'` | Keine Social-Tags und keine Robots-, Beschreibungs- oder JSON-LD-Ausgabe |

Jeder andere Wert wird ignoriert und der erkannte Wert verwendet.

```php
// Slim SEO oder SmartCrawl gibt die Tags aus: Duplikate verhindern.
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### `guloli_design_roles`

Filtert die Rollen, die `guloli_manage_design` erhalten (ab 1.1.0). `$roles` ist eine Liste von Rollen-Slugs, Standard `array( 'administrator' )`.

```php
apply_filters( 'guloli_design_roles', array $roles ): array
```

Ein Beispiel steht unter [Einer Rolle Design-Zugriff geben](#einer-rolle-design-zugriff-geben).

## WordPress- und Drittanbieter-Hooks, die das Plugin nutzt

Nützlich bei der Fehlersuche in einem Konflikt oder wenn du etwas aushängen willst.

| Hook | Zweck |
|------|-------|
| `template_include` | Lädt `templates/page-simple-bio-links.php` für die gewählte Seite. Hänge die Callback-Funktion des Plugins aus oder filtere später, um eine andere Vorlage zu verwenden (nicht unterstützt). |
| `wp_enqueue_scripts` | Lädt das Stylesheet und die Inline-Farbeigenschaften, nur auf der gewählten Seite |
| `wp_head` (Priorität 5) | Gibt Robots, Beschreibung, Open Graph, Twitter Card und JSON-LD aus |
| `wp_footer` | Gibt das SVG-Sprite der Social-Icons aus |
| `document_title_parts` | Setzt den Seitentitel aus dem Profilnamen |
| `admin_bar_menu` | Fügt für Benutzer mit der Berechtigung auf der gewählten Seite „Gulo Link-in-Bio bearbeiten“ hinzu |
| `plugin_action_links_<plugin>` | Fügt auf dem Bildschirm „Plugins“ den Link „Einstellungen“ hinzu |
| `option_page_capability_<group>` | Erlaubt Redakteuren das Speichern der Einstellungen (prüft `guloli_manage_settings`) |
| `update_option_guloli_settings` | Leert nach dem Speichern den Seiten-Cache |
| `jetpack_enable_open_graph` | Gibt auf der gewählten Seite `false` zurück |
| `wpseo_title`, `wpseo_opengraph_type`, `wpseo_opengraph_title`, `wpseo_robots`, `wpseo_metadesc`, `wpseo_opengraph_desc`, `wpseo_add_opengraph_additional_images`, `wpseo_twitter_card_type`, `wpseo_enhanced_slack_data`, `wpseo_breadcrumb_links` | Übergeben das Profil an Yoast SEO, nur wenn Yoast aktiv ist |

Auf eine Änderung der Einstellungen kannst du mit den Standard-Hooks von WordPress reagieren, zum Beispiel mit `update_option_guloli_settings` (Argumente: alter Wert, neuer Wert) oder `update_option_guloli_links`.

## Erscheinungsbild anpassen

- Nutze **Zusätzliches CSS** mit den dokumentierten Custom Properties und `lib-*`-Klassen: [Styling-API](../../dev/styling.md) (auf Englisch). Die Properties und Klassennamen bleiben stabil.
- Das Plugin hat kein eigenes CSS-Feld und keine Möglichkeit, die Vorlage zu überschreiben. Farben, Hintergrund und Button-Stil sind Einstellungen. Stil-Vorlagen (Erscheinungsbild) füllen diese Einstellungen nur im Formular aus; gespeichert wird erst beim Speichern, und es wird keine zusätzliche Option abgelegt.
- Die Seitenvorlage ignoriert den Seiteninhalt sowie Header, Footer und Seitenleisten des Themes. Page-Builder und Block-Inhalte auf dieser Seite werden nicht angezeigt.

## Datenschutz und Netzwerkzugriff

- Das Plugin setzt keine Cookies und betreibt kein Tracking und keine Analyse. (Das gilt für das Plugin auf deiner Website, nicht für diese Dokumentationsseite; sie hat eine eigene [Datenschutzerklärung](../../de/datenschutz.md).)
- Keine Anfrage an einen externen Host: keine Schriften, Skripte, Icons oder Bilder von einem CDN. Die Social-Icons sind im Plugin enthalten.
- Links zeigen auf die URLs, die du einträgst. Das Profilbild stammt aus deiner Mediathek oder von der URL, die du einträgst; ein Bild auf einem anderen Host lädt der Browser des Besuchers von diesem Host.
- Sicherheitsmeldungen: [SECURITY.md](../../../SECURITY.md). Die Schutzmaßnahmen sind im [Sicherheitsmodell](../../dev/security-model.md) (auf Englisch) beschrieben.

## Fehlerbehebung

| Problem | Was du prüfen kannst |
|---------|----------------------|
| Die Seite zeigt weiterhin das Layout des Themes | Wähle unter **Seite für Gulo Link-in-Bio** die Seite aus und speichere. Die Seite muss veröffentlicht sein. Leere Server- und CDN-Caches. |
| „Du hast keine Berechtigung, auf diese Seite zuzugreifen.“ bei einem Redakteur | Die Berechtigung `guloli_manage_settings` fehlt: Aktiviere das Plugin erneut oder füge der Rolle die Berechtigung hinzu (siehe oben). |
| Ein Redakteur kann Seite, Farben, rechtliche Links oder SEO-Einstellungen nicht ändern | Das sind Design- und technische Optionen. Sie brauchen `guloli_manage_design`, das standardmäßig nur Administratoren haben. Gib der Rolle die Berechtigung (siehe [Einer Rolle Design-Zugriff geben](#einer-rolle-design-zugriff-geben)). |
| Änderungen erscheinen nicht für Besucher | Ein Cache außerhalb von WordPress liefert die alte Seite aus; siehe [Caching](#caching). |
| Doppelte Tags im Seitenquelltext | Ein anderes Plugin gibt Open-Graph-Tags aus. Nutze den Filter `guloli_social_meta_seo_plugin` mit dem Rückgabewert `other` oder schalte die Tags im anderen Plugin ab. |
| Eine Social-Media-Plattform fehlt | Die Plattform ist nicht im Katalog. Wähle **Website** oder füge sie mit dem Filter `guloli_social_platforms` hinzu. |
| Ein Icon fehlt oder ist leer | Das SVG enthält keine `<path>`-Daten (es nutzt zum Beispiel `<circle>` oder Konturen). Wandle es in gefüllte Pfade um. |
| Einstellungen nach einer Neuinstallation verloren | Beim Löschen des Plugins werden die Optionen entfernt. Deaktiviere es stattdessen und bewahre eine Sicherung auf (siehe oben). |

Weitere Hilfe: [Support-Forum](https://wordpress.org/support/plugin/gulo-link-in-bio/) und [GitHub-Issues](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues).
