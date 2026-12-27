# Changelog

## 1.0.1 (2026-12-27)

- Norway (`NO`) and Tunisia (`TN`) added to the country setting.
- Norwegian: a site language `nb` or `nn` is sent to Yatmo as `NO` (Norwegian Bokmål).

## 1.0.0 (2026-10-02)

- Fluid ViewHelpers `yatmo:map` (iframe plugin), `yatmo:text` (server-rendered, indexable neighbourhood text) and `yatmo:pois` (nearest places with travel times).
- Location by coordinates or by address (geocoded by Yatmo and cached 90 days).
- Extension settings: keys, country, language (follows the site language when empty), cache duration, map defaults (layout, zoom, style, colour, marker, panels), text defaults.
- Dedicated `yatmo_map` cache (database backend, flushed with the pages group).
- TYPO3 12.4, 13.4 and 14, PHP 8.1 to 8.5, no dependency beyond TYPO3 core.
