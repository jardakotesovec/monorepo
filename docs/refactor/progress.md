# Not tested with the real thing

A payment at PayPal, ORCID, Crossref, OpenAlex and the file of ROR (only answers as their documentation has them), a mail server, a large installation.

Locks are tested with a simulated second request (`ConcurrencyTest`), not with two at once.

Upgrades were tried with the test data of OJS, OMP and OPS from 3.1 to 3.6, in PostgreSQL, MySQL and MariaDB, with a database of 20,000
articles and 3 million rows of usage, and with broken and interrupted ones. Not tried: a copy of a real journal, press or server.

# Not done

- **Translations.** New texts exist only in English, and other languages show them in English. [for-translators.md](../shared-core/for-translators.md) counts them.
- **Themes.** The default theme and Eidos are there. Others have to be ported, see [themes.md](themes.md#porting-a-theme-of-version-3). Until then who had one has the default theme.
- **Plugins.** In OJS GROBID, the Lens viewer, the PKP Preservation Network and the plugin gallery have nothing in their place. Plugins from elsewhere have to be ported, see [plugins.md](plugins.md).
- **Institutions** are found by IPv4 address and domain, not by IPv6.
- **API tokens** may do everything their user may. There are none that can only read.
- **Export** as native XML leaves out the files of reviews and discussions, as before.
- **Articles without an issue** are in no manifest for LOCKSS and CLOCKSS, as before.
- **Images in texts** are never deleted, as before. Archives of files are written to the temporary directory first, which needs space.
- **Languages written from the right** were looked at in the browser in Arabic, by someone who does not read it.

What is waiting for an answer from people who know the workflow is in [decisions/README.md](decisions/README.md).
