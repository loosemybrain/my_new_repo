=== Local Google Fonts Blocker ===
Contributors: local-privacy-team
Tags: gdpr, dsgvo, fonts, privacy, google fonts
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Blockiert Google-Fonts-Requests konsequent und ersetzt diese optional durch lokale Font-Dateien.

== Description ==
Local Google Fonts Blocker hilft dabei, externe Verbindungen zu `fonts.googleapis.com` und `fonts.gstatic.com` zu verhindern:

* Harte Blockierung von Google-Fonts URLs (enqueue + loader filter + resource hints)
* Optionales Umschreiben auf lokale CSS (`assets/css/local-fonts.css`)
* Optionaler Output-Buffer Fallback für hardcodierte `<link>`-Tags
* Optionale CSP-Header-Erweiterung
* Import von Fonts (ZIP Upload oder expliziter Admin-Import von Google Fonts CSS)
* Kein Frontend-Download, keine Cloud-Services

== Installation ==
1. Plugin-Verzeichnis `local-google-fonts-blocker` nach `/wp-content/plugins/` kopieren.
2. Plugin in WordPress aktivieren.
3. Unter **Einstellungen → Local Fonts** konfigurieren.

== Configuration ==
Standardkonfiguration (maximal sicher):
* Modus: **Umschreiben + Blockieren**
* Blocking aktiv
* Output-Buffer: aus
* CSP: aus
* Logging: aus

Empfohlene Schritte:
1. Lokale Fonts als ZIP hochladen (woff2/woff + optional css) oder per explizitem Import laden.
2. Font-Familien inkl. Weight/Style/Dateinamen hinterlegen.
3. `local-fonts.css` generieren.
4. Seite testen (Netzwerk-Tab: keine Google-Fonts Requests).

== DSGVO-Hinweis ==
Ziel des Plugins ist die Vermeidung externer Verbindungen zu Google Fonts. Die Verantwortung für die rechtmäßige Nutzung und Lizenzierung der lokal gehosteten Font-Dateien bleibt beim Website-Betreiber.

== Multisite ==
Aktuell speichert das Plugin Einstellungen pro Site (`options`). Das ist die kompatiblere Standardvariante für heterogene Netzwerke. Netzwerkweite zentrale Verwaltung kann später über `network_admin_menu` + `get_site_option` erweitert werden.

== Compatibility ==
* WordPress 6.x
* Klassische Themes und Block-Themes
* WooCommerce
* Typische Optimizer (z. B. Autoptimize)

== Troubleshooting ==
* Keine lokalen Fonts sichtbar: Font-Familien prüfen und `local-fonts.css` neu generieren.
* Hardcodierte Theme-Links bleiben bestehen: Output-Buffer Fallback aktivieren.
* Kein ZIP-Import: Prüfen, ob PHP `ZipArchive` verfügbar ist.

== Test Checklist ==
- [ ] Theme lädt Google Fonts via `wp_enqueue_style` → wird lokal ersetzt oder geblockt.
- [ ] Plugin hardcodiert Link-Tag im Header → Fallback-Buffer (wenn aktiviert) entfernt ihn.
- [ ] Resource hints preconnect/dns-prefetch auf Google Fonts → entfernt.
- [ ] Keine Requests zu `fonts.googleapis.com` / `fonts.gstatic.com` im Browser-Network-Tab.
- [ ] Plugin deaktivieren stellt Originalverhalten wieder her (keine Persistenz-Schäden am Frontend).

== FAQ ==
= Lädt das Plugin im Frontend Fonts von extern nach? =
Nein. Frontend-Anfragen zu Google Fonts werden blockiert.

= Ist CSP automatisch aktiv? =
Nein, standardmäßig deaktiviert (Kompatibilität). Kann in den Einstellungen aktiviert werden.

= Muss ich den Import nutzen? =
Nein. Du kannst Fonts vollständig manuell per ZIP hochladen.
