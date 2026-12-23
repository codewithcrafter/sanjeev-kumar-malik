(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var grid = document.getElementById('blogsGrid');
    var wrap = document.getElementById('blogsShowMoreWrap');
    var btn = document.getElementById('blogsShowMoreBtn');
    var errBox = document.getElementById('blogsLoadError');
    if (!grid || !wrap || !btn) return;

    var nextPage = parseInt(wrap.getAttribute('data-next-page') || '2', 10);
    var perPage = parseInt(wrap.getAttribute('data-per-page') || '6', 10);
    var tag = wrap.getAttribute('data-tag') || '';
    var category = wrap.getAttribute('data-category') || 'all';
    var q = wrap.getAttribute('data-q') || '';
    var excludeId = parseInt(wrap.getAttribute('data-exclude-id') || '0', 10);
    var isLoading = false;

    var loadedSlugs = new Set();
    grid.querySelectorAll('.blog-card').forEach(function (card) {
      var s = card.getAttribute('data-slug');
      if (s) loadedSlugs.add(s);
    });

    function createCard(item) {
      var art = document.createElement('article');
      art.className = 'blog-card';
      art.setAttribute('data-category', item.category_slug || 'webapps');
      art.setAttribute('data-slug', item.slug);

      var imgBox = document.createElement('div');
      imgBox.className = 'blog-image-box';
      var imgLink = document.createElement('a');
      imgLink.href = '/blogs/' + item.slug;
      imgLink.className = 'blog-image-link';
      imgLink.setAttribute('aria-label', 'Read ' + item.title);
      var img = document.createElement('img');
      img.src = item.featured_image;
      img.alt = item.title;
      img.className = 'blog-image';
      img.loading = 'lazy';
      imgLink.appendChild(img);
      imgBox.appendChild(imgLink);
      art.appendChild(imgBox);

      var catSpan = document.createElement('span');
      catSpan.className = 'blog-category-tag';
      catSpan.textContent = item.category_name;
      art.appendChild(catSpan);

      var h2 = document.createElement('h2');
      h2.className = 'blog-card-title';
      var tLink = document.createElement('a');
      tLink.href = '/blogs/' + item.slug;
      tLink.textContent = item.title;
      h2.appendChild(tLink);
      art.appendChild(h2);

      var p = document.createElement('p');
      p.className = 'blog-card-excerpt';
      p.textContent = item.excerpt;
      art.appendChild(p);

      if (item.tags && item.tags.length) {
        var tagsDiv = document.createElement('div');
        tagsDiv.className = 'article-tags-cloud blog-card-tags';
        item.tags.forEach(function (tg) {
          var a = document.createElement('a');
          a.href = tg.url;
          a.className = 'article-tag';
          a.textContent = '#' + tg.name;
          tagsDiv.appendChild(a);
        });
        art.appendChild(tagsDiv);
      }

      var meta = document.createElement('div');
      meta.className = 'blog-card-meta';
      var dSpan = document.createElement('span');
      dSpan.textContent = item.date_label;
      var dot = document.createElement('span');
      dot.textContent = '•';
      var rSpan = document.createElement('span');
      rSpan.textContent = item.read_time;
      meta.appendChild(dSpan);
      meta.appendChild(dot);
      meta.appendChild(rSpan);
      art.appendChild(meta);

      return art;
    }

    async function loadMore() {
      if (isLoading) return;
      isLoading = true;
      var origText = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Loading...';
      if (errBox) {
        errBox.style.display = 'none';
        errBox.textContent = '';
      }

      var params = new URLSearchParams();
      params.set('page', String(nextPage));
      params.set('per_page', String(perPage));
      if (tag) params.set('tag', tag);
      if (category && category !== 'all') params.set('category', category);
      if (q) params.set('q', q);
      if (excludeId > 0) params.set('exclude_id', String(excludeId));

      try {
        var res = await fetch('/api/blogs-list.php?' + params.toString());
        var data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error((data && data.error) || 'Failed to load articles.');
        }

        (data.items || []).forEach(function (item) {
          if (!loadedSlugs.has(item.slug)) {
            loadedSlugs.add(item.slug);
            grid.appendChild(createCard(item));
          }
        });

        if (data.has_more) {
          nextPage = data.next_page || (nextPage + 1);
          btn.disabled = false;
          btn.textContent = origText;
        } else {
          wrap.style.display = 'none';
        }
      } catch (err) {
        if (errBox) {
          errBox.textContent = 'Could not load more articles. Please click Show More to retry.';
          errBox.style.display = 'block';
        }
        btn.disabled = false;
        btn.textContent = origText;
      } finally {
        isLoading = false;
      }
    }

    btn.addEventListener('click', loadMore);
  });
})();
