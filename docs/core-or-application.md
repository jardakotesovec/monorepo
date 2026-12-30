# Core or application?

**Share the work, not the decision.** The core holds what is naturally the same. The application says what is special about a journal, a press or a server.

**First split the feature** into its parts: storing, rules, screens for editors, what readers see, what is sent to others. Then ask for each part, and stop at the first yes. Two things come before the questions: "Always in the core" and "What goes outside" below.

1. **Does only one application need it today?** → That application. Do not prepare it for the others. It hooks in with an event, or where the core already lets applications add something.
2. **Is it the same in every application that needs it?** Test: describe it in one sentence without "except in OMP" and without naming what only one of them has (issue, chapter, series). → Core. Two applications of three are enough; the third leaves it out of its lists and routes. What counts is that they do the same, not the word: replacing the file of a galley is the same in OJS and OPS. One differing word in a mail is a value (3). This includes settings, forms, mails with the same text, tasks that run at night, and rules about people, files and submissions.
3. **Is only a value different?** (a name, an order, a number of days, more columns) → Core, and the application passes the value when it calls the core. When it has to compute something for each row, the application builds its rows itself and calls the core to write them.
4. **Everything else** → each application, in plain code, even if some lines are there three times. Typical: pages for readers, also when they look alike today; what metadata says about the published thing; who may read or buy, where the applications differ in it; issues, chapters, formats, catalog.

**Always in the core.** Where a mistake is dangerous or breaks a standard (access to files, sign-in, money, changes of the database, protocols, the format of a deposit), the mechanism is in the core even if that costs a question to the application. A feature of a single application uses this mechanism; if it is missing, add it to the core, and leave the feature (who, how long, which button) in the application.

**What goes outside** (OAI, Crossref, ONIX): the application lists what is said, the core writes the format, sends, fetches, answers and repeats. This holds for a feature of a single application too. When what is said is the same everywhere, all of it is in the core.

**Signs that something is in the wrong place**
- the core asks which application is running
- a class of the core asks the application for more than one thing, or gets closures or pieces of SQL back
- you have to translate a general word ("work", "kind") before you understand the class
- the same repair was made in two applications → it belongs into the core

**Not sure after two minutes?** Put it into the application. Moving it to the core later is easy; taking it out again is hard.

| Example | Core | Application |
|---|---|---|
| Announcements with a mail | everything | nothing |
| A sign for a pinned announcement | the column, the order, the form; the sign in the shared views of each theme, as all three show the same page | nothing |
| Date of acceptance on the page of an article | nothing (the decisions are there) | OJS: which of them counts, and one line in the page. Once OMP says it too, the rule is a method of `Submission` |
| Decisions in the workflow | recording, mails, screens | the list of its decisions |
| Subscriptions | taking a payment | OJS: everything else |
| Dublin Core for OAI | writing the XML, the protocol | the list of fields |
| DOIs | giving them out, unique, sending | a plain list of what has one: article, galleys, reviews |

Tried with real code: DOIs copied into each application were 412 lines more and the same walk through articles, issues and formats six times. So they stay shared, with a plain list as the answer. If the application can answer with a plain list, share it. If the core needs complicated answers back, take it apart.

## What helps to keep to it

- **Every question of the core to the applications** stands with its reason in [`packages/core/tests/questions.php`](../packages/core/tests/questions.php). `BorderTest` fails for a new question, and for one more method of an old one, until the reason is there. If you find it hard to write, take it for a sign.
- **Before you write a question**, look for a way without one: hand over a value when you call the core, or listen to an event of the core. If the core does not want to know it itself, it is no question: call your own class.
- **Where the answers are:** values and lists in the definition of the application, classes in its `TopicServiceProvider`. Who asks each question, and why it was kept, is in [shared-core/questions.md](shared-core/questions.md).
- **What may be in the wrong place** is shown by

      php packages/core/bin/shared-or-not.php

  Files of the core that a single application needs, and files of two applications that are nearly the same. It is no test: there can be a good reason, such as pages for readers that look alike today. Look at it before a release, and when you have changed the same thing twice.
- **Two applications of three need it, and the third has nothing like it?** Then it can also be a small package that only the two require, as `packages/galleys` for OJS and OPS, or `packages/review-export` for OJS and OMP, which a server does not need. The core stays free of the word.
- **How** the applications hook in, and the rules that hold in the core, is in [using-the-core.md](using-the-core.md).
