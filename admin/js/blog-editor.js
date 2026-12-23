(function () {
  'use strict';

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function inlineMdToHtml(text) {
    let s = escapeHtml(text);
    s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
    s = s.replace(/!\[([^\]]*)\]\(([^)]+)\)/g, '<figure class="article-figure"><img src="$2" alt="$1"><figcaption>$1</figcaption></figure>');
    s = s.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
    s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    s = s.replace(/__([^_]+)__/g, '<u>$1</u>');
    s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
    return s;
  }

  function markdownToHtml(md) {
    const lines = String(md || '').replace(/\r\n/g, '\n').split('\n');
    const out = [];
    let i = 0;

    while (i < lines.length) {
      const line = lines[i];
      const trimmed = line.trim();

      if (!trimmed) {
        i++;
        continue;
      }

      if (trimmed.startsWith('```')) {
        const codeLines = [];
        i++;
        while (i < lines.length && !lines[i].trim().startsWith('```')) {
          codeLines.push(escapeHtml(lines[i]));
          i++;
        }
        i++;
        out.push('<pre><code>' + codeLines.join('\n') + '</code></pre>');
        continue;
      }

      if (/^###\s+/.test(trimmed)) {
        out.push('<h3>' + inlineMdToHtml(trimmed.replace(/^###\s+/, '')) + '</h3>');
        i++;
        continue;
      }
      if (/^##\s+/.test(trimmed) || /^#\s+/.test(trimmed)) {
        out.push('<h2>' + inlineMdToHtml(trimmed.replace(/^#{1,2}\s+/, '')) + '</h2>');
        i++;
        continue;
      }

      if (trimmed.startsWith('>')) {
        const qLines = [];
        while (i < lines.length && lines[i].trim().startsWith('>')) {
          qLines.push(inlineMdToHtml(lines[i].trim().replace(/^>\s?/, '')));
          i++;
        }
        out.push('<blockquote><p>' + qLines.join('<br>') + '</p></blockquote>');
        continue;
      }

      if (trimmed.startsWith('|') && i + 1 < lines.length && /^\|?[\s:-]+\|/.test(lines[i + 1].trim())) {
        const parseRow = (r) => r.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map((c) => c.trim());
        const headers = parseRow(lines[i]);
        i += 2;
        const rows = [];
        while (i < lines.length && lines[i].trim().startsWith('|')) {
          rows.push(parseRow(lines[i]));
          i++;
        }
        let tbl = '<table class="article-table"><thead><tr>';
        headers.forEach((h) => { tbl += '<th>' + inlineMdToHtml(h) + '</th>'; });
        tbl += '</tr></thead><tbody>';
        rows.forEach((r) => {
          tbl += '<tr>';
          headers.forEach((_, idx) => { tbl += '<td>' + inlineMdToHtml(r[idx] || '') + '</td>'; });
          tbl += '</tr>';
        });
        tbl += '</tbody></table>';
        out.push(tbl);
        continue;
      }

      if (/^[-*+]\s+/.test(trimmed)) {
        const items = [];
        while (i < lines.length && /^[-*+]\s+/.test(lines[i].trim())) {
          items.push('<li>' + inlineMdToHtml(lines[i].trim().replace(/^[-*+]\s+/, '')) + '</li>');
          i++;
        }
        out.push('<ul>' + items.join('') + '</ul>');
        continue;
      }

      if (/^\d+\.\s+/.test(trimmed)) {
        const items = [];
        while (i < lines.length && /^\d+\.\s+/.test(lines[i].trim())) {
          items.push('<li>' + inlineMdToHtml(lines[i].trim().replace(/^\d+\.\s+/, '')) + '</li>');
          i++;
        }
        out.push('<ol>' + items.join('') + '</ol>');
        continue;
      }

      const pLines = [];
      while (
        i < lines.length &&
        lines[i].trim() !== '' &&
        !/^(#{1,3}\s+|>\s?|[-*+]\s+|\d+\.\s+|```|\|)/.test(lines[i].trim())
      ) {
        pLines.push(inlineMdToHtml(lines[i].trim()));
        i++;
      }
      if (pLines.length) {
        out.push('<p>' + pLines.join(' ') + '</p>');
      }
    }

    return out.join('\n');
  }

  function htmlToMarkdown(html) {
    const doc = new DOMParser().parseFromString('<div>' + (html || '') + '</div>', 'text/html');
    const root = doc.body.firstChild;
    if (!root) return '';

    function inlineText(node) {
      let res = '';
      node.childNodes.forEach((ch) => {
        if (ch.nodeType === 3) {
          res += ch.textContent;
        } else if (ch.nodeType === 1) {
          const tag = ch.tagName.toLowerCase();
          if (tag === 'strong' || tag === 'b') res += '**' + inlineText(ch) + '**';
          // Underscore emphasis avoids corrupting identifiers such as wp_enqueue_scripts.
          else if (tag === 'em' || tag === 'i') res += '_' + inlineText(ch) + '_';
          else if (tag === 'u') res += '__' + inlineText(ch) + '__';
          else if (tag === 'code') res += '`' + ch.textContent + '`';
          else if (tag === 'a') res += '[' + inlineText(ch) + '](' + (ch.getAttribute('href') || '#') + ')';
          else if (tag === 'img') res += '![' + (ch.getAttribute('alt') || '') + '](' + (ch.getAttribute('src') || '') + ')';
          else if (tag === 'br') res += '\n';
          else res += inlineText(ch);
        }
      });
      return res;
    }

    const blocks = [];
    root.childNodes.forEach((node) => {
      if (node.nodeType === 3) {
        const t = node.textContent.trim();
        if (t) blocks.push(t);
        return;
      }
      if (node.nodeType !== 1) return;
      const tag = node.tagName.toLowerCase();
      if (tag === 'h2') blocks.push('## ' + inlineText(node).trim());
      else if (tag === 'h3' || tag === 'h4') blocks.push('### ' + inlineText(node).trim());
      else if (tag === 'p') {
        // A paragraph beginning with Markdown block syntax must remain paragraph text.
        const paragraph = inlineText(node).trim();
        blocks.push(/^(?:#{1,6}\s|[-*+]\s|>\s|\d+\.\s)/.test(paragraph) ? '\\' + paragraph : paragraph);
      }
      else if (tag === 'blockquote') blocks.push('> ' + inlineText(node).trim().replace(/\n+/g, '\n> '));
      else if (tag === 'pre') blocks.push('```\n' + node.textContent.trim() + '\n```');
      else if (tag === 'ul') {
        const lis = Array.from(node.querySelectorAll(':scope > li')).map((li) => '- ' + inlineText(li).trim());
        blocks.push(lis.join('\n'));
      } else if (tag === 'ol') {
        const lis = Array.from(node.querySelectorAll(':scope > li')).map((li, idx) => (idx + 1) + '. ' + inlineText(li).trim());
        blocks.push(lis.join('\n'));
      } else if (tag === 'table') {
        const trs = Array.from(node.querySelectorAll('tr'));
        if (trs.length) {
          const mdRows = trs.map((tr) => '| ' + Array.from(tr.children).map((c) => inlineText(c).trim()).join(' | ') + ' |');
          const colCount = trs[0].children.length || 1;
          const sep = '| ' + Array(colCount).fill('---').join(' | ') + ' |';
          mdRows.splice(1, 0, sep);
          blocks.push(mdRows.join('\n'));
        }
      } else if (tag === 'figure') {
        const img = node.querySelector('img');
        const cap = node.querySelector('figcaption');
        if (img) {
          blocks.push('![' + ((cap ? cap.textContent : img.getAttribute('alt')) || '') + '](' + (img.getAttribute('src') || '') + ')');
        }
      } else {
        const txt = inlineText(node).trim();
        if (txt) blocks.push(txt);
      }
    });

    return blocks.filter(Boolean).join('\n\n');
  }

  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('blogEditorForm');
    if (!form) return;

    const titleEl = document.getElementById('blogTitle');
    const slugEl = document.getElementById('blogSlug');
    const slugPreview = document.getElementById('slugPreview');
    const hiddenContent = document.getElementById('blogContent');
    const visualSurface = document.getElementById('visualDocSurface');
    const visualPane = document.getElementById('visualEditorPane');
    const markdownPane = document.getElementById('markdownEditorPane');
    const markdownEl = document.getElementById('markdownEditor');
    const modeTabs = document.querySelectorAll('.editor-mode-tab');
    const wordCountEl = document.getElementById('editorWordCount');
    const readTimeEl = document.getElementById('editorReadTime');
    const unsavedEl = document.getElementById('editorUnsavedState');
    const csrfInput = form.querySelector('input[name="_csrf_token"]');
    const csrfToken = csrfInput ? csrfInput.value : '';

    let activeMode = 'visual';
    let isDirty = false;
    let isSubmitting = false;
    let featuredImageDataUrl = '';
    let authorImageDataUrl = '';
    let slugTouched = slugEl && slugEl.value.trim() !== '';

    const toSlug = (s) => String(s || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

    if (slugEl) {
      slugEl.addEventListener('input', () => {
        slugTouched = slugEl.value.trim() !== '';
        if (slugPreview) slugPreview.textContent = toSlug(slugEl.value) || 'your-slug';
        markDirty();
      });
    }
    if (titleEl) {
      titleEl.addEventListener('input', () => {
        if (!slugTouched && slugEl) {
          const s = toSlug(titleEl.value);
          slugEl.value = s;
          if (slugPreview) slugPreview.textContent = s || 'your-slug';
        }
        markDirty();
      });
    }

    function markDirty() {
      if (isDirty) return;
      isDirty = true;
      if (unsavedEl) {
        unsavedEl.textContent = '● Unsaved changes';
        unsavedEl.classList.add('is-dirty');
      }
    }

    function syncContentToTextarea() {
      let bodyHtml = '';
      if (activeMode === 'visual' && visualSurface) {
        bodyHtml = visualSurface.innerHTML
          .replace(/\sclass="is-active-cell"/g, '')
          .replace(/\bis-active-cell\b/g, '')
          .trim();
      } else if (activeMode === 'markdown' && markdownEl) {
        bodyHtml = markdownToHtml(markdownEl.value);
      }
      if (typeof window.__buildFaqHtmlBlock === 'function') {
        bodyHtml = bodyHtml.replace(/<section[^>]*id=["']articleFaqSection["'][^>]*>[\s\S]*?<\/section>/gi, '').trim();
        const faqBlock = window.__buildFaqHtmlBlock();
        if (faqBlock) bodyHtml += '\n' + faqBlock;
      }
      hiddenContent.value = bodyHtml;
      updateStats();
    }

    function updateStats() {
      const tmp = document.createElement('div');
      tmp.innerHTML = activeMode === 'visual' && visualSurface ? visualSurface.innerHTML : markdownToHtml(markdownEl ? markdownEl.value : '');
      const plain = (tmp.textContent || '').trim();
      const words = plain ? plain.split(/\s+/).length : 0;
      const chars = plain.length;
      const mins = Math.max(1, Math.ceil(words / 200));
      if (wordCountEl) wordCountEl.textContent = words + ' words';
      const charEl = document.getElementById('editorCharCount');
      if (charEl) charEl.textContent = chars + ' chars';
      if (readTimeEl) readTimeEl.textContent = mins + ' min read';
      const rtInput = document.getElementById('readingTimeInput');
      if (rtInput && !rtInput.value) rtInput.placeholder = mins + ' (auto)';
      const mdPrev = document.getElementById('markdownLivePreview');
      if (mdPrev && mdPrev.classList.contains('is-open')) {
        mdPrev.innerHTML = markdownToHtml(markdownEl ? markdownEl.value : '');
      }
    }

    if (visualSurface) {
      if (hiddenContent.value.trim() === '') {
        visualSurface.innerHTML = '<p><br></p>';
      } else {
        visualSurface.innerHTML = hiddenContent.value;
      }
      visualSurface.addEventListener('input', () => {
        syncContentToTextarea();
        markDirty();
      });
    }
    updateStats();

    form.querySelectorAll('input, textarea, select').forEach((el) => {
      if (el !== hiddenContent && el !== markdownEl) {
        el.addEventListener('input', markDirty);
        el.addEventListener('change', markDirty);
      }
    });

    modeTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const nextMode = tab.getAttribute('data-mode');
        if (!nextMode || nextMode === activeMode) return;

        if (nextMode === 'markdown') {
          hiddenContent.value = visualSurface.innerHTML.trim();
          markdownEl.value = htmlToMarkdown(hiddenContent.value);
          visualPane.style.display = 'none';
          markdownPane.classList.add('is-active');
        } else {
          const converted = markdownToHtml(markdownEl.value);
          hiddenContent.value = converted;
          visualSurface.innerHTML = converted || '<p><br></p>';
          markdownPane.classList.remove('is-active');
          visualPane.style.display = 'block';
        }
        activeMode = nextMode;
        modeTabs.forEach((t) => t.classList.toggle('is-active', t.getAttribute('data-mode') === activeMode));
        updateStats();
      });
    });

    if (markdownEl) {
      markdownEl.addEventListener('input', () => {
        syncContentToTextarea();
        markDirty();
      });
    }

    const mdFileInput = document.getElementById('mdFileInput');
    if (mdFileInput) {
      mdFileInput.addEventListener('change', () => {
        const file = mdFileInput.files && mdFileInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
          markdownEl.value = String(e.target.result || '');
          syncContentToTextarea();
          markDirty();
        };
        reader.readAsText(file);
      });
    }

    const convertMdBtn = document.getElementById('convertMdBtn');
    if (convertMdBtn) {
      convertMdBtn.addEventListener('click', () => {
        const visualTab = document.querySelector('.editor-mode-tab[data-mode="visual"]');
        if (visualTab) visualTab.click();
      });
    }

    const historyStack = [];
    let historyIndex = -1;
    let isRestoringHistory = false;
    let savedRange = null;

    function getCleanVisualHtml() {
      if (!visualSurface) return '';
      return visualSurface.innerHTML
        .replace(/\sclass="is-active-cell"/g, '')
        .replace(/\bis-active-cell\b/g, '')
        .trim();
    }

    function recordHistory() {
      if (!visualSurface || isRestoringHistory) return;
      const snap = getCleanVisualHtml();
      if (historyIndex >= 0 && historyStack[historyIndex] === snap) return;
      if (historyIndex < historyStack.length - 1) {
        historyStack.splice(historyIndex + 1);
      }
      historyStack.push(snap);
      if (historyStack.length > 80) {
        historyStack.shift();
      }
      historyIndex = historyStack.length - 1;
    }

    if (visualSurface) {
      recordHistory();
      let historyTimer = null;
      visualSurface.addEventListener('input', () => {
        clearTimeout(historyTimer);
        historyTimer = setTimeout(recordHistory, 220);
      });
    }

    function performUndo() {
      if (!visualSurface || historyIndex <= 0) return false;
      isRestoringHistory = true;
      historyIndex -= 1;
      visualSurface.innerHTML = historyStack[historyIndex] || '<p><br></p>';
      isRestoringHistory = false;
      syncContentToTextarea();
      markDirty();
      updateTableContext();
      updateToolbarActiveStates();
      return true;
    }

    function performRedo() {
      if (!visualSurface || historyIndex >= historyStack.length - 1) return false;
      isRestoringHistory = true;
      historyIndex += 1;
      visualSurface.innerHTML = historyStack[historyIndex] || '<p><br></p>';
      isRestoringHistory = false;
      syncContentToTextarea();
      markDirty();
      updateTableContext();
      updateToolbarActiveStates();
      return true;
    }

    function saveVisualSelection() {
      if (!visualSurface) return;
      const sel = window.getSelection();
      if (!sel || sel.rangeCount === 0) return;
      const range = sel.getRangeAt(0);
      if (visualSurface.contains(range.commonAncestorContainer)) {
        savedRange = range.cloneRange();
      }
    }

    function restoreVisualSelection() {
      if (!visualSurface || !savedRange) return;
      const sel = window.getSelection();
      if (!sel) return;
      sel.removeAllRanges();
      sel.addRange(savedRange);
    }

    function placeCaretInNode(node) {
      if (!node) return;
      visualSurface.focus();
      const range = document.createRange();
      range.selectNodeContents(node);
      range.collapse(true);
      const sel = window.getSelection();
      if (sel) {
        sel.removeAllRanges();
        sel.addRange(range);
      }
      saveVisualSelection();
    }

    function insertHtmlAtSelection(html) {
      visualSurface.focus();
      restoreVisualSelection();
      recordHistory();
      if (document.queryCommandSupported && document.queryCommandSupported('insertHTML')) {
        document.execCommand('insertHTML', false, html);
      } else {
        visualSurface.innerHTML += html;
      }
      recordHistory();
      syncContentToTextarea();
      markDirty();
      updateTableContext();
      updateToolbarActiveStates();
    }

    function wrapMarkdownSelection(before, after, fallback) {
      if (!markdownEl) return;
      markdownEl.focus();
      const start = markdownEl.selectionStart;
      const end = markdownEl.selectionEnd;
      const sel = markdownEl.value.substring(start, end) || fallback || '';
      const replacement = before + sel + after;
      markdownEl.setRangeText(replacement, start, end, 'select');
      syncContentToTextarea();
      markDirty();
    }

    function insertImageSnippet(url, altText, caption) {
      if (activeMode === 'markdown' && markdownEl) {
        const mdImg = `![${altText}](${url})`;
        wrapMarkdownSelection('', '', mdImg);
      } else {
        const fig = caption.trim()
          ? `<figure class="article-figure"><img src="${escapeHtml(url)}" alt="${escapeHtml(altText)}"><figcaption>${escapeHtml(caption.trim())}</figcaption></figure><p><br></p>`
          : `<figure class="article-figure"><img src="${escapeHtml(url)}" alt="${escapeHtml(altText)}"></figure><p><br></p>`;
        insertHtmlAtSelection(fig);
      }
    }

    function getActiveTableCell() {
      if (!visualSurface || activeMode !== 'visual') return null;
      const sel = window.getSelection();
      let node = sel && sel.rangeCount > 0 ? sel.getRangeAt(0).startContainer : null;
      if ((!node || !visualSurface.contains(node)) && savedRange && visualSurface.contains(savedRange.startContainer)) {
        node = savedRange.startContainer;
      }
      if (!node) return null;
      const el = node.nodeType === 1 ? node : node.parentElement;
      if (!el || !visualSurface.contains(el)) return null;
      return el.closest('td, th');
    }

    const tableCtxToolbar = document.getElementById('tableContextToolbar');
    function updateTableContext() {
      if (!visualSurface) return;
      visualSurface.querySelectorAll('td.is-active-cell, th.is-active-cell').forEach((c) => c.classList.remove('is-active-cell'));
      const cell = getActiveTableCell();
      const table = cell ? cell.closest('table') : null;
      if (cell && table && visualSurface.contains(table)) {
        cell.classList.add('is-active-cell');
        if (tableCtxToolbar) tableCtxToolbar.hidden = false;
      } else {
        if (tableCtxToolbar) tableCtxToolbar.hidden = true;
      }
    }

    function updateToolbarActiveStates() {
      if (!visualSurface || activeMode !== 'visual') return;
      const sel = window.getSelection();
      const anchor = sel && sel.rangeCount > 0 ? sel.getRangeAt(0).startContainer : null;
      if (!anchor || !visualSurface.contains(anchor)) return;
      const el = anchor.nodeType === 1 ? anchor : anchor.parentElement;
      const blockEl = el ? el.closest('p, h1, h2, h3, blockquote, pre') : null;
      const blockTag = blockEl ? blockEl.tagName.toLowerCase() : '';
      const inLink = Boolean(el && el.closest('a'));

      document.querySelectorAll('.visual-tool-btn[data-cmd]').forEach((btn) => {
        const cmd = btn.getAttribute('data-cmd');
        const val = (btn.getAttribute('data-val') || '').toLowerCase();
        let active = false;
        if (cmd === 'bold' || cmd === 'italic' || cmd === 'underline' || cmd === 'insertUnorderedList' || cmd === 'insertOrderedList') {
          try { active = document.queryCommandState(cmd); } catch (e) { active = false; }
        } else if (cmd === 'formatBlock' && val) {
          active = blockTag === val;
        } else if (cmd === 'createLink') {
          active = inLink;
        }
        btn.classList.toggle('is-active', active);
      });
    }

    if (visualSurface) {
      ['keyup', 'mouseup', 'focus'].forEach((evt) => {
        visualSurface.addEventListener(evt, () => {
          saveVisualSelection();
          updateTableContext();
          updateToolbarActiveStates();
        });
      });
      document.addEventListener('selectionchange', () => {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && visualSurface.contains(sel.getRangeAt(0).startContainer)) {
          saveVisualSelection();
          updateTableContext();
          updateToolbarActiveStates();
        }
      });
      visualSurface.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && !e.altKey) {
          const k = e.key.toLowerCase();
          if (k === 'z' && !e.shiftKey) {
            if (performUndo()) e.preventDefault();
          } else if (k === 'y' || (k === 'z' && e.shiftKey)) {
            if (performRedo()) e.preventDefault();
          }
        }
      });
    }

    // More Tools Dropdown & Table Picker Popover
    const moreToggleBtn = document.getElementById('moreToolsToggleBtn');
    const moreMenu = document.getElementById('moreToolsMenu');
    const tablePickerToggleBtn = document.getElementById('tablePickerToggleBtn');
    const tablePickerPopover = document.getElementById('tablePickerPopover');
    const tablePickerGrid = document.getElementById('tablePickerGrid');
    const tablePickerLabel = document.getElementById('tablePickerLabel');

    function closeAllEditorPopovers() {
      if (moreMenu) moreMenu.hidden = true;
      if (moreToggleBtn) moreToggleBtn.setAttribute('aria-expanded', 'false');
      if (tablePickerPopover) tablePickerPopover.hidden = true;
      if (tablePickerToggleBtn) tablePickerToggleBtn.setAttribute('aria-expanded', 'false');
    }

    if (moreToggleBtn && moreMenu) {
      moreToggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = moreMenu.hidden;
        closeAllEditorPopovers();
        moreMenu.hidden = !willOpen;
        moreToggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
    }

    function insertSizedTable(rows, cols) {
      const rCount = Math.max(1, Math.min(12, rows));
      const cCount = Math.max(1, Math.min(10, cols));
      if (activeMode === 'markdown' && markdownEl) {
        const hdr = '| ' + Array.from({ length: cCount }, (_, i) => `Column ${i + 1}`).join(' | ') + ' |';
        const sep = '| ' + Array.from({ length: cCount }, () => '---').join(' | ') + ' |';
        const bodyRows = Array.from({ length: Math.max(1, rCount - 1) }, (_, r) =>
          '| ' + Array.from({ length: cCount }, (__, c) => `Cell ${r + 1}.${c + 1}`).join(' | ') + ' |'
        ).join('\n');
        wrapMarkdownSelection('', '', `${hdr}\n${sep}\n${bodyRows}\n`);
        return;
      }
      const headCells = Array.from({ length: cCount }, (_, c) => `<th scope="col">Column ${c + 1}</th>`).join('');
      const bodyRowCount = Math.max(1, rCount - 1);
      const bodyHtml = Array.from({ length: bodyRowCount }, (_, r) => {
        const tds = Array.from({ length: cCount }, (__, c) => `<td>Row ${r + 1} · Col ${c + 1}</td>`).join('');
        return `<tr>${tds}</tr>`;
      }).join('');
      const tableHtml = `<table class="article-table"><thead><tr>${headCells}</tr></thead><tbody>${bodyHtml}</tbody></table><p><br></p>`;
      insertHtmlAtSelection(tableHtml);
    }

    if (tablePickerToggleBtn && tablePickerPopover && tablePickerGrid) {
      const maxDim = 6;
      const cells = [];
      for (let r = 1; r <= maxDim; r++) {
        for (let c = 1; c <= maxDim; c++) {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'editor-table-cell';
          btn.dataset.row = String(r);
          btn.dataset.col = String(c);
          btn.setAttribute('aria-label', `Insert ${r} by ${c} table`);
          btn.addEventListener('mouseenter', () => {
            if (tablePickerLabel) tablePickerLabel.textContent = `Insert Table: ${r} × ${c}`;
            cells.forEach((cellBtn) => {
              const cr = Number(cellBtn.dataset.row);
              const cc = Number(cellBtn.dataset.col);
              cellBtn.classList.toggle('is-hover', cr <= r && cc <= c);
            });
          });
          btn.addEventListener('click', (e) => {
            e.stopPropagation();
            closeAllEditorPopovers();
            insertSizedTable(r, c);
          });
          cells.push(btn);
          tablePickerGrid.appendChild(btn);
        }
      }
      tablePickerToggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = tablePickerPopover.hidden;
        closeAllEditorPopovers();
        tablePickerPopover.hidden = !willOpen;
        tablePickerToggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
    }

    document.addEventListener('click', (e) => {
      if (!e.target.closest('.editor-toolbar-popover-wrap')) {
        closeAllEditorPopovers();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeAllEditorPopovers();
    });

    function getAllTableRows(table) {
      return Array.from(table.querySelectorAll('tr'));
    }

    function getRowLogicalColCount(row) {
      let count = 0;
      Array.from(row.children).forEach((c) => {
        count += Number(c.getAttribute('colspan') || 1);
      });
      return count;
    }

    function getCellLogicalColIndex(cell) {
      let idx = 0;
      let cur = cell.previousElementSibling;
      while (cur) {
        idx += Number(cur.getAttribute('colspan') || 1);
        cur = cur.previousElementSibling;
      }
      return idx;
    }

    function handleTableAction(action) {
      const cell = getActiveTableCell();
      if (!cell) return;
      const row = cell.closest('tr');
      const table = cell.closest('table');
      if (!row || !table) return;

      if (action === 'delete-table') {
        if (!window.confirm('Delete this entire table?')) return;
        recordHistory();
        const p = document.createElement('p');
        p.innerHTML = '<br>';
        table.parentNode.insertBefore(p, table.nextSibling);
        table.remove();
        placeCaretInNode(p);
        recordHistory();
        syncContentToTextarea();
        markDirty();
        updateTableContext();
        return;
      }

      recordHistory();
      const allRows = getAllTableRows(table);
      const colCount = Math.max(...allRows.map(getRowLogicalColCount), 1);
      const colIdx = getCellLogicalColIndex(cell);
      const inThead = Boolean(row.closest('thead'));

      if (action === 'row-above' || action === 'row-below') {
        const newRow = document.createElement('tr');
        for (let i = 0; i < colCount; i++) {
          const td = document.createElement('td');
          td.innerHTML = '<br>';
          newRow.appendChild(td);
        }
        if (action === 'row-above' && !inThead) {
          row.parentNode.insertBefore(newRow, row);
        } else if (action === 'row-above' && inThead) {
          let tbody = table.querySelector('tbody');
          if (!tbody) {
            tbody = document.createElement('tbody');
            table.appendChild(tbody);
          }
          tbody.insertBefore(newRow, tbody.firstChild);
        } else if (inThead) {
          let tbody = table.querySelector('tbody');
          if (!tbody) {
            tbody = document.createElement('tbody');
            table.appendChild(tbody);
          }
          tbody.insertBefore(newRow, tbody.firstChild);
        } else {
          row.parentNode.insertBefore(newRow, row.nextSibling);
        }
        placeCaretInNode(newRow.children[Math.min(colIdx, newRow.children.length - 1)]);
      } else if (action === 'row-delete') {
        if (allRows.length <= 1) {
          window.alert('A table must keep at least 1 row. Use "Delete Table" to remove it.');
          return;
        }
        const fallbackRow = row.nextElementSibling || row.previousElementSibling;
        const parentSection = row.parentNode;
        row.remove();
        if (parentSection && parentSection.tagName === 'THEAD' && parentSection.children.length === 0) {
          parentSection.remove();
        }
        const targetRow = fallbackRow || getAllTableRows(table)[0];
        if (targetRow && targetRow.children[0]) {
          placeCaretInNode(targetRow.children[Math.min(colIdx, targetRow.children.length - 1)]);
        }
      } else if (action === 'col-left' || action === 'col-right') {
        const insertAfter = action === 'col-right';
        const targetColOffset = insertAfter ? colIdx + Number(cell.getAttribute('colspan') || 1) : colIdx;
        allRows.forEach((r) => {
          const isHeaderRow = Boolean(r.closest('thead'));
          const newCell = document.createElement(isHeaderRow ? 'th' : 'td');
          if (isHeaderRow) newCell.setAttribute('scope', 'col');
          newCell.innerHTML = isHeaderRow ? 'Heading' : '<br>';
          let running = 0;
          let inserted = false;
          for (const c of Array.from(r.children)) {
            const span = Number(c.getAttribute('colspan') || 1);
            if (running >= targetColOffset) {
              r.insertBefore(newCell, c);
              inserted = true;
              break;
            }
            running += span;
          }
          if (!inserted) r.appendChild(newCell);
        });
      } else if (action === 'col-delete') {
        if (colCount <= 1) {
          window.alert('A table must keep at least 1 column. Use "Delete Table" to remove it.');
          return;
        }
        allRows.forEach((r) => {
          let running = 0;
          for (const c of Array.from(r.children)) {
            const span = Number(c.getAttribute('colspan') || 1);
            if (colIdx >= running && colIdx < running + span) {
              if (span > 1) {
                c.setAttribute('colspan', String(span - 1));
              } else {
                c.remove();
              }
              break;
            }
            running += span;
          }
        });
        const firstRow = getAllTableRows(table)[0];
        if (firstRow && firstRow.children[0]) {
          placeCaretInNode(firstRow.children[Math.max(0, Math.min(colIdx, firstRow.children.length - 1))]);
        }
      } else if (action === 'toggle-header-row') {
        const thead = table.querySelector('thead');
        let tbody = table.querySelector('tbody');
        if (!tbody) {
          tbody = document.createElement('tbody');
          table.appendChild(tbody);
        }
        if (thead && thead.querySelector('tr')) {
          const hRow = thead.querySelector('tr');
          Array.from(hRow.children).forEach((th) => {
            const td = document.createElement('td');
            td.innerHTML = th.innerHTML;
            if (th.hasAttribute('colspan')) td.setAttribute('colspan', th.getAttribute('colspan'));
            if (th.hasAttribute('rowspan')) td.setAttribute('rowspan', th.getAttribute('rowspan'));
            hRow.replaceChild(td, th);
          });
          tbody.insertBefore(hRow, tbody.firstChild);
          thead.remove();
        } else {
          const firstRow = tbody.querySelector('tr');
          if (firstRow) {
            const newThead = document.createElement('thead');
            Array.from(firstRow.children).forEach((td) => {
              const th = document.createElement('th');
              th.setAttribute('scope', 'col');
              th.innerHTML = td.innerHTML;
              if (td.hasAttribute('colspan')) th.setAttribute('colspan', td.getAttribute('colspan'));
              if (td.hasAttribute('rowspan')) th.setAttribute('rowspan', td.getAttribute('rowspan'));
              firstRow.replaceChild(th, td);
            });
            newThead.appendChild(firstRow);
            table.insertBefore(newThead, table.firstChild);
          }
        }
      } else if (action === 'toggle-header-col') {
        const bodyRows = Array.from(table.querySelectorAll('tbody tr'));
        const makeTh = bodyRows.some((r) => r.children[0] && r.children[0].tagName === 'TD');
        bodyRows.forEach((r) => {
          const first = r.children[0];
          if (!first) return;
          const repl = document.createElement(makeTh ? 'th' : 'td');
          if (makeTh) repl.setAttribute('scope', 'row');
          repl.innerHTML = first.innerHTML;
          if (first.hasAttribute('colspan')) repl.setAttribute('colspan', first.getAttribute('colspan'));
          if (first.hasAttribute('rowspan')) repl.setAttribute('rowspan', first.getAttribute('rowspan'));
          r.replaceChild(repl, first);
        });
      } else if (action === 'merge-right') {
        const next = cell.nextElementSibling;
        if (!next) {
          window.alert('No adjacent cell to the right to merge.');
          return;
        }
        const spanA = Number(cell.getAttribute('colspan') || 1);
        const spanB = Number(next.getAttribute('colspan') || 1);
        const nextHtml = next.innerHTML.replace(/<br\s*\/?>/gi, '').trim();
        if (nextHtml) {
          const curHtml = cell.innerHTML.replace(/<br\s*\/?>/gi, '').trim();
          cell.innerHTML = curHtml ? `${cell.innerHTML} ${next.innerHTML}` : next.innerHTML;
        }
        cell.setAttribute('colspan', String(spanA + spanB));
        next.remove();
        placeCaretInNode(cell);
      } else if (action === 'split-cell') {
        const cSpan = Number(cell.getAttribute('colspan') || 1);
        const rSpan = Number(cell.getAttribute('rowspan') || 1);
        if (cSpan <= 1 && rSpan <= 1) {
          window.alert('Only merged cells (colspan or rowspan > 1) can be split.');
          return;
        }
        cell.removeAttribute('colspan');
        cell.removeAttribute('rowspan');
        for (let i = 1; i < cSpan; i++) {
          const splitEl = document.createElement(cell.tagName.toLowerCase());
          if (splitEl.tagName === 'TH' && cell.hasAttribute('scope')) {
            splitEl.setAttribute('scope', cell.getAttribute('scope'));
          }
          splitEl.innerHTML = '<br>';
          row.insertBefore(splitEl, cell.nextSibling);
        }
        placeCaretInNode(cell);
      }

      recordHistory();
      syncContentToTextarea();
      markDirty();
      updateTableContext();
    }

    document.querySelectorAll('.table-ctx-btn[data-table-action]').forEach((btn) => {
      btn.addEventListener('click', () => {
        handleTableAction(btn.getAttribute('data-table-action'));
      });
    });

    document.querySelectorAll('.visual-tool-btn[data-cmd]').forEach((btn) => {
      btn.addEventListener('click', () => {
        closeAllEditorPopovers();
        const cmd = btn.getAttribute('data-cmd');
        const val = btn.getAttribute('data-val') || null;

        if (activeMode === 'markdown' && markdownEl) {
          markdownEl.focus();
          if (cmd === 'undo' || cmd === 'redo') {
            document.execCommand(cmd, false, null);
          } else if (cmd === 'formatBlock' && val === 'h1') {
            wrapMarkdownSelection('# ', '', 'Heading 1');
          } else if (cmd === 'formatBlock' && val === 'h2') {
            wrapMarkdownSelection('## ', '', 'Section Heading');
          } else if (cmd === 'formatBlock' && val === 'h3') {
            wrapMarkdownSelection('### ', '', 'Subsection Heading');
          } else if (cmd === 'formatBlock' && val === 'pre') {
            wrapMarkdownSelection('\n```\n', '\n```\n', 'code snippet');
          } else if (cmd === 'insertHorizontalRule') {
            wrapMarkdownSelection('\n---\n', '', '');
          } else if (cmd === 'formatBlock' && val === 'p') {
            wrapMarkdownSelection('\n', '\n', 'Paragraph text');
          } else if (cmd === 'formatBlock' && val === 'blockquote') {
            wrapMarkdownSelection('> ', '', 'Quote text');
          } else if (cmd === 'bold') {
            wrapMarkdownSelection('**', '**', 'bold text');
          } else if (cmd === 'italic') {
            wrapMarkdownSelection('*', '*', 'italic text');
          } else if (cmd === 'underline') {
            wrapMarkdownSelection('<u>', '</u>', 'underlined text');
          } else if (cmd === 'insertUnorderedList') {
            wrapMarkdownSelection('- ', '', 'List item');
          } else if (cmd === 'insertOrderedList') {
            wrapMarkdownSelection('1. ', '', 'First item');
          } else if (cmd === 'createLink') {
            const url = window.prompt('Enter link URL (https://... or /...):', 'https://');
            if (url && !/^javascript:/i.test(url.trim())) {
              wrapMarkdownSelection('[', `](${url.trim()})`, 'Link text');
            }
          } else if (cmd === 'unlink') {
            const start = markdownEl.selectionStart;
            const end = markdownEl.selectionEnd;
            const sel = markdownEl.value.substring(start, end);
            const stripped = sel.replace(/\[([^\]]+)\]\([^)]+\)/g, '$1');
            markdownEl.setRangeText(stripped, start, end, 'select');
          } else if (cmd === 'insertTable') {
            wrapMarkdownSelection('', '', '| Column 1 | Column 2 | Column 3 |\n| --- | --- | --- |\n| Detail A | Detail B | Detail C |');
          } else if (cmd === 'insertTakeaway') {
            wrapMarkdownSelection('', '', '<div class="key-takeaway"><div class="key-takeaway-title">Key Takeaway</div><p>Summarize the core insight here.</p></div>');
          } else if (cmd === 'insertImage') {
            const inlineFile = document.getElementById('inlineImageFile');
            if (inlineFile) {
              inlineFile.value = '';
              inlineFile.click();
            }
          }
          syncContentToTextarea();
          markDirty();
          return;
        }

        visualSurface.focus();
        restoreVisualSelection();
        if (cmd === 'undo') {
          if (!performUndo()) document.execCommand('undo', false, null);
          return;
        }
        if (cmd === 'redo') {
          if (!performRedo()) document.execCommand('redo', false, null);
          return;
        }
        if (cmd === 'createLink') {
          const url = window.prompt('Enter link URL (https://... or /...):', 'https://');
          if (url && !/^javascript:/i.test(url.trim())) {
            recordHistory();
            document.execCommand('createLink', false, url.trim());
            recordHistory();
          }
        } else if (cmd === 'insertTable') {
          insertSizedTable(3, 3);
          return;
        } else if (cmd === 'insertTakeaway') {
          insertHtmlAtSelection(
            '<div class="key-takeaway"><div class="key-takeaway-title">Key Takeaway</div><p>Summarize the core engineering insight here.</p></div><p><br></p>'
          );
          return;
        } else if (cmd === 'insertImage') {
          const inlineFile = document.getElementById('inlineImageFile');
          if (inlineFile) {
            inlineFile.value = '';
            inlineFile.click();
          }
        } else {
          recordHistory();
          document.execCommand(cmd, false, val);
          recordHistory();
        }
        syncContentToTextarea();
        markDirty();
        updateTableContext();
        updateToolbarActiveStates();
      });
    });

    const inlineFileInput = document.getElementById('inlineImageFile');
    const inlineProgressEl = document.getElementById('inlineUploadProgress');
    if (inlineFileInput) {
      inlineFileInput.addEventListener('change', async () => {
        const file = inlineFileInput.files && inlineFileInput.files[0];
        if (!file) return;
        const altText = window.prompt('Enter image alt text (for accessibility & SEO):', 'Architecture diagram') || 'Article illustration';
        const caption = window.prompt('Optional image caption (leave blank for none):', '') || '';

        const fd = new FormData();
        fd.append('_csrf_token', csrfToken);
        fd.append('image', file);

        if (inlineProgressEl) {
          inlineProgressEl.style.display = 'block';
          inlineProgressEl.textContent = `Uploading ${file.name}...`;
        }

        try {
          const res = await fetch('/admin/blogs/upload-inline-image.php', { method: 'POST', body: fd });
          const data = await res.json();
          if (!res.ok || !data.ok) {
            window.alert(data.error || 'Image upload failed.');
            return;
          }
          insertImageSnippet(data.url, altText, caption);
        } catch (err) {
          window.alert('Network error uploading image.');
        } finally {
          if (inlineProgressEl) {
            inlineProgressEl.style.display = 'none';
            inlineProgressEl.textContent = '';
          }
        }
      });
    }

    const fileEl = document.getElementById('blogImage');
    const boxEl = document.getElementById('imagePreviewBox');
    const imgEl = document.getElementById('imagePreviewImg');
    if (fileEl) {
      fileEl.addEventListener('change', () => {
        const file = fileEl.files && fileEl.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
          window.alert('Only JPG, PNG, and WebP images are allowed.');
          fileEl.value = '';
          return;
        }
        if (file.size > 3 * 1024 * 1024) {
          window.alert('Featured image must be under 3 MB.');
          fileEl.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
          featuredImageDataUrl = String(e.target.result || '');
          if (imgEl) imgEl.src = featuredImageDataUrl;
          if (boxEl) boxEl.style.display = 'block';
          markDirty();
        };
        reader.readAsDataURL(file);
      });
    }

    const authorFileEl = document.getElementById('authorImageInput');
    const authorBoxEl = document.getElementById('authorPreviewBox');
    const authorImgEl = document.getElementById('authorPreviewImg');
    if (authorFileEl) {
      authorFileEl.addEventListener('change', () => {
        const file = authorFileEl.files && authorFileEl.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 3 * 1024 * 1024) {
          window.alert('Author image must be JPG, PNG, or WebP under 3 MB.');
          authorFileEl.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
          authorImageDataUrl = String(e.target.result || '');
          if (authorImgEl) authorImgEl.src = authorImageDataUrl;
          if (authorBoxEl) authorBoxEl.style.display = 'block';
          markDirty();
        };
        reader.readAsDataURL(file);
      });
    }

    const statusSelect = document.getElementById('blogStatus');
    const saveDraftBtn = document.getElementById('saveDraftBtn');
    const publishBtn = document.getElementById('publishBlogBtn');
    const topSaveDraftBtn = document.getElementById('topSaveDraftBtn');
    const topPublishBtn = document.getElementById('topPublishBtn');
    [saveDraftBtn, topSaveDraftBtn].forEach((b) => {
      if (b && statusSelect) b.addEventListener('click', () => { statusSelect.value = 'draft'; });
    });
    [publishBtn, topPublishBtn].forEach((b) => {
      if (b && statusSelect) b.addEventListener('click', () => { statusSelect.value = 'published'; });
    });

    // Unlock Custom Slug + Canonical + Char Counters + Markdown Preview + Quick Tags + Image Dimensions
    const unlockSlugBtn = document.getElementById('unlockSlugBtn');
    const canonicalInput = document.getElementById('canonicalUrlInput');
    if (unlockSlugBtn && slugEl) {
      unlockSlugBtn.addEventListener('click', () => {
        slugEl.readOnly = !slugEl.readOnly;
        unlockSlugBtn.textContent = slugEl.readOnly ? 'Unlock Custom Slug' : 'Lock Slug';
        if (!slugEl.readOnly) {
          slugEl.focus();
          slugTouched = true;
        }
      });
    }
    const syncCanonicalFromSlug = () => {
      if (canonicalInput && !canonicalInput.dataset.touched) {
        const s = (slugEl && slugEl.value.trim()) || 'your-article-slug';
        canonicalInput.value = 'http://demo.sanjeevkumarmalik.in/blogs/' + s;
      }
    };
    if (canonicalInput) {
      canonicalInput.addEventListener('input', () => { canonicalInput.dataset.touched = '1'; });
    }
    if (slugEl) slugEl.addEventListener('input', syncCanonicalFromSlug);
    if (titleEl) titleEl.addEventListener('input', syncCanonicalFromSlug);

    function bindCharCounter(inputId, counterId) {
      const inp = document.getElementById(inputId);
      const cnt = document.getElementById(counterId);
      if (!inp || !cnt) return;
      const upd = () => { cnt.textContent = inp.value.length + ' chars'; };
      inp.addEventListener('input', upd);
      upd();
    }
    bindCharCounter('blogTitle', 'titleCharCount');
    bindCharCounter('blogExcerpt', 'excerptCharCount');
    bindCharCounter('metaTitle', 'metaTitleCharCount');
    bindCharCounter('metaDescription', 'metaDescCharCount');

    const toggleMdPrevBtn = document.getElementById('toggleMdPreviewBtn');
    const mdLivePrevEl = document.getElementById('markdownLivePreview');
    if (toggleMdPrevBtn && mdLivePrevEl) {
      toggleMdPrevBtn.addEventListener('click', () => {
        const isOpen = mdLivePrevEl.classList.toggle('is-open');
        if (isOpen) mdLivePrevEl.innerHTML = markdownToHtml(markdownEl ? markdownEl.value : '');
      });
    }

    const tagsInput = document.getElementById('blogTags');
    const tagChips = document.querySelectorAll('#quickTagsList .admin-tag-chip');
    const refreshTagChips = () => {
      if (!tagsInput) return;
      const cur = tagsInput.value.split(',').map((s) => s.trim().toLowerCase()).filter(Boolean);
      tagChips.forEach((chip) => {
        const t = (chip.getAttribute('data-tag') || '').toLowerCase();
        chip.classList.toggle('is-active', cur.includes(t));
      });
    };
    tagChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        if (!tagsInput) return;
        const t = chip.getAttribute('data-tag') || '';
        const list = tagsInput.value.split(',').map((s) => s.trim()).filter(Boolean);
        const idx = list.findIndex((x) => x.toLowerCase() === t.toLowerCase());
        if (idx >= 0) list.splice(idx, 1);
        else list.push(t);
        tagsInput.value = list.join(', ');
        refreshTagChips();
        markDirty();
      });
    });
    if (tagsInput) {
      tagsInput.addEventListener('input', refreshTagChips);
      refreshTagChips();
    }

    const coverDimsEl = document.getElementById('coverImageDimensions');
    if (imgEl && coverDimsEl) {
      const updateCoverDims = () => {
        if (imgEl.naturalWidth && imgEl.naturalHeight) {
          coverDimsEl.textContent = `Detected: ${imgEl.naturalWidth} × ${imgEl.naturalHeight} px (Recommended: 1600 × 900)`;
        }
      };
      imgEl.addEventListener('load', updateCoverDims);
      if (imgEl.complete && imgEl.naturalWidth) updateCoverDims();
    }

    form.addEventListener('submit', () => {
      syncContentToTextarea();
      isSubmitting = true;
      isDirty = false;
    });

    window.addEventListener('beforeunload', (e) => {
      if (isDirty && !isSubmitting) {
        e.preventDefault();
        e.returnValue = '';
      }
    });

    const inlinePreviewBtn = document.getElementById('inlinePreviewBtn');
    const inlinePreviewPanel = document.getElementById('inlinePreviewPanel');
    const inlinePreviewFrame = document.getElementById('inlinePreviewFrame');
    const backToEditorBtn = document.getElementById('backToEditorBtn');
    const deviceBtns = document.querySelectorAll('.preview-device-btn');
    let savedScrollY = 0;

    async function openInlinePreview() {
      syncContentToTextarea();
      savedScrollY = window.scrollY;
      const fd = new FormData();
      const fields = {
        _csrf_token: csrfToken,
        title: titleEl ? titleEl.value : '',
        slug: slugEl ? slugEl.value : '',
        excerpt: (document.getElementById('blogExcerpt') || {}).value || '',
        content: hiddenContent.value || '',
        category_id: (document.getElementById('blogCategory') || {}).value || '',
        tags: (document.getElementById('blogTags') || {}).value || '',
        featured_image_alt: (document.getElementById('featuredAlt') || {}).value || '',
        featured_image_caption: (document.getElementById('featuredCaption') || {}).value || '',
        author_name: (document.getElementById('authorName') || {}).value || '',
        author_designation: (document.getElementById('authorDesignation') || {}).value || '',
        author_bio: (document.getElementById('authorBio') || {}).value || '',
        existing_author_image: (document.getElementById('existingAuthorImage') || {}).value || '',
        author_image_data: authorImageDataUrl || '',
        sidebar_cta_enabled: (document.getElementById('sidebarCtaEnabled') || {}).checked ? '1' : '0',
        sidebar_cta_heading: (document.getElementById('sidebarCtaHeading') || {}).value || '',
        sidebar_cta_desc: (document.getElementById('sidebarCtaDesc') || {}).value || '',
        sidebar_cta_btn: (document.getElementById('sidebarCtaBtn') || {}).value || '',
        meta_title: (document.getElementById('metaTitle') || {}).value || '',
        meta_description: (document.getElementById('metaDescription') || {}).value || '',
        meta_keywords: (document.getElementById('metaKeywords') || {}).value || '',
        schema_type: (document.getElementById('schemaTypeSelect') || {}).value || 'BlogPosting',
        custom_schema_name: (document.getElementById('customSchemaName') || {}).value || '',
        schema_json: (document.getElementById('schemaJson') || {}).value || '',
        existing_featured_image: (document.getElementById('existingFeaturedImage') || {}).value || '',
        featured_image_data: featuredImageDataUrl || '',
      };
      Object.keys(fields).forEach((k) => fd.append(k, fields[k]));

      if (inlinePreviewBtn) inlinePreviewBtn.textContent = 'Rendering Preview...';
      try {
        const res = await fetch('/admin/blogs/preview.php', { method: 'POST', body: fd });
        const html = await res.text();
        if (!res.ok) {
          window.alert('Could not render preview.');
          return;
        }
        inlinePreviewFrame.srcdoc = html;
        form.style.display = 'none';
        inlinePreviewPanel.classList.add('is-active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } catch (err) {
        window.alert('Network error while rendering preview.');
      } finally {
        if (inlinePreviewBtn) inlinePreviewBtn.textContent = 'Preview Article';
      }
    }

    if (inlinePreviewBtn) {
      inlinePreviewBtn.addEventListener('click', openInlinePreview);
    }

    const closePreviewBtn = document.getElementById('closePreviewBtn');
    [backToEditorBtn, closePreviewBtn].forEach((btn) => {
      if (btn) {
        btn.addEventListener('click', () => {
          inlinePreviewPanel.classList.remove('is-active');
          form.style.display = 'block';
          window.scrollTo({ top: savedScrollY, behavior: 'auto' });
        });
      }
    });

    deviceBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const w = btn.getAttribute('data-width') || '100%';
        inlinePreviewFrame.style.width = w;
        deviceBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      });
    });

    if (new URLSearchParams(window.location.search).get('preview') === '1') {
      openInlinePreview();
    }

    // Schema Markup (JSON-LD) controls
    const schemaTypeEl = document.getElementById('schemaTypeSelect');
    const customSchemaGroup = document.getElementById('customSchemaNameGroup');
    const customSchemaNameEl = document.getElementById('customSchemaName');
    const schemaJsonEl = document.getElementById('schemaJson');
    const schemaMsgEl = document.getElementById('schemaValidationMsg');
    const schemaPrevEl = document.getElementById('schemaPreviewBox');
    const genSchemaBtn = document.getElementById('generateSchemaBtn');
    const valSchemaBtn = document.getElementById('validateSchemaBtn');
    const fmtSchemaBtn = document.getElementById('formatSchemaBtn');

    function toggleCustomSchemaField() {
      if (!schemaTypeEl || !customSchemaGroup) return;
      const isCustom = schemaTypeEl.value === 'Custom';
      customSchemaGroup.style.display = isCustom ? '' : 'none';
      if (customSchemaNameEl) customSchemaNameEl.required = isCustom;
    }
    if (schemaTypeEl) {
      schemaTypeEl.addEventListener('change', () => {
        toggleCustomSchemaField();
        validateSchemaClient();
      });
      toggleCustomSchemaField();
    }

    function showSchemaMsg(ok, text) {
      if (!schemaMsgEl) return;
      schemaMsgEl.className = 'schema-validation-msg ' + (ok ? 'is-ok' : 'is-error');
      schemaMsgEl.textContent = text;
    }

    function updateSchemaPreview() {
      if (!schemaPrevEl || !schemaJsonEl) return;
      const raw = schemaJsonEl.value.trim();
      if (!raw) {
        schemaPrevEl.innerHTML = '<strong>Auto-fallback active:</strong> A valid <code>BlogPosting</code> JSON-LD block will be generated automatically if left blank.';
        return;
      }
      try {
        const obj = JSON.parse(raw);
        schemaPrevEl.innerHTML =
          `<strong>@type:</strong> ${escapeHtml(obj['@type'] || 'Unknown')} &nbsp;|&nbsp; ` +
          `<strong>headline:</strong> ${escapeHtml(obj.headline || '(none)')} &nbsp;|&nbsp; ` +
          `<strong>@context:</strong> ${escapeHtml(obj['@context'] || '(missing)')}`;
      } catch {
        schemaPrevEl.innerHTML = '<strong>Invalid JSON:</strong> Fix syntax errors to preview structured data.';
      }
    }

    function validateSchemaClient() {
      if (!schemaJsonEl) return false;
      const raw = schemaJsonEl.value.trim();
      if (!raw) {
        showSchemaMsg(true, 'Blank schema: default BlogPosting schema will be generated automatically.');
        updateSchemaPreview();
        return true;
      }
      try {
        const obj = JSON.parse(raw);
        if (!obj || typeof obj !== 'object' || Array.isArray(obj)) {
          showSchemaMsg(false, 'Validation error: Schema must be a JSON object.');
          return false;
        }
        const ctx = String(obj['@context'] || '').toLowerCase();
        const type = String(obj['@type'] || '').trim();
        const selectedMode = schemaTypeEl ? schemaTypeEl.value : 'BlogPosting';
        if (!ctx.includes('schema.org')) {
          showSchemaMsg(false, 'Validation error: @context must reference https://schema.org.');
          return false;
        }
        if (!type) {
          showSchemaMsg(false, 'Validation error: @type is required.');
          return false;
        }
        if (selectedMode === 'Custom') {
          const customName = customSchemaNameEl ? customSchemaNameEl.value.trim() : '';
          if (!customName) {
            showSchemaMsg(false, 'Validation error: Custom Schema Name is required when Schema Type is Custom.');
            return false;
          }
          if (type !== customName) {
            showSchemaMsg(false, `Validation error: Custom Schema Name ('${customName}') must match JSON-LD @type ('${type}').`);
            return false;
          }
        } else if (!['BlogPosting', 'Article', 'NewsArticle'].includes(type)) {
          showSchemaMsg(false, 'Validation error: @type must be Article, BlogPosting, or NewsArticle (or select Custom).');
          return false;
        }
        showSchemaMsg(true, `Valid ${type} JSON-LD schema.`);
        updateSchemaPreview();
        return true;
      } catch (e) {
        showSchemaMsg(false, 'JSON syntax error: ' + e.message);
        updateSchemaPreview();
        return false;
      }
    }

    if (genSchemaBtn && schemaJsonEl) {
      genSchemaBtn.addEventListener('click', () => {
        const selected = schemaTypeEl ? schemaTypeEl.value : 'BlogPosting';
        if (selected === 'Custom' && schemaJsonEl.value.trim() !== '') {
          validateSchemaClient();
          return;
        }
        const type = selected === 'Custom'
          ? ((customSchemaNameEl && customSchemaNameEl.value.trim()) || 'Service')
          : selected;
        const title = titleEl ? titleEl.value.trim() : '';
        const slug = slugEl ? toSlug(slugEl.value || title) : 'article';
        const desc = ((document.getElementById('metaDescription') || {}).value || (document.getElementById('blogExcerpt') || {}).value || '').trim();
        const img = (document.getElementById('existingFeaturedImage') || {}).value || '/assets/images/Web-Development.webp';
        const url = 'http://demo.sanjeevkumarmalik.in/blogs/' + (slug || 'article');
        const nowIso = new Date().toISOString();
        const authorNameVal = ((document.getElementById('authorName') || {}).value || '').trim() || 'Sanjeev Kumar Malik';
        const starter = {
          '@context': 'https://schema.org',
          '@type': type,
          headline: title || 'Article Headline',
          description: desc || 'Article summary',
          image: img.startsWith('http') ? img : ('http://demo.sanjeevkumarmalik.in' + img),
          author: { '@type': 'Person', name: authorNameVal },
          publisher: { '@type': 'Organization', name: 'Sanjeev Kumar Malik' },
          datePublished: nowIso,
          dateModified: nowIso,
          mainEntityOfPage: { '@type': 'WebPage', '@id': url },
        };
        schemaJsonEl.value = JSON.stringify(starter, null, 2);
        validateSchemaClient();
        markDirty();
      });
    }

    if (valSchemaBtn) valSchemaBtn.addEventListener('click', validateSchemaClient);
    if (fmtSchemaBtn && schemaJsonEl) {
      fmtSchemaBtn.addEventListener('click', () => {
        try {
          const parsed = JSON.parse(schemaJsonEl.value.trim());
          schemaJsonEl.value = JSON.stringify(parsed, null, 2);
          validateSchemaClient();
          markDirty();
        } catch (e) {
          showSchemaMsg(false, 'Cannot format invalid JSON: ' + e.message);
        }
      });
    }
    if (schemaJsonEl) {
      schemaJsonEl.addEventListener('input', updateSchemaPreview);
      updateSchemaPreview();
    }

    // =========================================================================
    // SECTION 03: FAQ BUILDER & SECTION 02: MULTI-PANEL SCHEMA WORKSPACE
    // =========================================================================
    const faqListEl = document.getElementById('faqBuilderList');
    const faqEmptyEl = document.getElementById('faqEmptyState');
    const addFaqBtn = document.getElementById('addFaqBtn');
    const toggleFaqPreviewBtn = document.getElementById('toggleFaqPreviewBtn');
    const faqLayoutPreviewEl = document.getElementById('faqLayoutPreview');
    const faqItems = [];

    // Parse existing FAQs if editing an article that already has #articleFaqSection
    if (hiddenContent && hiddenContent.value) {
      const tmpFaqDoc = new DOMParser().parseFromString(hiddenContent.value, 'text/html');
      const existingSec = tmpFaqDoc.getElementById('articleFaqSection');
      if (existingSec) {
        existingSec.querySelectorAll('.faq-item').forEach((item) => {
          const q = (item.querySelector('.faq-question-btn span')?.textContent || '').trim();
          const a = (item.querySelector('.faq-answer')?.textContent || '').trim();
          if (q || a) faqItems.push({ q, a });
        });
        if (visualSurface) {
          const vsSec = visualSurface.querySelector('#articleFaqSection');
          if (vsSec) vsSec.remove();
        }
      }
    }

    window.__buildFaqHtmlBlock = () => {
      const valid = faqItems.filter((it) => it.q.trim() && it.a.trim());
      if (!valid.length) return '';
      let html = '<section class="article-faq-section" id="articleFaqSection" style="margin-top:2.25rem;"><h2>Frequently Asked Questions</h2><div class="faq-accordion">';
      valid.forEach((it) => {
        html += `<div class="faq-item"><button type="button" class="faq-question-btn" aria-expanded="false"><span>${escapeHtml(it.q.trim())}</span><svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg></button><div class="faq-answer">${escapeHtml(it.a.trim())}</div></div>`;
      });
      html += '</div></section>';
      return html;
    };

    function renderFaqs() {
      if (!faqListEl || !faqEmptyEl) return;
      faqListEl.innerHTML = '';
      faqEmptyEl.style.display = faqItems.length ? 'none' : 'block';
      faqItems.forEach((item, idx) => {
        const card = document.createElement('div');
        card.className = 'faq-builder-card';
        card.innerHTML = `
          <div class="faq-builder-card-head">
            <strong style="font-size:0.84rem; color:var(--adm-heading);">FAQ #${idx + 1}</strong>
            <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
              <button type="button" class="admin-btn-ghost admin-btn-sm js-faq-up" data-idx="${idx}" ${idx === 0 ? 'disabled' : ''}>↑</button>
              <button type="button" class="admin-btn-ghost admin-btn-sm js-faq-down" data-idx="${idx}" ${idx === faqItems.length - 1 ? 'disabled' : ''}>↓</button>
              <button type="button" class="admin-btn-danger admin-btn-sm js-faq-del" data-idx="${idx}">Delete</button>
            </div>
          </div>
          <div class="admin-form-group">
            <label>Question *</label>
            <input type="text" class="admin-input js-faq-q" data-idx="${idx}" value="${escapeHtml(item.q)}" placeholder="Enter question...">
          </div>
          <div class="admin-form-group" style="margin-bottom:0;">
            <label>Answer *</label>
            <textarea class="admin-textarea js-faq-a" data-idx="${idx}" style="min-height:70px;" placeholder="Enter clear answer...">${escapeHtml(item.a)}</textarea>
          </div>
        `;
        faqListEl.appendChild(card);
      });

      faqListEl.querySelectorAll('.js-faq-q').forEach((el) => {
        el.addEventListener('input', () => {
          faqItems[Number(el.dataset.idx)].q = el.value;
          markDirty();
          refreshAutoSchemas();
        });
      });
      faqListEl.querySelectorAll('.js-faq-a').forEach((el) => {
        el.addEventListener('input', () => {
          faqItems[Number(el.dataset.idx)].a = el.value;
          markDirty();
          refreshAutoSchemas();
        });
      });
      faqListEl.querySelectorAll('.js-faq-up').forEach((el) => {
        el.addEventListener('click', () => {
          const i = Number(el.dataset.idx);
          if (i > 0) {
            [faqItems[i - 1], faqItems[i]] = [faqItems[i], faqItems[i - 1]];
            renderFaqs();
            refreshAutoSchemas();
            markDirty();
          }
        });
      });
      faqListEl.querySelectorAll('.js-faq-down').forEach((el) => {
        el.addEventListener('click', () => {
          const i = Number(el.dataset.idx);
          if (i < faqItems.length - 1) {
            [faqItems[i + 1], faqItems[i]] = [faqItems[i], faqItems[i + 1]];
            renderFaqs();
            refreshAutoSchemas();
            markDirty();
          }
        });
      });
      faqListEl.querySelectorAll('.js-faq-del').forEach((el) => {
        el.addEventListener('click', () => {
          faqItems.splice(Number(el.dataset.idx), 1);
          renderFaqs();
          refreshAutoSchemas();
          markDirty();
        });
      });
      if (faqLayoutPreviewEl && faqLayoutPreviewEl.classList.contains('is-open')) {
        faqLayoutPreviewEl.innerHTML = window.__buildFaqHtmlBlock() || '<em>No valid FAQ items to preview.</em>';
      }
    }

    if (addFaqBtn) {
      addFaqBtn.addEventListener('click', () => {
        faqItems.push({ q: '', a: '' });
        renderFaqs();
        if (faqListEl) {
          faqListEl.scrollTo({ top: faqListEl.scrollHeight, behavior: 'smooth' });
          const lastInput = faqListEl.querySelector('.faq-builder-card:last-child input');
          if (lastInput) lastInput.focus({ preventScroll: true });
        }
        markDirty();
      });
    }
    if (toggleFaqPreviewBtn && faqLayoutPreviewEl) {
      toggleFaqPreviewBtn.addEventListener('click', () => {
        const open = faqLayoutPreviewEl.classList.toggle('is-open');
        if (open) {
          faqLayoutPreviewEl.innerHTML = window.__buildFaqHtmlBlock() || '<em>No valid FAQ items to preview.</em>';
        }
      });
    }
    renderFaqs();

    // Schema Sub-Editors (Option A: Auto-generated @graph vs Option B: Custom JSON)
    const combinedPrevEl = document.getElementById('combinedSchemaPreview');
    const combinedStatusEl = document.getElementById('combinedSchemaStatus');
    const copyCombinedBtn = document.getElementById('copyCombinedSchemaBtn');
    const customUploadBar = document.getElementById('customJsonUploadBar');
    const customFileInp = document.getElementById('customSchemaFileInput');
    const customUploadErr = document.getElementById('customSchemaUploadError');
    const modeRadios = document.querySelectorAll('input[name="schema_mode_choice"]');
    let schemaMode = 'auto';
    const panelEdited = { org: false, breadcrumb: false, blogposting: false, faq: false, custom: false };

    function buildPanelTemplate(panelId) {
      const base = 'http://demo.sanjeevkumarmalik.in';
      const title = (titleEl && titleEl.value.trim()) || 'Article Headline';
      const slug = (slugEl && toSlug(slugEl.value || title)) || 'article';
      const url = base + '/blogs/' + slug;
      const desc = ((document.getElementById('metaDescription') || {}).value || (document.getElementById('blogExcerpt') || {}).value || '').trim() || title;
      const img = (document.getElementById('existingFeaturedImage') || {}).value || '/assets/images/Web-Development.webp';
      const absImg = img.startsWith('http') ? img : (base + img);
      const authorName = ((document.getElementById('authorName') || {}).value || '').trim() || 'Sanjeev Kumar Malik';
      const pubVal = (document.getElementById('publishedAtInput') || {}).value;
      const pubIso = pubVal ? new Date(pubVal).toISOString() : new Date().toISOString();

      if (panelId === 'org') {
        return {
          '@type': 'Organization',
          '@id': base + '/#organization',
          name: 'Sanjeev Kumar Malik',
          url: base + '/',
        };
      }
      if (panelId === 'breadcrumb') {
        return {
          '@type': 'BreadcrumbList',
          '@id': url + '#breadcrumbs',
          itemListElement: [
            { '@type': 'ListItem', position: 1, name: 'Home', item: base + '/' },
            { '@type': 'ListItem', position: 2, name: 'Blogs', item: base + '/blogs' },
            { '@type': 'ListItem', position: 3, name: title, item: url },
          ],
        };
      }
      if (panelId === 'blogposting') {
        return {
          '@type': 'BlogPosting',
          '@id': url + '#article',
          headline: title,
          description: desc,
          url: url,
          image: absImg,
          inLanguage: 'en',
          datePublished: pubIso,
          dateModified: new Date().toISOString(),
          author: { '@type': 'Person', '@id': base + '/#person', name: authorName },
          publisher: { '@id': base + '/#organization' },
          mainEntityOfPage: { '@type': 'WebPage', '@id': url },
        };
      }
      if (panelId === 'faq') {
        const validFaqs = faqItems.filter((f) => f.q.trim() && f.a.trim());
        if (!validFaqs.length) return null;
        return {
          '@type': 'FAQPage',
          '@id': url + '#faq',
          mainEntity: validFaqs.map((f) => ({
            '@type': 'Question',
            name: f.q.trim(),
            acceptedAnswer: { '@type': 'Answer', text: f.a.trim() },
          })),
        };
      }
      const cName = (customSchemaNameEl && customSchemaNameEl.value.trim()) || 'WebPage';
      return { '@context': 'https://schema.org', '@type': cName, name: title, url: url };
    }

    function setPanelStatus(panelId, ok, msg) {
      const pill = document.getElementById('status_' + panelId);
      const box = document.getElementById('msg_' + panelId);
      if (pill) {
        pill.textContent = ok ? 'Valid JSON-LD' : 'Invalid JSON-LD';
        pill.className = 'schema-status-pill ' + (ok ? 'is-valid' : 'is-invalid');
      }
      if (box && msg !== undefined) {
        box.className = 'schema-validation-msg ' + (ok ? 'is-ok' : 'is-error');
        box.textContent = msg;
      }
    }

    const schemaCheckboxes = document.querySelectorAll('.js-schema-select');
    const isPanelChecked = (pid) => {
      const cb = document.querySelector(`.js-schema-select[value="${pid}"]`);
      return cb ? cb.checked : false;
    };

    const syncCheckboxUI = () => {
      schemaCheckboxes.forEach((cb) => {
        const pid = cb.value;
        cb.closest('.schema-checkbox-pill')?.classList.toggle('is-checked', cb.checked);
        const card = document.querySelector(`.schema-subcard[data-schema-panel="${pid}"]`);
        if (card) card.style.display = cb.checked ? 'block' : 'none';
      });
    };

    schemaCheckboxes.forEach((cb) => {
      cb.addEventListener('change', () => {
        syncCheckboxUI();
        updateCombinedSchema();
        markDirty();
      });
    });

    function updateCombinedSchema() {
      if (!combinedPrevEl || !schemaJsonEl) return;
      if (schemaMode === 'custom') {
        const rawC = (document.getElementById('schemaField_custom') || {}).value || '';
        combinedPrevEl.value = rawC;
        try {
          const parsed = JSON.parse(rawC);
          if (!parsed || typeof parsed !== 'object') throw new Error('Must be JSON object');
          schemaJsonEl.value = JSON.stringify(parsed, null, 2);
          if (combinedStatusEl) {
            combinedStatusEl.textContent = 'Valid Combined JSON-LD';
            combinedStatusEl.className = 'schema-status-pill is-valid';
          }
        } catch {
          if (combinedStatusEl) {
            combinedStatusEl.textContent = 'Invalid JSON-LD — Please correct the errors.';
            combinedStatusEl.className = 'schema-status-pill is-invalid';
          }
        }
        return;
      }

      const graph = [];
      let allOk = true;
      ['org', 'breadcrumb', 'blogposting', 'faq', 'custom'].forEach((pid) => {
        if (!isPanelChecked(pid)) return;
        const ta = document.getElementById('schemaField_' + pid);
        if (!ta || !ta.value.trim()) return;
        try {
          const obj = JSON.parse(ta.value);
          if (obj && typeof obj === 'object') {
            graph.push(obj);
            setPanelStatus(pid, true);
          }
        } catch {
          allOk = false;
          setPanelStatus(pid, false);
        }
      });

      const combined = { '@context': 'https://schema.org', '@graph': graph };
      const jsonStr = JSON.stringify(combined, null, 2);
      combinedPrevEl.value = jsonStr;
      schemaJsonEl.value = jsonStr;
      if (combinedStatusEl) {
        combinedStatusEl.textContent = allOk ? 'Valid Combined JSON-LD' : 'Invalid JSON-LD — Please correct the errors.';
        combinedStatusEl.className = 'schema-status-pill ' + (allOk ? 'is-valid' : 'is-invalid');
      }
    }

    function refreshAutoSchemas(force) {
      ['org', 'breadcrumb', 'blogposting', 'faq'].forEach((pid) => {
        if (panelEdited[pid] && !force) return;
        const ta = document.getElementById('schemaField_' + pid);
        if (!ta) return;
        const tpl = buildPanelTemplate(pid);
        ta.value = tpl ? JSON.stringify(tpl, null, 2) : '';
      });
      syncCheckboxUI();
      updateCombinedSchema();
    }

    // Initialize from existing DB schema if present on Edit
    if (faqItems.length > 0) {
      const faqCb = document.querySelector('.js-schema-select[value="faq"]');
      if (faqCb) faqCb.checked = true;
    }
    if (schemaJsonEl && schemaJsonEl.value.trim()) {
      try {
        const existing = JSON.parse(schemaJsonEl.value.trim());
        if (existing && Array.isArray(existing['@graph'])) {
          refreshAutoSchemas(true);
        } else if (existing && existing['@type']) {
          const customTa = document.getElementById('schemaField_custom');
          if (customTa) customTa.value = JSON.stringify(existing, null, 2);
          const customCb = document.querySelector('.js-schema-select[value="custom"]');
          if (existing['@type'] !== 'BlogPosting' && existing['@type'] !== 'Article' && existing['@type'] !== 'NewsArticle') {
            schemaMode = 'custom';
            const optC = document.querySelector('input[name="schema_mode_choice"][value="custom"]');
            if (optC) optC.checked = true;
            if (customCb) customCb.checked = true;
            if (customUploadBar) customUploadBar.style.display = 'block';
          }
          refreshAutoSchemas(false);
        }
      } catch {
        refreshAutoSchemas(true);
      }
    } else {
      refreshAutoSchemas(true);
    }

    ['blogTitle', 'blogSlug', 'blogExcerpt', 'metaDescription', 'authorName', 'publishedAtInput'].forEach((fid) => {
      const el = document.getElementById(fid);
      if (el) el.addEventListener('input', () => refreshAutoSchemas(false));
    });

    modeRadios.forEach((rad) => {
      rad.addEventListener('change', () => {
        schemaMode = rad.value;
        document.getElementById('schemaOptAutoLabel')?.classList.toggle('is-selected', schemaMode === 'auto');
        document.getElementById('schemaOptCustomLabel')?.classList.toggle('is-selected', schemaMode === 'custom');
        if (customUploadBar) customUploadBar.style.display = schemaMode === 'custom' ? 'block' : 'none';
        if (schemaMode === 'custom') {
          const customCb = document.querySelector('.js-schema-select[value="custom"]');
          if (customCb) customCb.checked = true;
          syncCheckboxUI();
        }
        updateCombinedSchema();
      });
    });

    if (customFileInp) {
      customFileInp.addEventListener('change', () => {
        const file = customFileInp.files && customFileInp.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
          try {
            const parsed = JSON.parse(String(ev.target.result || ''));
            if (!parsed || typeof parsed !== 'object') throw new Error('File must contain a valid JSON object.');
            const customTa = document.getElementById('schemaField_custom');
            if (customTa) customTa.value = JSON.stringify(parsed, null, 2);
            if (customUploadErr) {
              customUploadErr.className = 'schema-validation-msg is-ok';
              customUploadErr.textContent = 'Valid JSON-LD uploaded.';
            }
            updateCombinedSchema();
            markDirty();
          } catch (err) {
            if (customUploadErr) {
              customUploadErr.className = 'schema-validation-msg is-error';
              customUploadErr.textContent = 'Invalid JSON file: ' + err.message;
            }
          }
        };
        reader.readAsText(file);
      });
    }

    document.querySelectorAll('.js-schema-textarea').forEach((ta) => {
      ta.addEventListener('input', () => {
        panelEdited[ta.dataset.panel] = true;
        updateCombinedSchema();
        markDirty();
      });
    });

    document.querySelectorAll('.js-schema-validate').forEach((btn) => {
      btn.addEventListener('click', () => {
        const pid = btn.dataset.panel;
        const ta = document.getElementById('schemaField_' + pid);
        if (!ta) return;
        if (!ta.value.trim() && pid === 'faq') {
          setPanelStatus(pid, true, 'No FAQ entries — FAQPage schema omitted.');
          return;
        }
        try {
          const parsed = JSON.parse(ta.value);
          if (!parsed || typeof parsed !== 'object' || !parsed['@type']) {
            throw new Error('JSON object with @type is required.');
          }
          setPanelStatus(pid, true, 'Valid JSON-LD');
        } catch (err) {
          setPanelStatus(pid, false, 'Invalid JSON-LD — ' + err.message);
        }
        updateCombinedSchema();
      });
    });

    document.querySelectorAll('.js-schema-copy').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const ta = document.getElementById('schemaField_' + btn.dataset.panel);
        if (ta && navigator.clipboard) {
          await navigator.clipboard.writeText(ta.value);
          const orig = btn.textContent;
          btn.textContent = 'Copied!';
          setTimeout(() => { btn.textContent = orig; }, 1200);
        }
      });
    });

    document.querySelectorAll('.js-schema-reset').forEach((btn) => {
      btn.addEventListener('click', () => {
        const pid = btn.dataset.panel;
        panelEdited[pid] = false;
        const ta = document.getElementById('schemaField_' + pid);
        const tpl = buildPanelTemplate(pid);
        if (ta) ta.value = tpl ? JSON.stringify(tpl, null, 2) : '';
        setPanelStatus(pid, true, 'Reset to Generated Template');
        updateCombinedSchema();
      });
    });

    document.querySelectorAll('.js-schema-toggle').forEach((btn) => {
      btn.addEventListener('click', () => {
        const card = document.querySelector(`.schema-subcard[data-schema-panel="${btn.dataset.panel}"]`);
        if (!card) return;
        const collapsed = card.classList.toggle('is-collapsed');
        btn.textContent = collapsed ? 'Expand' : 'Collapse';
      });
    });

    if (copyCombinedBtn && combinedPrevEl) {
      copyCombinedBtn.addEventListener('click', async () => {
        if (navigator.clipboard) {
          await navigator.clipboard.writeText(combinedPrevEl.value);
          const orig = copyCombinedBtn.textContent;
          copyCombinedBtn.textContent = 'Copied!';
          setTimeout(() => { copyCombinedBtn.textContent = orig; }, 1200);
        }
      });
    }
  });
})();
