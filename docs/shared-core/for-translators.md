# For translators

What is left to translate in OJS, OMP and OPS, as counted on 2026-12-28. English is complete in all three. A text without a translation is shown in English.

    node --no-warnings packages/core/resources/js/build/countTranslations.mjs        # the table below
    node --no-warnings packages/core/resources/js/build/countTranslations.mjs de     # the messages behind one row

Every translation of 3.6 whose English text is still the same is here, except those that speak of journals in a press or on a server, or that have a variable which English does not have.

## New texts

500 texts are new since 3.6 and only in English: 84 of the settings (`manager.*`), 58 of the import and export plugins, 43 of the administration, 37 of accounts and passwords, 35 of submissions. 853 more were new in 3.6 itself and have no translation there either: structured references (`submission.citations.*`), funders, data citations, media files, open reviews, the default theme.

## To look at again

They are marked `#, fuzzy` in the files, and Weblate shows them as "needs editing". Readers see them all the same, as in 3.6.

**French** (`fr`, `fr_CA`): some 70 texts of the core said "la revue" or "un article" where English says neither, which was wrong in a press and on a server. The word was left out or replaced by a general one ("Cet article a été enregistré" is now "Cet élément a été enregistré"), and the text was marked. Please read them once.

**Other languages:** the last two columns count the texts of a press and of a server that seem to speak of journals or articles where English does not. They are as in 3.6. The script looks for the words that the language has for `context.context` and `article.article`, so it is wrong where a language has one word for "article" and "submission", as Slovenian and Turkish. These languages need somebody who speaks them.

**Removed**, because the English text says something else today than the translation: `form.invalidImage`, `editor.review.readConfirmation`, `manager.emails.resetAll.message`, `settings.roles.removeText`, `manager.reviewForms.confirmActivate`, `editor.submission.addStageParticipant.form.reviewerWarning`, `manager.navigationMenus.{subscriptions,privacyStatement}.conditionalWarning`, `notification.type.editorialReminder`, `editor.submission.decision.revertDecline.description`, `manager.setup.workflow.reviewerSuggestionsHelp.description`, `user.affiliations.error.rorApiUnavailable`, and `publication.datePublished.description` on a server. Three `orcid.*.name` had the name of the message as their text.

## By language

The columns of the applications count the messages without a translation; behind the name is how many are shown.

| | OJS (4881) | OMP (4274) | OPS (3933) | To look at again | Journals in OMP | In OPS |
|---|--:|--:|--:|--:|--:|--:|
| Aragonese `an` | 2867 | 2929 | 2613 | 30 | 4 | 5 |
| Arabic `ar` | 1398 | 1554 | 1295 | 47 | 15 | 15 |
| Azerbaijani `az` | 2010 | 2170 | 1860 | 624 | 81 | 90 |
| Belarusian `be` | 4716 | 4219 | 3863 | 15 | 0 | 0 |
| Bulgarian `bg` | 1351 | 1098 | 1055 | 39 | 21 | 16 |
| Bosnian (Latin) `bs_Latn` | 3579 | 3520 | 3183 | 92 | 13 | 18 |
| Catalan `ca` | 2180 | 1932 | 2011 | 122 | 19 | 16 |
| Central Kurdish `ckb` | 3312 | 3379 | 3061 | 158 | 26 | 29 |
| Montenegrin `cnr` | 3512 | 3453 | 3103 | 11 | 4 | 8 |
| Czech `cs` | 1346 | 1094 | 1049 | 38 | 19 | 17 |
| Danish `da` | 1339 | 1102 | 1273 | 38 | 16 | 13 |
| German `de` | 1386 | 1120 | 1047 | 43 | 9 | 9 |
| Lower Sorbian `dsb` | 4876 | 4269 | 3928 | 0 | 0 | 0 |
| Greek `el` | 1717 | 1615 | 1533 | 114 | 23 | 18 |
| Esperanto `eo` | 4878 | 4274 | 3933 | 0 | 0 | 0 |
| Spanish `es` | 1384 | 1130 | 1165 | 79 | 15 | 14 |
| Mexican Spanish `es_MX` | 4583 | 4151 | 3822 | 13 | 0 | 0 |
| Estonian `et` | 3823 | 3928 | 3607 | 18 | 1 | 3 |
| Basque `eu` | 1408 | 1619 | 1333 | 48 | 17 | 17 |
| Persian `fa` | 2764 | 2720 | 2581 | 95 | 80 | 91 |
| Finnish `fi` | 1489 | 1218 | 1272 | 53 | 41 | 33 |
| French `fr` | 1346 | 1112 | 1276 | 68 | 0 | 0 |
| Canadian French `fr_CA` | 1494 | 1439 | 1299 | 378 | 0 | 0 |
| Scottish Gaelic `gd` | 4155 | 3618 | 3524 | 135 | 3 | 1 |
| Galician `gl` | 2476 | 2229 | 2306 | 89 | 14 | 11 |
| Hebrew `he` | 3760 | 3512 | 3168 | 62 | 4 | 2 |
| Hindi `hi` | 3564 | 3523 | 3166 | 91 | 10 | 15 |
| Croatian `hr` | 1608 | 1331 | 1468 | 53 | 19 | 20 |
| Upper Sorbian `hsb` | 4807 | 4233 | 3885 | 0 | 0 | 0 |
| Hungarian `hu` | 1919 | 1585 | 1725 | 73 | 62 | 61 |
| Armenian `hy` | 1460 | 1622 | 1345 | 34 | 10 | 9 |
| Indonesian `id` | 1466 | 1214 | 1356 | 52 | 43 | 39 |
| Icelandic `is` | 2717 | 2626 | 2294 | 85 | 22 | 20 |
| Italian `it` | 2025 | 1823 | 1897 | 97 | 53 | 45 |
| Japanese `ja` | 1823 | 1933 | 1644 | 59 | 17 | 21 |
| Georgian `ka` | 2267 | 2326 | 2036 | 136 | 19 | 17 |
| Kabyle `kab` | 4783 | 4232 | 3894 | 0 | 0 | 0 |
| Kazakh `kk` | 2363 | 2434 | 2119 | 150 | 15 | 18 |
| Korean `ko` | 4575 | 4159 | 3802 | 24 | 1 | 1 |
| Kyrgyz `ky` | 1377 | 1092 | 1036 | 28 | 4 | 2 |
| Lithuanian `lt` | 1522 | 1686 | 1388 | 50 | 30 | 31 |
| Latvian `lv` | 1890 | 2017 | 1723 | 43 | 28 | 25 |
| Macedonian `mk` | 1359 | 1111 | 1054 | 36 | 44 | 47 |
| Mongolian `mn` | 3822 | 3471 | 3596 | 23 | 1 | 1 |
| Marathi `mr` | 1611 | 1768 | 1461 | 45 | 200 | 203 |
| Malay `ms` | 2433 | 2551 | 2263 | 81 | 8 | 5 |
| Norwegian Bokmål (Norway) `nb_NO` | 1465 | 1285 | 1348 | 370 | 24 | 20 |
| Dutch `nl` | 1495 | 1637 | 1352 | 86 | 27 | 29 |
| Polish `pl` | 1668 | 1400 | 1532 | 76 | 42 | 42 |
| Pashto `ps` | 4632 | 4204 | 3871 | 0 | 2 | 2 |
| Portuguese `pt` | 1356 | 1103 | 1241 | 39 | 45 | 40 |
| Brazilian Portuguese `pt_BR` | 1348 | 1097 | 1039 | 42 | 18 | 15 |
| Romanian `ro` | 2679 | 2248 | 2386 | 119 | 29 | 15 |
| Russian `ru` | 1381 | 1114 | 1285 | 36 | 40 | 33 |
| Rusyn `rue` | 4526 | 4146 | 3787 | 0 | 1 | 1 |
| Northern Sami `se` | 4743 | 4172 | 3829 | 0 | 0 | 0 |
| Slovak `sk` | 3861 | 3902 | 3554 | 115 | 11 | 13 |
| Slovenian `sl` | 1346 | 1125 | 1287 | 44 | 445 | 377 |
| Albanian `sq` | 4810 | 4242 | 3901 | 12 | 0 | 0 |
| Serbian (Cyrillic) `sr_Cyrl` | 3429 | 3286 | 2934 | 69 | 19 | 25 |
| Serbian (Latin) `sr_Latn` | 1510 | 1666 | 1380 | 35 | 30 | 35 |
| Swedish `sv` | 1916 | 1741 | 1782 | 85 | 11 | 9 |
| Swahili `sw` | 4870 | 4263 | 3922 | 8 | 0 | 0 |
| Thai `th` | 1952 | 2102 | 1784 | 28 | 83 | 97 |
| Turkish `tr` | 1344 | 1107 | 1221 | 38 | 163 | 157 |
| Ukrainian `uk` | 1349 | 1098 | 1053 | 39 | 8 | 10 |
| Urdu `ur` | 4863 | 4265 | 3921 | 48 | 0 | 0 |
| Uzbek `uz` | 4700 | 4216 | 3852 | 21 | 0 | 0 |
| Uzbek (Latin) `uz_Latn` | 3683 | 3732 | 3417 | 83 | 7 | 5 |
| Vietnamese `vi` | 1580 | 1681 | 1393 | 68 | 8 | 8 |
| Simplified Chinese `zh_Hans` | 2938 | 3056 | 2749 | 81 | 11 | 11 |
| Traditional Chinese `zh_Hant` | 3806 | 3791 | 3476 | 54 | 2 | 5 |
