# Gulo Link-in-Bio: Benutzerhandbuch

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Gulo Link-in-Bio macht aus einer WordPress-Seite eine Link-in-Bio-Seite: dein Foto, ein kurzer Text, eine Liste von Buttons und eine Reihe mit Social-Media-Icons. Das Plugin ist kostenlos, nutzt kein Tracking und lädt nichts von externen Servern.

## Inhalt

- [Erste Schritte](#erste-schritte)
- [Wer was ändern darf](#wer-was-ändern-darf)
- [Profil](#profil)
- [Erscheinungsbild](#erscheinungsbild)
- [Links und Überschriften](#links-und-überschriften)
- [Blogbeiträge](#blogbeiträge)
- [Social-Media-Links](#social-media-links)
- [Rechtliches](#rechtliches)
- [SEO](#seo)
- [Caching, SEO-Plugins und Übersetzungen](#caching-seo-plugins-und-übersetzungen)
- [Für Administratoren](#für-administratoren)
- [FAQ und Support](#faq-und-support)

## Erste Schritte

1. Installiere das Plugin: Gehe in WordPress zu **Plugins → Installieren**, suche nach „Gulo Link-in-Bio“ und klicke auf **Jetzt installieren** und **Aktivieren**. Für eine manuelle Installation lädst du die ZIP-Datei unter **Plugins → Installieren → Plugin hochladen** hoch.
2. Lege eine Seite an: **Seiten → Erstellen**, vergib einen Titel (zum Beispiel „Links“) und veröffentliche sie. Der Inhalt der Seite wird ignoriert; das Plugin zeigt sein eigenes Layout.
3. Öffne **Gulo Link-in-Bio** im Admin-Menü. Administratoren und Redakteure können sie öffnen; was jede Rolle ändern darf, steht unter [Wer was ändern darf](#wer-was-ändern-darf). Der Link **Dokumentation** oben auf der Seite öffnet diese Anleitung.
4. Wähle im Abschnitt **Seite für Gulo Link-in-Bio** unter **Seite** deine Seite aus. Dieses Feld können nur Administratoren ändern; Redakteure sehen die gewählte Seite in einer schreibgeschützten Übersicht.
5. Fülle die übrigen Abschnitte aus (siehe unten) und klicke auf **Einstellungen speichern**.
6. Klicke auf **Seite ansehen**, um das Ergebnis zu sehen. Die Seite muss veröffentlicht sein.

Die gewählte Seite ersetzt das Theme-Layout. Es kann immer nur eine Seite eine Link-in-Bio-Seite sein.

## Wer was ändern darf

Die Einstellungsseite kennt zwei Zugriffsstufen:

| Rolle | Was die Rolle tun kann |
|-------|------------------------|
| Administrator | Alles: alle Abschnitte dieser Anleitung. |
| Redakteur | Den Inhalt bearbeiten: **Name**, **Bio / Untertitel**, **Profilbild-URL**, die Liste der **Links** und die Social-Media-Icons (Zeile ein- oder ausschalten und die Liste deiner Social-Media-Links verwalten). Unter dem Inhalt sehen Redakteure einen geschlossenen Abschnitt **Design- und technische Einstellungen (von Administratoren verwaltet)**. Wenn du ihn öffnest, siehst du eine kleine Vorschau der Seite und die aktuellen Werte als Text, gegliedert wie die Abschnitte der Administratoren. Es stehen nur Werte da, die gelten: bei einem Bild-Hintergrund zum Beispiel das Bild, seine Überlagerung und die Ersatzfarbe statt der Verlaufsfarben. Es gibt nichts zu bearbeiten. Redakteure können wie gewohnt speichern und **Seite ansehen** nutzen. |

Nur Administratoren können die Design- und technischen Einstellungen ändern: die Auswahl der **Seite**, den **Profiltyp**, alles unter **Erscheinungsbild**, **Links in einem neuen Tab öffnen**, Position, Größe, Stil, Farbe und Neuer-Tab-Option der Social-Media-Icons, die **Rechtliches**-URLs, **noindex** und den **Clean-Modus**. Die Abschnitte nur für Administratoren sind unten gekennzeichnet. Wenn ein Redakteur speichert, bleiben diese Werte genau so, wie ein Administrator sie gesetzt hat.

Wenn ein Redakteur eine Design-Einstellung ändern soll, bitte einen Administrator darum, oder lies in der [Administrator-Anleitung](../../admin/de/README.md#wer-die-einstellungen-ändern-darf), wie du der Rolle Design-Zugriff gibst.

So sieht ein Redakteur die Seite: die Inhaltsfelder und ganz unten den geschlossenen Abschnitt **Design- und technische Einstellungen (von Administratoren verwaltet)** (in der englischen Oberfläche: „Design & technical settings“).

![Screenshot: Ansicht des Redakteurs auf der Einstellungsseite mit den Inhaltsabschnitten, der Liste der Social-Media-Links und dem geschlossenen Abschnitt „Design & technical settings“ über den Schaltflächen „Save Settings“ und „View page“ (Oberfläche auf Englisch)](../images/settings-editor.png)

## Profil

*Redakteure können Name, Bio und Bild ändern. Der **Profiltyp** ist nur für Administratoren.*

| Einstellung | Wirkung |
|-------------|---------|
| Profiltyp | **Person** oder **Organisation** (Verein, Kirche, Firma, Band …). Suchmaschinen und soziale Netzwerke nutzen das, um die Seite zu beschreiben. |
| Name | Wird als Hauptüberschrift angezeigt. |
| Bio / Untertitel | Ein kurzer Text unter dem Namen. |
| Profilbild-URL | Mit **Bild auswählen** wählst du ein Bild aus der Mediathek, mit **Entfernen** löschst du es. Den Alternativtext pflegst du in der Mediathek; die Seite verwendet ihn als Bildbeschreibung. |

![Screenshot: Profil-Einstellungen mit Seitenauswahl sowie den Feldern Name, Bio und Bild (Oberfläche auf Englisch)](../images/settings-profile.png)

## Erscheinungsbild

*Nur für Administratoren.*

| Einstellung | Wirkung |
|-------------|---------|
| Hintergrund | **Verlauf** (zwei Farben unter Verlaufsstart und Verlaufsende), **Einfarbig** (Hintergrundfarbe) oder **Bild** (ein Bild aus der Mediathek, siehe unten). |
| Profil-Textfarbe | Farbe von Name und Bio. Wähle eine Farbe mit genug Kontrast zum Hintergrund. |
| Button-Stil | **Ausgefüllt** oder **Glas (mattiert)**. |
| Button-Farben | Button-Hintergrund und Button-Text. |

![Screenshot: Einstellungen zum Erscheinungsbild mit ausgewähltem Bild-Hintergrund (Select Background Image, Vorschau und Hinweis zur Überlagerung), darunter Textfarbe, Button-Stil und Button-Farben (Oberfläche auf Englisch)](../images/settings-appearance.png)

**Stil-Vorlagen:** Klicke oben im Bereich „Erscheinungsbild“ auf **Dunkel**, **Hell**, **Minimal**, **Farbenfroh** oder **Glas**, um Hintergrund-, Text- und Button-Einstellungen in einem Schritt auszufüllen. Eine Vorlage füllt nur die Felder darunter aus und speichert nichts. Prüfe das Ergebnis, ändere beliebige Werte und klicke auf **Einstellungen speichern**, um es zu behalten. Eine Vorlage setzt einen Verlauf oder eine einfarbige Fläche als Hintergrund und ersetzt dadurch im Formular die Auswahl „Bild“; das gewählte Bild bleibt erhalten und ist wieder da, sobald du erneut **Bild** wählst. Alle Vorlagen halten einen Textkontrast von mindestens 4,5:1 ein.

![Screenshot: Einstellungen zum Erscheinungsbild mit den Stil-Vorlagen Dunkel, Hell, Minimal, Farbenfroh und Glas, angewendeter Vorlage „Colorful“ mit Bestätigungsmeldung, darunter die ausgefüllten Felder für Hintergrund, Textfarbe, Button-Stil und Button-Farben (Oberfläche auf Englisch)](../images/settings-presets.png)

**Bild**-Hintergrund: Klicke auf **Hintergrundbild auswählen**, um ein Bild aus der Mediathek zu wählen, oder auf **Entfernen**, um es zu entfernen. Das Plugin legt eine dunkle oder helle Überlagerung über das Bild, damit der Profiltext lesbar bleibt; die Überlagerung stellst du nicht selbst ein. Das Feld **Hintergrundfarbe** bleibt unter dem Bild sichtbar: Diese Farbe erscheint, solange das Bild lädt, und ersetzt es, wenn das Bild fehlt oder nicht mehr gültig ist. Ist deine Profil-Textfarbe ein mittlerer Ton, kann keine Überlagerung sie auf jedem Bild lesbar halten, und die Einstellungsseite zeigt eine Warnung; wähle dann eine hellere oder dunklere Textfarbe.

Tipp: Halte einen Textkontrast von mindestens 4,5:1 ein, damit alle die Seite lesen können. Weitere Anpassungen findest du in der [Styling-API](../../dev/styling.md) (auf Englisch).

## Links und Überschriften

*Für Redakteure und Administratoren. **Links in einem neuen Tab öffnen** ist nur für Administratoren.*

Der Abschnitt **Links** enthält die Buttons deiner Seite.

- **Link hinzufügen** fügt eine Zeile mit Titel und URL hinzu.
- **Überschrift hinzufügen** fügt eine Textüberschrift hinzu, die Links gruppiert. Eine Überschrift wird nur angezeigt, wenn danach ein sichtbarer Link folgt.
- Ziehe eine Zeile (am Ziehgriff), um die Reihenfolge zu ändern.
- Mit den Pfeil-Buttons nach oben und unten in einer Zeile änderst du die Reihenfolge ohne Ziehen, zum Beispiel per Tastatur oder mit einem Screenreader.
- Entferne das Häkchen bei **Aktiv**, um einen Link oder eine Überschrift auszublenden, ohne sie zu löschen.
- **Entfernen** löscht eine Zeile nach einer Rückfrage.
- **Links in einem neuen Tab öffnen** legt fest, wie sich die Buttons öffnen. Links, die in einem neuen Tab öffnen, werden Screenreadern so angesagt.

![Screenshot: Links-Einstellungen mit der Liste der Link-Buttons sowie „Add Link“ und „Add Heading“ (Oberfläche auf Englisch)](../images/settings-links.png)

## Blogbeiträge

*Redakteure können den Abschnitt ein- oder ausschalten sowie die Anzahl der Beiträge und die Überschrift festlegen. **Links zu Blog-Beiträgen in einem neuen Tab öffnen** ist nur für Administratoren.*

Der Abschnitt **Blog-Beiträge** zeigt deine neuesten Blogbeiträge als Link-Buttons unter deinen Links. Neue Beiträge erscheinen automatisch.

| Einstellung | Was sie bewirkt |
|-------------|-----------------|
| Blog-Bereich | Die neuesten Blogbeiträge ein- oder ausblenden. |
| Anzahl der Beiträge | Von 1 bis 20. Die neuesten Beiträge stehen oben. |
| Überschrift des Bereichs | Die Überschrift über den Beiträgen. Leer lassen, um „Blog“ zu verwenden. |
| Beitragslinks | Die Beitragslinks in einem neuen Tab öffnen (nur Administratoren). |

![Screenshot: Einstellungen für Blogbeiträge mit Schalter, Anzahl der Beiträge, Abschnittsüberschrift und Neuer-Tab-Option (Oberfläche auf Englisch)](../images/settings-blog.png)

## Social-Media-Links

*Redakteure können die Icon-Zeile ein- oder ausschalten und die Liste der Social-Media-Links verwalten. Position, Icon-Größe, Icon-Stil, Icon-Farbe und die Neuer-Tab-Option sind nur für Administratoren.*

Der Abschnitt **Social-Media-Links** zeigt deine Profile als kompakte Icon-Reihe. Es erscheinen nur Plattformen mit einer URL.

| Einstellung | Wirkung |
|-------------|---------|
| Social-Icons | Schaltet die Icon-Reihe ein oder aus. |
| Position | **Unter dem Profilfoto** oder **Unter den Hauptlinks**. |
| Icon-Größe | Klein, Mittel oder Groß. |
| Icon-Farbe | **Einfarbig (passend zur Textfarbe)**, **Markenfarben** oder **Eigene Farbe**. |
| Links | Die Icons in einem neuen oder im selben Tab öffnen. |

![Screenshot: Einstellungen für Social-Media-Links mit Optionen der Symbolleiste und Liste (Oberfläche auf Englisch)](../images/settings-social.png)

Wähle unter **Plattform hinzufügen** eine Plattform und trage ihre Profil-URL in die Liste **Deine Social-Media-Links** ein. Ziehe Zeilen oder nutze die Verschieben-Buttons für die Reihenfolge. Entferne das Häkchen bei **Anzeigen**, um ein Icon auszublenden, ohne es zu löschen. Zeilen ohne URL werden nicht gespeichert. Alle Icons sind im Plugin enthalten; die Quellen stehen unter [Social icons](../../dev/social-icons.md) (auf Englisch).

## Rechtliches

*Nur für Administratoren.*

Unter **Rechtliches** trägst du die URL deines Impressums und deiner Datenschutzerklärung ein. Sie erscheinen im Footer über „Bereitgestellt von“. Lass ein Feld leer, um den Link auszublenden. In manchen Ländern, zum Beispiel in Deutschland, ist ein Impressum gesetzlich vorgeschrieben; lass dich bei Bedarf rechtlich beraten.

## SEO

*Nur für Administratoren.*

![Screenshot: Rechtliches, SEO sowie die Schaltflächen „Save Settings“ und „View page“ (Oberfläche auf Englisch)](../images/settings-legal-seo.png)

Standardmäßig kann die Seite in Suchergebnissen erscheinen, und das Plugin ergänzt Titel, Beschreibung und Vorschau-Tags für soziale Netzwerke (Open Graph und Twitter Card). Damit die Seite nicht bei Google und Bing erscheint, aktiviere unter **SEO** die Option **Diese Seite von Suchmaschinen ausschließen (noindex)**.

Unter **Leistung** verhindert **Clean-Modus**, dass die Styles und Skripte anderer Plugins und des Themes auf dieser Seite geladen werden; nur die Dateien dieses Plugins und die Admin-Leiste bleiben. Schalte den Modus aus, wenn Analytics oder ein Einwilligungstool nicht mehr funktioniert. Er ist standardmäßig ausgeschaltet.

## Caching, SEO-Plugins und Übersetzungen

- **Caching-Plugins:** Beim Speichern leert das Plugin die Seite in WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache und Cache Enabler. Bei einem anderen Caching-Plugin leerst du den Cache der Seite nach dem Speichern selbst.
- **Yoast SEO:** Das Plugin nutzt die eigenen Filter von Yoast, es entstehen keine doppelten Tags. Ein in Yoast für die Seite gesetzter Titel, eine Beschreibung oder ein Social-Bild haben Vorrang.
- **Andere SEO-Plugins** (Rank Math, AIOSEO, SEOPress, The SEO Framework): Das Plugin gibt dann keine eigenen Robots-, Beschreibungs- und Structured-Data-Tags aus. Setze „noindex“ stattdessen in diesem Plugin.
- **Übersetzungen:** Das Plugin gibt es auf Englisch, Deutsch (du und Sie), Französisch, Spanisch, Ukrainisch und Chinesisch (vereinfacht und traditionell). Es folgt der Website-Sprache unter **Einstellungen → Allgemein**. Hilf bei der Übersetzung auf [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/).

## Für Administratoren

Rollen und Berechtigung, gespeicherte Daten, Backup, Caching, Umgang mit SEO-Plugins und Filter wie `guloli_social_platforms`, `guloli_social_meta_seo_plugin` und `guloli_design_roles` stehen im [Administrator-Handbuch](../../admin/de/README.md).

## FAQ und Support

**Ersetzt es mein Theme?** Nur auf der einen gewählten Seite. Alle anderen Seiten behalten dein Theme.

**Setzt es Cookies?** Nein. Es setzt keine Cookies und lädt keine Schriften, Skripte oder Bilder von fremden Servern.

**Ist es kostenlos?** Ja, es gibt keine Bezahlversion. Du kannst die Entwicklung mit dem Spenden-Link in den Einstellungen unterstützen.

**Was passiert bei der Deinstallation?** Beim Deaktivieren bleiben deine Einstellungen erhalten. Beim Löschen des Plugins werden die gespeicherten Einstellungen und die Berechtigungen entfernt, die das Plugin Administratoren und Redakteuren gegeben hat. Deine Seiten und hochgeladenen Bilder bleiben.

**Wo bekomme ich Hilfe?** Frage im [Support-Forum](https://wordpress.org/support/plugin/gulo-link-in-bio/). Melde Fehler und Wünsche als [Issues auf GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues). Sicherheitsprobleme meldest du privat, wie in [SECURITY.md](../../../SECURITY.md) beschrieben.
