# Not tested with the real thing

A payment at PayPal, ORCID, Crossref, OpenAlex and the file of ROR (only answers as their documentation has them), a mail server, a large installation.

Locks are tested with a simulated second request (`ConcurrencyTest`), not with two at once.

`ojs:upgrade` was tried on a copy of one small 3.6 development database (PostgreSQL, 20 submissions): the content of all
old columns stays the same, except the texts of default emails, sessions, and search texts of what is not published. The
same with these data in the tables of a 3.6 on MySQL 9.4, where it was also stopped at some 40 places and started again. The
new application found the files. Not tried: a large one, MariaDB, data with much that is broken.

# Not done

- **Translations.** Some 1,300 of the 7,400 texts are new and exist only in English, most of them in the editorial interface. Other languages show those in English.
- **Themes.** Only Eidos is there. Journals with the Default Theme, Bootstrap or Default Manuscript get Eidos, without their choice of fonts. Child themes have to be written again as Blade.
- **Plugins.** GROBID, the Lens viewer, the PKP Preservation Network and the plugin gallery have nothing in their place. Plugins from elsewhere have to be ported, see [plugins.md](plugins.md).
- **Institutions** are found by IPv4 address and domain, not by IPv6.
- **API tokens** may do everything their user may. There are none that can only read.
- **Export** as native XML leaves out the files of reviews and discussions, as before.
- **Articles without an issue** are in no manifest for LOCKSS and CLOCKSS, as before.
- **Images in texts** are never deleted, as before. Archives of files are written to the temporary directory first, which needs space.
- **Languages written from the right** were looked at in the browser in Arabic, by someone who does not read it.

What is waiting for an answer from people who know the workflow is in [decisions/README.md](decisions/README.md).
