# Schemas of DOAJ

- `doajArticles.xsd`: <http://doaj.org/static/doaj/doajArticles.xsd>
- `iso_639-2b.xsd`: <http://www.doaj.org/static/doaj/iso_639-2b.xsd>, downloaded 2026-12-09. The first one imports it.

`Pkp\Core\Xml\XmlDocument::schemaErrors()` looks for them here by their file names, so an export is checked without asking DOAJ.
