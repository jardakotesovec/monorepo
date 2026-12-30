# PKP UI Library

The components, composables and pages of the editorial interface of [Open Journal Systems](https://pkp.sfu.ca/ojs/), in Vue. `packages/core/resources/js/editorial` of OJS starts it, for OMP as well, and it is part of the repository of OJS as `lib/ui-library`.

## Storybook

Storybook shows every component with its documentation, without a server.

```bash
npm install
npm run storybook   # localhost:6006
```

Start with **Guide**. In OJS, run the scripts from the root of its repository with `-w ui-library`, after `npm install` there. After a new message key, `npm run storybook-messages` in the root of the repository of OJS brings the text to Storybook.

## Tests

```bash
npm test              # vitest
npm run lint
```

## Dependencies

The `package.json` in here is the list of npm packages of the editorial interface. OJS has the library as an [npm workspace](https://docs.npmjs.com/cli/using-npm/workspaces), so that everything is in one `node_modules` in its root. The `package-lock.json` in here says which versions are installed, and that of OJS is made from it. What only the public site needs is in the `package.json` of OJS.

To change a package, in the root of the repository of OJS:

```bash
cd lib/ui-library
# add a package or take another version; or: npm update <package>, npm uninstall <package>
npm install <package>@<version> --package-lock-only --workspaces=false
cd ../..
npm run sync-lock   # brings the versions to the package-lock.json of OJS
npm install
npm run build
```

- `--workspaces=false`: otherwise npm changes the lockfile of OJS, not this one.
- `--package-lock-only`: otherwise there is a second `node_modules` in here.
- Commit both lockfiles, or `npm ci` stops because `package.json` and `package-lock.json` do not fit.
- `overrides` count only in the `package.json` that npm is run for. That is why `prosemirror-view` is in both: the text editor asks for a version that lets scripts in pasted text through. Remove it when `@sciflow/editor-start` is updated.

## Links

- [Latest storybook build](https://main--6555d3db80418bb1681b8b17.chromatic.com/)
- [Latest snapshots](https://www.chromatic.com/library?appId=6555d3db80418bb1681b8b17&branch=main) of the visual tests

Please file issues with the [pkp/pkp-lib](https://github.com/pkp/pkp-lib) repository.

## Thanks

<a href="https://www.chromatic.com/"><img src="https://user-images.githubusercontent.com/321738/84662277-e3db4f80-af1b-11ea-88f5-91d67a5e59f6.png" width="153" height="30" alt="Chromatic" /></a>

Thanks to [Chromatic](https://www.chromatic.com/) for providing the visual testing platform that helps us review UI changes and catch visual regressions.
