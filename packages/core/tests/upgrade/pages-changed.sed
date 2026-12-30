# What version 3 itself has changed, for pages.sh: sed -E writes the lines of the old installation as they have to be now.
# So nothing can get lost behind a line that may differ. compare/run.sh shows that 3.6 and ours say the same.
#
# Languages of articles and preprints have two letters in Dublin Core since 3.5, those of books still three.
s#^(oai (article|preprint)/[0-9]+ language: [a-z]{2})[a-z]$#\1#
# A preprint is a draft since 3.4.
s#^(oai preprint/[0-9]+ type: info:eu-repo/semantics/)publishedVersion$#\1draft#
# Dublin Core has no institution behind the name of an author since 3.5.
s/^(oai [^ ]+ creator: [^;]+); .+$/\1/
# There is no semicolon without anything behind it.
s/^(oai [^ ]+ source: [^;]*);$/\1/
# The code list of ONIX has another name for DA since 3.5.
s/^(oai [^ ]+ format: Digital) \(DA\)$/\1 (on physical carrier) (DA)/
# OMP 131: the address of the download.
s#^(oai [^ ]+ relation: /[a-z]+/catalog)/view/#\1/download/#
# OMP 132: nothing that is empty.
/^oai [^ ]+ description: $/d
/^page .* citation_abstract: $/d
