<?php
declare(strict_types=1);
/**
 * Unified Full Workspace Blog Editor (Create & Edit).
 * Consistent Two-Column Grid across Desktop & Tablet; Single-Column on Mobile.
 */
$actionUrl = $isEdit ? '/admin/blogs/edit.php?id=' . (int) $id : '/admin/blogs/create.php';
$existingImg = $isEdit && !empty($blog['featured_image']) ? (string) $blog['featured_image'] : '';
$existingAuthorImg = $isEdit && !empty($blog['author_image']) ? (string) $blog['author_image'] : '';
$allDbTags = [];
try {
    $allDbTags = $pdo->query('SELECT name FROM tags ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Throwable $ex) {
    $allDbTags = [];
}

$detectedSchemaType = $form['schema_type'] ?? 'BlogPosting';
$customSchemaNameVal = trim((string) ($form['custom_schema_name'] ?? ''));
if ($customSchemaNameVal !== '') {
    $detectedSchemaType = 'Custom';
} elseif (!empty($form['schema_json'])) {
    $dec = json_decode((string) $form['schema_json'], true);
    if (is_array($dec) && !empty($dec['@type'])) {
        if (in_array($dec['@type'], ['Article', 'BlogPosting', 'NewsArticle'], true)) {
            $detectedSchemaType = (string) $dec['@type'];
        } else {
            $detectedSchemaType = 'Custom';
            $customSchemaNameVal = (string) $dec['@type'];
        }
    }
}
$defaultAuthorName = trim((string) ($form['author_name'] ?? '')) ?: 'Sanjeev Kumar Malik';
$defaultAuthorRole = trim((string) ($form['author_designation'] ?? '')) ?: 'Principal Web Architect';
$slugPreviewVal = $form['slug'] !== '' ? $form['slug'] : 'your-article-slug';
?>
<?php if ($error !== ''): ?>
  <div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<!-- Individual Article-Only Preview Overlay -->
<div id="inlinePreviewPanel" class="inline-preview-panel" aria-live="polite">
  <div class="inline-preview-toolbar">
    <div style="display:flex; align-items:center; gap:0.65rem; flex-wrap:wrap;">
      <button type="button" id="backToEditorBtn" class="admin-btn-primary admin-btn-sm">← Return to Editor</button>
      <button type="button" id="closePreviewBtn" class="admin-btn-ghost admin-btn-sm">Close Preview</button>
      <span class="status-badge status-published">Preview Full Article (Article-Only)</span>
    </div>
    <div class="preview-device-group" role="group" aria-label="Preview Device Width">
      <button type="button" class="preview-device-btn is-active" data-width="100%">Desktop</button>
      <button type="button" class="preview-device-btn" data-width="768px">Tablet (768px)</button>
      <button type="button" class="preview-device-btn" data-width="390px">Mobile (390px)</button>
    </div>
  </div>
  <div class="inline-preview-stage">
    <iframe id="inlinePreviewFrame" class="inline-preview-frame" title="Individual Blog Article Preview"></iframe>
  </div>
</div>

<form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" id="blogEditorForm">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
  <?php endif; ?>
  <input type="hidden" id="existingFeaturedImage" value="<?= e($existingImg) ?>">
  <input type="hidden" id="existingAuthorImage" value="<?= e($existingAuthorImg) ?>">
  <input type="hidden" id="isEditMode" value="<?= $isEdit ? '1' : '0' ?>">

  <!-- Workspace Header -->
  <div class="workspace-header-bar">
    <div class="workspace-header-meta">
      <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
        <h2><?= $isEdit ? e($form['title'] ?: 'Edit Article') : 'New Article' ?></h2>
        <?php if ($isEdit): ?>
          <span class="badge badge-<?= e($form['status']) ?>"><?= e(ucfirst($form['status'])) ?></span>
        <?php endif; ?>
      </div>
      <div class="workspace-header-sub">Full Workspace Editor</div>
    </div>
    <div class="workspace-header-actions">
      <?php if ($isEdit && ($blog['status'] ?? '') === 'published'): ?>
        <a href="/blogs/<?= e((string) $blog['slug']) ?>" target="_blank" rel="noopener" class="admin-btn-ghost admin-btn-sm">Live ↗</a>
      <?php endif; ?>
      <a href="/admin/blogs/index.php" class="admin-btn-ghost admin-btn-sm">← All Blogs</a>
    </div>
  </div>

  <!-- Consistent 2-Column Workspace Grid (Desktop & Tablet) -> 1-Column Mobile -->
  <div class="admin-editor-layout">

    <!-- ROW 1 LEFT: Article Editorial Details -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Article Editorial Details</h2>
        <a href="/admin/blogs/index.php" class="admin-btn-ghost admin-btn-sm">← All Blogs</a>
      </div>

      <div class="admin-form-group">
        <div class="field-label-row">
          <label for="blogTitle">Article Title *</label>
          <span class="char-counter" id="titleCharCount">0 chars</span>
        </div>
        <input type="text" id="blogTitle" name="title" class="admin-input" value="<?= e($form['title']) ?>" required placeholder="e.g. Headless WordPress Architecture for Enterprise Speed">
      </div>

      <div class="admin-form-group">
        <div class="field-label-row">
          <label for="blogSlug">URL Slug *</label>
          <button type="button" id="unlockSlugBtn" class="admin-btn-ghost admin-btn-sm">Unlock Custom Slug</button>
        </div>
        <div class="slug-input-row">
          <input type="text" id="blogSlug" name="slug" class="admin-input" value="<?= e($form['slug']) ?>" <?= $isEdit ? 'readonly required' : 'readonly placeholder="auto-generated-from-title"' ?>>
        </div>
        <span class="admin-field-hint">Public URL Preview: <code>http://demo.sanjeevkumarmalik.in/blogs/<span id="slugPreview"><?= e($slugPreviewVal) ?></span></code></span>
      </div>

      <div class="admin-form-group" style="margin-bottom:0;">
        <div class="field-label-row">
          <label for="blogExcerpt">Lead Excerpt / Summary *</label>
          <span class="char-counter" id="excerptCharCount">0 chars</span>
        </div>
        <textarea id="blogExcerpt" name="excerpt" class="admin-textarea" required placeholder="Concise summary shown on blog listing cards and metadata..."><?= e($form['excerpt']) ?></textarea>
      </div>
    </div>

    <!-- ROW 1 RIGHT: Publishing & Categorization -->
    <div class="admin-card admin-card-surface">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Publishing &amp; Categorization</h2>
      </div>
      <div class="admin-form-grid">
        <div class="admin-form-group">
          <label for="blogStatus">Publication Status</label>
          <select id="blogStatus" name="status" class="admin-select">
            <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>>Draft (Hidden)</option>
            <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>>Published (Live)</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="blogCategory">Primary Category</label>
          <select id="blogCategory" name="category_id" class="admin-select">
            <option value="">Select Category...</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= (string) $cat['id'] === $form['category_id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="admin-form-group">
        <label for="blogTags">Tags (comma-separated)</label>
        <input type="text" id="blogTags" name="tags" class="admin-input" value="<?= e($form['tags']) ?>" placeholder="WordPress, Security, Performance">
        <?php if (!empty($allDbTags)): ?>
          <div class="admin-tags-quick-list" id="quickTagsList">
            <?php foreach ($allDbTags as $tName): ?>
              <button type="button" class="admin-tag-chip" data-tag="<?= e($tName) ?>">#<?= e($tName) ?></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="admin-form-grid">
        <div class="admin-form-group">
          <label for="publishedAtInput">Publication Date</label>
          <input type="datetime-local" id="publishedAtInput" name="published_at" class="admin-input" value="<?= e($form['published_at'] ?? '') ?>">
        </div>
        <div class="admin-form-group" style="margin-bottom:0;">
          <label for="readingTimeInput">Reading Time (mins)</label>
          <input type="number" id="readingTimeInput" min="1" max="120" class="admin-input" placeholder="Auto">
        </div>
      </div>
    </div>

    <!-- ROW 2 (FULL WIDTH): Article Body Content Editor -->
    <div class="admin-card editor-card--full">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Article Body Content *</h2>
      </div>
      <div class="editor-meta-bar">
        <div class="editor-mode-tabs" role="tablist" aria-label="Editor Mode">
          <button type="button" class="editor-mode-tab is-active" data-mode="visual" role="tab" aria-selected="true">Visual Document Editor</button>
          <button type="button" class="editor-mode-tab" data-mode="markdown" role="tab" aria-selected="false">Markdown &amp; Import</button>
        </div>
        <div class="editor-stats-strip">
          <span id="editorWordCount">0 words</span>
          <span id="editorCharCount">0 chars</span>
          <span id="editorReadTime">1 min read</span>
          <span id="editorUnsavedState" class="unsaved-pill">Saved</span>
        </div>
      </div>

      <div class="visual-doc-toolbar" role="toolbar" aria-label="Document Formatting Tools">
        <div class="visual-toolbar-group">
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="undo" title="Undo (Ctrl+Z)" aria-label="Undo">Undo</button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="redo" title="Redo (Ctrl+Y)" aria-label="Redo">Redo</button>
        </div>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <div class="visual-toolbar-group">
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="formatBlock" data-val="p" title="Paragraph" aria-label="Paragraph">P</button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="formatBlock" data-val="h2" title="Heading 2" aria-label="Heading 2">H2</button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="formatBlock" data-val="h3" title="Heading 3" aria-label="Heading 3">H3</button>
        </div>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <div class="visual-toolbar-group">
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="bold" title="Bold (Ctrl+B)" aria-label="Bold"><strong>B</strong></button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="italic" title="Italic (Ctrl+I)" aria-label="Italic"><em>I</em></button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="underline" title="Underline (Ctrl+U)" aria-label="Underline"><u>U</u></button>
        </div>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <div class="visual-toolbar-group">
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="insertUnorderedList" title="Bulleted List" aria-label="Bulleted List">• List</button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="insertOrderedList" title="Numbered List" aria-label="Numbered List">1. List</button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="formatBlock" data-val="blockquote" title="Blockquote" aria-label="Blockquote">Quote</button>
        </div>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <div class="visual-toolbar-group">
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="createLink" title="Insert Link" aria-label="Insert Link">Link</button>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="unlink" title="Remove Link" aria-label="Remove Link">Unlink</button>
        </div>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <div class="visual-toolbar-group">
          <div class="editor-toolbar-popover-wrap">
            <button type="button" id="tablePickerToggleBtn" class="editor-tool-btn" aria-haspopup="true" aria-expanded="false" title="Insert Table">Table ▾</button>
            <div id="tablePickerPopover" class="editor-popover editor-table-picker" hidden>
              <div id="tablePickerLabel" class="editor-table-picker-label">Insert Table: 3 × 3</div>
              <div id="tablePickerGrid" class="editor-table-picker-grid" role="grid" aria-label="Choose table dimensions"></div>
            </div>
          </div>
          <button type="button" class="editor-tool-btn visual-tool-btn" data-cmd="insertTakeaway" title="Insert Key Takeaway Box" aria-label="Insert Key Takeaway Box">Key Takeaway</button>
        </div>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <div class="visual-toolbar-group">
          <div class="editor-toolbar-popover-wrap">
            <button type="button" id="moreToolsToggleBtn" class="editor-tool-btn" aria-haspopup="true" aria-expanded="false" title="More Formatting Tools">More ▾</button>
            <div id="moreToolsMenu" class="editor-popover editor-more-menu" hidden>
              <button type="button" class="editor-menu-item visual-tool-btn" data-cmd="formatBlock" data-val="h1" title="Heading 1">H1 — Main Heading</button>
              <button type="button" class="editor-menu-item visual-tool-btn" data-cmd="insertImage" title="Upload Inline Image">Image — Inline Upload</button>
              <button type="button" class="editor-menu-item visual-tool-btn" data-cmd="insertHorizontalRule" title="Insert Horizontal Divider">Divider — Rule</button>
              <button type="button" class="editor-menu-item visual-tool-btn" data-cmd="formatBlock" data-val="pre" title="Insert Code Block">Code Block</button>
            </div>
          </div>
        </div>
      </div>
      <div id="tableContextToolbar" class="table-context-toolbar" role="toolbar" aria-label="Table Editing Tools" hidden>
        <span class="table-context-label">Table</span>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="row-above" title="Insert Row Above">+ Row ↑</button>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="row-below" title="Insert Row Below">+ Row ↓</button>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="row-delete" title="Delete Current Row">- Row</button>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="col-left" title="Insert Column Left">+ Col ←</button>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="col-right" title="Insert Column Right">+ Col →</button>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="col-delete" title="Delete Current Column">- Col</button>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="toggle-header-row" title="Toggle Header Row">Hdr Row</button>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="toggle-header-col" title="Toggle Header Column">Hdr Col</button>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="merge-right" title="Merge With Right Cell">Merge →</button>
        <button type="button" class="editor-tool-btn table-ctx-btn" data-table-action="split-cell" title="Split Merged Cell">Split</button>
        <span class="visual-tool-sep" aria-hidden="true"></span>
        <button type="button" class="editor-tool-btn table-ctx-btn editor-tool-btn--danger" data-table-action="delete-table" title="Delete Entire Table">Delete Table</button>
      </div>
      <div id="inlineUploadProgress" class="admin-field-hint" style="display:none; padding:0.35rem 0.65rem; background:rgba(190,24,93,0.10); border-left:1px solid var(--adm-border); border-right:1px solid var(--adm-border);"></div>

      <div id="visualEditorPane">
        <div id="visualDocSurface" class="visual-doc-surface" contenteditable="true" aria-label="Visual Document Editor"></div>
      </div>

      <div id="markdownEditorPane" class="markdown-pane">
        <div class="markdown-toolbar" style="border-radius:0; border-top:none;">
          <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
            <label for="mdFileInput" class="admin-btn-ghost admin-btn-sm" style="margin:0; cursor:pointer;">Import .md File</label>
            <input type="file" id="mdFileInput" accept=".md,.markdown,.txt" style="display:none;">
            <button type="button" id="toggleMdPreviewBtn" class="admin-btn-ghost admin-btn-sm">Toggle Preview</button>
          </div>
          <button type="button" id="convertMdBtn" class="admin-btn-primary admin-btn-sm">Sync to Visual Editor →</button>
        </div>
        <div class="markdown-split-pane">
          <textarea id="markdownEditor" class="admin-textarea markdown-textarea" placeholder="Write or paste Markdown here (## Headings, **bold**, lists, > quotes, | tables |, ```code```)..."></textarea>
          <div id="markdownLivePreview" class="markdown-preview-box"></div>
        </div>
      </div>

      <input type="file" id="inlineImageFile" accept=".jpg,.jpeg,.png,.webp" style="display:none;">
      <textarea id="blogContent" name="content" style="display:none;"><?= e($form['content']) ?></textarea>
    </div>

    <!-- ROW 3 LEFT: Author Bylines -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Author Bylines</h2>
      </div>
      <div class="admin-form-grid">
        <div class="admin-form-group">
          <label for="authorName">Author Name *</label>
          <input type="text" id="authorName" name="author_name" class="admin-input" value="<?= e($defaultAuthorName) ?>" required placeholder="e.g. Sanjeev Kumar Malik">
        </div>
        <div class="admin-form-group">
          <label for="authorDesignation">Author Role / Designation</label>
          <input type="text" id="authorDesignation" name="author_designation" class="admin-input" value="<?= e($defaultAuthorRole) ?>" placeholder="e.g. Principal Web Architect">
        </div>
      </div>
      <div class="admin-form-group">
        <label for="authorImageInput">Author Profile Image (optional · JPG, PNG, WebP · max 3 MB)</label>
        <input type="file" id="authorImageInput" name="author_image" class="admin-input" accept=".jpg,.jpeg,.png,.webp">
        <div class="image-preview-frame" id="authorPreviewBox" style="max-width:120px; <?= $existingAuthorImg !== '' ? '' : 'display:none;' ?>">
          <img id="authorPreviewImg" src="<?= e($existingAuthorImg) ?>" alt="Author profile preview">
        </div>
      </div>
      <div class="admin-form-group" style="margin-bottom:0;">
        <label for="authorBio">Author Bio</label>
        <textarea id="authorBio" name="author_bio" class="admin-textarea" style="min-height:85px;" placeholder="Short editorial biography shown below the article..."><?= e($form['author_bio']) ?></textarea>
      </div>
    </div>

    <!-- ROW 3 RIGHT: Hero Cover Media -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Hero Cover Media</h2>
      </div>
      <div class="admin-form-group">
        <label for="blogImage">Choose Cover Image File (JPG, PNG, WebP · Rec. 1600×900 · max 3 MB)</label>
        <input type="file" id="blogImage" name="featured_image" class="admin-input" accept=".jpg,.jpeg,.png,.webp">
        <div class="hero-media-16x9" id="imagePreviewBox" style="<?= $existingImg !== '' ? '' : 'display:none;' ?>">
          <img id="imagePreviewImg" src="<?= e($existingImg) ?>" alt="Hero cover preview">
        </div>
        <span class="admin-field-hint" id="coverImageDimensions">Recommended: 1600 × 900 px (16:9)</span>
      </div>
      <div class="admin-form-group">
        <label for="featuredAlt">Cover Image Alt Text</label>
        <input type="text" id="featuredAlt" name="featured_image_alt" class="admin-input" value="<?= e($form['featured_image_alt']) ?>" placeholder="Descriptive alt text for SEO & accessibility">
      </div>
      <div class="admin-form-group" style="margin-bottom:0;">
        <label for="featuredCaption">Featured Image Caption (optional)</label>
        <input type="text" id="featuredCaption" name="featured_image_caption" class="admin-input" value="<?= e($form['featured_image_caption']) ?>" placeholder="Optional caption shown below featured image">
      </div>
    </div>

    <!-- ROW 4 LEFT: Search Engine Optimization -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Search Engine Optimization</h2>
      </div>
      <div class="admin-form-grid">
        <div class="admin-form-group">
          <div class="field-label-row">
            <label for="metaTitle">Meta Title</label>
            <span class="char-counter" id="metaTitleCharCount">0 chars</span>
          </div>
          <input type="text" id="metaTitle" name="meta_title" class="admin-input" value="<?= e($form['meta_title']) ?>" placeholder="Defaults to Article Title if blank">
        </div>
        <div class="admin-form-group">
          <label for="metaKeywords">Keywords / Tags</label>
          <input type="text" id="metaKeywords" name="meta_keywords" class="admin-input" value="<?= e($form['meta_keywords']) ?>" placeholder="wordpress, speed, architecture">
        </div>
      </div>
      <div class="admin-form-group">
        <div class="field-label-row">
          <label for="metaDescription">Meta Description</label>
          <span class="char-counter" id="metaDescCharCount">0 chars</span>
        </div>
        <textarea id="metaDescription" name="meta_description" class="admin-textarea" style="min-height:80px;" placeholder="Defaults to Lead Excerpt if blank..."><?= e($form['meta_description']) ?></textarea>
      </div>
      <div class="admin-form-group" style="margin-bottom:0;">
        <div class="field-label-row">
          <label for="canonicalUrlInput">Canonical URL (Optional)</label>
          <span class="char-counter" id="canonicalStatusText">Primary Domain</span>
        </div>
        <input type="url" id="canonicalUrlInput" class="admin-input" value="http://demo.sanjeevkumarmalik.in/blogs/<?= e($slugPreviewVal) ?>" placeholder="http://demo.sanjeevkumarmalik.in/blogs/article-slug">
      </div>
    </div>

    <!-- ROW 4 RIGHT: Frequently Asked Questions -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Frequently Asked Questions</h2>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
          <button type="button" id="toggleFaqPreviewBtn" class="admin-btn-ghost admin-btn-sm">Preview FAQ</button>
          <button type="button" id="addFaqBtn" class="admin-btn-primary admin-btn-sm">+ Add FAQ</button>
        </div>
      </div>
      <div id="faqEmptyState" class="faq-builder-empty">
        No FAQs added yet. Click "+ Add FAQ" above to create questions &amp; answers for readers and search engines.
      </div>
      <div id="faqBuilderList"></div>
      <div id="faqLayoutPreview" class="markdown-preview-box" style="margin-top:0.75rem;"></div>
    </div>

    <!-- ROW 5 (FULL WIDTH): Schema Markup & Generated Schema JSON-LD -->
    <div class="admin-card editor-card--full">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Schema Markup</h2>
        <span class="schema-status-pill is-valid" id="combinedSchemaStatus">Valid Combined JSON-LD</span>
      </div>

      <div class="schema-mode-switch" role="radiogroup" aria-label="Schema Mode">
        <label class="schema-mode-opt is-selected" id="schemaOptAutoLabel">
          <input type="radio" name="schema_mode_choice" value="auto" checked>
          <span><strong>Recommended (Auto-Generated)</strong></span>
        </label>
        <label class="schema-mode-opt" id="schemaOptCustomLabel">
          <input type="radio" name="schema_mode_choice" value="custom">
          <span><strong>Upload JSON File</strong></span>
        </label>
      </div>

      <div id="customJsonUploadBar" style="display:none; margin-bottom:1rem; padding:0.75rem; background:var(--adm-surface); border:1px solid var(--adm-border); border-radius:var(--adm-radius-sm);">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.6rem;">
          <span style="font-size:0.82rem; color:var(--adm-body);">Upload a valid <code>.json</code> JSON-LD file:</span>
          <label for="customSchemaFileInput" class="admin-btn-primary admin-btn-sm" style="margin:0; cursor:pointer;">Choose .json File</label>
          <input type="file" id="customSchemaFileInput" accept=".json,application/json" style="display:none;">
        </div>
        <div id="customSchemaUploadError" class="schema-validation-msg" role="alert"></div>
      </div>

      <!-- Selectable Schema Type Checkboxes -->
      <div class="schema-checkbox-row" id="schemaCheckboxRow" role="group" aria-label="Select Schema Types">
        <label class="schema-checkbox-pill is-checked"><input type="checkbox" class="js-schema-select" value="org" checked> Organization</label>
        <label class="schema-checkbox-pill is-checked"><input type="checkbox" class="js-schema-select" value="breadcrumb" checked> Breadcrumb</label>
        <label class="schema-checkbox-pill is-checked"><input type="checkbox" class="js-schema-select" value="blogposting" checked> BlogPosting</label>
        <label class="schema-checkbox-pill"><input type="checkbox" class="js-schema-select" value="faq"> FAQ</label>
        <label class="schema-checkbox-pill"><input type="checkbox" class="js-schema-select" value="custom"> Custom</label>
      </div>

      <!-- Individual Editors (Shown ONLY when selected) -->
      <div id="schemaSubEditors">
        <?php
        $schemaPanels = [
          ['id' => 'org', 'title' => 'Organization Schema', 'defaultChecked' => true],
          ['id' => 'breadcrumb', 'title' => 'Breadcrumb Schema', 'defaultChecked' => true],
          ['id' => 'blogposting', 'title' => 'BlogPosting Schema', 'defaultChecked' => true],
          ['id' => 'faq', 'title' => 'FAQ Schema', 'defaultChecked' => false],
          ['id' => 'custom', 'title' => 'Custom Schema', 'defaultChecked' => false],
        ];
        foreach ($schemaPanels as $sp):
        ?>
          <div class="schema-subcard" data-schema-panel="<?= e($sp['id']) ?>" style="<?= $sp['defaultChecked'] ? '' : 'display:none;' ?>">
            <div class="schema-subcard-head">
              <div class="schema-subcard-title">
                <span><?= e($sp['title']) ?></span>
                <span class="schema-status-pill is-valid" id="status_<?= e($sp['id']) ?>">Valid JSON-LD</span>
              </div>
              <div class="schema-subcard-actions">
                <button type="button" class="admin-btn-ghost admin-btn-sm js-schema-validate" data-panel="<?= e($sp['id']) ?>">Validate</button>
                <button type="button" class="admin-btn-ghost admin-btn-sm js-schema-copy" data-panel="<?= e($sp['id']) ?>">Copy JSON</button>
                <button type="button" class="admin-btn-ghost admin-btn-sm js-schema-reset" data-panel="<?= e($sp['id']) ?>">Reset</button>
                <button type="button" class="admin-btn-ghost admin-btn-sm js-schema-toggle" data-panel="<?= e($sp['id']) ?>">Collapse</button>
              </div>
            </div>
            <div class="schema-subcard-body">
              <?php if ($sp['id'] === 'custom'): ?>
                <div class="schema-toolbar-row" style="margin-bottom:0.65rem;">
                  <div class="admin-form-group" style="margin-bottom:0; min-width:190px; flex:1;">
                    <label for="schemaTypeSelect">Schema Type</label>
                    <select id="schemaTypeSelect" name="schema_type" class="admin-select">
                      <option value="BlogPosting" <?= $detectedSchemaType === 'BlogPosting' ? 'selected' : '' ?>>BlogPosting (Recommended)</option>
                      <option value="Article" <?= $detectedSchemaType === 'Article' ? 'selected' : '' ?>>Article</option>
                      <option value="NewsArticle" <?= $detectedSchemaType === 'NewsArticle' ? 'selected' : '' ?>>NewsArticle</option>
                      <option value="Custom" <?= $detectedSchemaType === 'Custom' ? 'selected' : '' ?>>Custom</option>
                    </select>
                  </div>
                  <div class="admin-form-group" id="customSchemaNameGroup" style="margin-bottom:0; min-width:200px; flex:1; <?= $detectedSchemaType === 'Custom' ? '' : 'display:none;' ?>">
                    <label for="customSchemaName">Custom Schema Name *</label>
                    <input type="text" id="customSchemaName" name="custom_schema_name" class="admin-input" value="<?= e($customSchemaNameVal) ?>" placeholder="e.g. Service, Product, HowTo">
                  </div>
                </div>
              <?php endif; ?>
              <textarea id="schemaField_<?= e($sp['id']) ?>" class="admin-textarea code-area js-schema-textarea" data-panel="<?= e($sp['id']) ?>" style="min-height:135px;"></textarea>
              <div id="msg_<?= e($sp['id']) ?>" class="schema-validation-msg" role="status"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Combined JSON-LD Preview -->
      <div class="admin-form-group" style="margin-top:1rem; margin-bottom:0;">
        <div class="field-label-row">
          <label for="combinedSchemaPreview">Generated Schema JSON-LD</label>
          <button type="button" id="copyCombinedSchemaBtn" class="admin-btn-primary admin-btn-sm">Copy Combined JSON</button>
        </div>
        <textarea id="combinedSchemaPreview" class="admin-textarea code-area" readonly style="min-height:190px;"></textarea>
        <textarea id="schemaJson" name="schema_json" style="display:none;"><?= e($form['schema_json']) ?></textarea>
        <div id="schemaValidationMsg" class="schema-validation-msg" role="status"></div>
      </div>
    </div>

    <!-- ROW 6 (2-COLUMN PAIR): Sidebar Consultation Form | Publishing Checklist -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Sidebar Consultation Form</h2>
      </div>
      <div class="admin-form-group">
        <label style="display:flex; align-items:center; gap:0.55rem; cursor:pointer; margin:0;">
          <input type="checkbox" id="sidebarCtaEnabled" name="sidebar_cta_enabled" value="1" <?= ($form['sidebar_cta_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
          <span>Enable Sidebar Consultation Form</span>
        </label>
      </div>
      <div class="admin-form-group">
        <label for="sidebarCtaHeading">Consultation Heading</label>
        <input type="text" id="sidebarCtaHeading" name="sidebar_cta_heading" class="admin-input" value="<?= e($form['sidebar_cta_heading']) ?>">
      </div>
      <div class="admin-form-group">
        <label for="sidebarCtaDesc">Consultation Description</label>
        <textarea id="sidebarCtaDesc" name="sidebar_cta_desc" class="admin-textarea" style="min-height:70px;"><?= e($form['sidebar_cta_desc']) ?></textarea>
      </div>
      <div class="admin-form-group" style="margin-bottom:0;">
        <label for="sidebarCtaBtn">Button Label</label>
        <input type="text" id="sidebarCtaBtn" name="sidebar_cta_btn" class="admin-input" value="<?= e($form['sidebar_cta_btn']) ?>">
      </div>
    </div>

    <!-- FINAL ACTION SECTION (Single Instance at Absolute Bottom) -->
    <div class="admin-card admin-card-surface editor-card--full">
      <div class="editor-final-actions-bar">
        <div class="editor-final-actions-meta">
          <strong>Ready to Save or Publish?</strong>
          <span>Preview the isolated article, save as a private draft, or publish live.</span>
        </div>
        <div class="editor-final-actions-btns">
          <button type="button" id="inlinePreviewBtn" class="admin-btn-ghost">Preview Individual Article</button>
          <button type="submit" id="saveDraftBtn" class="admin-btn-ghost">Save as Draft</button>
          <button type="submit" id="publishBlogBtn" class="admin-btn-primary">Publish Article Now</button>
        </div>
      </div>
    </div>

  </div>
</form>

<script src="/admin/js/blog-editor.js" defer></script>
