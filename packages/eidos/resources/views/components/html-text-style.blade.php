{{-- Inside a full text in HTML that has no styles of its own. The colours are those of the website. --}}
<style>
    :root { --color-background: #fdfbf7; --color-text: #2b2b2a; --color-secondary: #2b2b2a; {{ $variables }} }
    body { max-width: 45em; margin: 2em auto; padding: 0 1em; background: var(--color-page-background, var(--color-background)); color: var(--color-page-text, var(--color-text)); font: 1em/1.75 system-ui, sans-serif; }
    h1, h2, h3, h4 { line-height: 1.25; }
    a { color: var(--color-page-links, var(--color-secondary)); }
    img, table, video { max-width: 100%; }
    img, video { height: auto; }
</style>
