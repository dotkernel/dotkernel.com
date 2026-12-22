import hljs from 'highlight.js/lib/core';

import bash from 'highlight.js/lib/languages/bash';
import ini from 'highlight.js/lib/languages/ini';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import php from 'highlight.js/lib/languages/php';
import phpTemplate from 'highlight.js/lib/languages/php-template';
import plaintext from 'highlight.js/lib/languages/plaintext';
import sql from 'highlight.js/lib/languages/sql';
import twig from 'highlight.js/lib/languages/twig';
import xml from 'highlight.js/lib/languages/xml';
import yaml from 'highlight.js/lib/languages/yaml';

hljs.registerLanguage('bash', bash);
hljs.registerLanguage('ini', ini);
hljs.registerLanguage('javascript', javascript);
hljs.registerLanguage('json', json);
hljs.registerLanguage('php', php);
hljs.registerLanguage('php-template', phpTemplate);
hljs.registerLanguage('plaintext', plaintext);
hljs.registerLanguage('sql', sql);
hljs.registerLanguage('twig', twig);
hljs.registerLanguage('xml', xml);
hljs.registerLanguage('yaml', yaml);

hljs.registerAliases(['shell'], { languageName: 'bash' });

hljs.configure({ ignoreUnescapedHTML: true });

var COPY_ICON = '<svg class="copy-button__icon copy-button__icon--copy" aria-hidden="true" '
    + 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor">'
    + '<path d="M5.5 3.5A1.5 1.5 0 0 1 7 2h2.879a1.5 1.5 0 0 1 1.06.44l2.122 2.12a1.5 1.5 0 0 1 '
    + '.439 1.061V9.5A1.5 1.5 0 0 1 12 11V8.621a3 3 0 0 0-.879-2.121L9 4.379A3 3 0 0 0 6.879 '
    + '3.5H5.5Z"/><path d="M4 5a1.5 1.5 0 0 0-1.5 1.5v6A1.5 1.5 0 0 0 4 14h5a1.5 1.5 0 0 0 '
    + '1.5-1.5V8.621a1.5 1.5 0 0 0-.44-1.06L7.94 5.439A1.5 1.5 0 0 0 6.878 5H4Z"/></svg>';

var DONE_ICON = '<svg class="copy-button__icon copy-button__icon--done" aria-hidden="true" '
    + 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor">'
    + '<path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114'
    + 'l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.739a.75.75 0 0 1 1.04-.208Z"/></svg>';

function languageOf(block) {
    var match = /\blanguage-([\w+#-]+)\b/.exec(block.className || '');

    return match ? match[1].toLowerCase() : null;
}

function highlight(block) {
    var language = languageOf(block);
    if (language === null || !hljs.getLanguage(language)) {
        block.classList.add('hljs');

        return;
    }

    hljs.highlightElement(block);
}

function addCopyButton(pre) {
    if (pre.parentNode && pre.parentNode.classList.contains('code-box')) {
        return;
    }

    var box = document.createElement('div');
    box.className = 'code-box';
    pre.parentNode.insertBefore(box, pre);
    box.appendChild(pre);

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'copy-button';
    button.setAttribute('data-copy-code', '');
    button.setAttribute('aria-label', 'Copy code to clipboard');
    button.title = 'Copy code';
    button.innerHTML = COPY_ICON + DONE_ICON;

    box.appendChild(button);
}

function markCopied(button) {
    button.setAttribute('data-copied', '');
    button.setAttribute('aria-label', 'Code copied to clipboard');

    setTimeout(function () {
        button.removeAttribute('data-copied');
        button.setAttribute('aria-label', 'Copy code to clipboard');
    }, 1500);
}

document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-copy-code]');
    if (!button) {
        return;
    }
    event.preventDefault();

    var code = button.parentNode.querySelector('pre > code');
    if (!code || !navigator.clipboard) {
        return;
    }

    navigator.clipboard
        .writeText(code.textContent)
        .then(function () { markCopied(button); })
        .catch(function () {});
});

document.querySelectorAll('.entry pre > code').forEach(function (block) {
    highlight(block);
    addCopyButton(block.parentNode);
});
