<!-- Global Sidebar Search (Menu: client-side instan | Data: cached & debounced endpoint) -->
<style>
  .gs-wrap {
    padding: 8px 10px 6px 10px;
    position: relative;
    z-index: 1030;
  }
  body.sidebar-collapse .gs-wrap {
    display: none !important;
  }
  .gs-box {
    position: relative;
    display: flex;
    align-items: center;
    background: #374850;
    border: 1px solid #3f535d;
    border-radius: 4px;
    transition: background 0.15s, border-color 0.15s;
  }
  .gs-box:focus-within {
    background: #fff;
    border-color: #3c8dbc;
  }
  .gs-icon {
    padding: 0 8px 0 10px;
    color: #99a7ae;
    font-size: 13px;
    pointer-events: none;
  }
  .gs-box:focus-within .gs-icon {
    color: #3c8dbc;
  }
  .gs-input {
    width: 100%;
    height: 32px;
    padding: 4px 26px 4px 0;
    background: transparent;
    border: 0;
    color: #fff;
    font-size: 12.5px;
    outline: none;
  }
  .gs-input::placeholder {
    color: #a6b4bc;
  }
  .gs-box:focus-within .gs-input {
    color: #222;
  }
  .gs-box:focus-within .gs-input::placeholder {
    color: #888;
  }
  .gs-clear {
    position: absolute;
    right: 6px;
    background: none;
    border: 0;
    color: #99a7ae;
    font-size: 13px;
    padding: 2px 4px;
    cursor: pointer;
    display: none;
  }
  .gs-box:focus-within .gs-clear {
    color: #666;
  }
  .gs-hint {
    position: absolute;
    right: 7px;
    font-size: 10px;
    color: #8ea0a8;
    border: 1px solid #506670;
    border-radius: 3px;
    padding: 0 4px;
    line-height: 15px;
    pointer-events: none;
  }
  .gs-box:focus-within .gs-hint {
    display: none;
  }
  .gs-results {
    position: absolute;
    left: 10px;
    right: 10px;
    top: 44px;
    max-height: 68vh;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #d2d6de;
    border-radius: 4px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.28);
    display: none;
    z-index: 2050;
  }
  .gs-group-title {
    padding: 5px 10px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #6b7b86;
    background: #f4f6f9;
    border-top: 1px solid #eaecef;
    border-bottom: 1px solid #eaecef;
  }
  .gs-group-title:first-child {
    border-top: 0;
  }
  .gs-item {
    display: block;
    padding: 7px 10px;
    color: #2c3b41;
    text-decoration: none !important;
    border-bottom: 1px solid #f2f4f6;
    cursor: pointer;
  }
  .gs-item:last-child {
    border-bottom: 0;
  }
  .gs-item:hover,
  .gs-item.gs-active {
    background: #e8f4fc;
    color: #1f5f8b;
  }
  .gs-item-title {
    font-size: 12.5px;
    font-weight: 600;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .gs-item-sub {
    font-size: 11px;
    color: #777;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .gs-empty,
  .gs-loading {
    padding: 10px 12px;
    font-size: 12px;
    color: #777;
    text-align: center;
  }
  @media (min-width: 768px) {
    .gs-results {
      min-width: 260px;
    }
  }
  @media (max-width: 767px) {
    .gs-wrap {
      padding: 10px 10px 8px 10px;
    }
    .gs-input {
      height: 36px;
      font-size: 13.5px;
      padding-right: 28px;
    }
    .gs-hint {
      display: none !important;
    }
    .gs-results {
      left: 10px;
      right: 10px;
      top: 50px;
      min-width: 0;
      max-height: 60vh;
    }
    .gs-item {
      padding: 9px 12px;
    }
  }
</style>

<div class="gs-wrap" id="globalSearchWrap">
  <div class="gs-box">
    <span class="gs-icon"><i class="fa fa-search"></i></span>
    <input type="text" id="globalSearchInput" class="gs-input" placeholder="Cari menu, siswa, guru..." autocomplete="off" spellcheck="false" aria-label="Pencarian global">
    <span class="gs-hint">Ctrl+K</span>
    <button type="button" id="globalSearchClear" class="gs-clear" title="Hapus">&times;</button>
  </div>
  <div class="gs-results" id="globalSearchResults"></div>
</div>

<script>
(function() {
  var input = document.getElementById('globalSearchInput');
  var clearBtn = document.getElementById('globalSearchClear');
  var box = document.getElementById('globalSearchResults');
  if (!input || !box) return;

  var menuIndex = null;
  var clientCache = {};
  var cacheOrder = [];
  var CACHE_MAX = 60;
  var CACHE_TTL = 60000;
  var debounceTimer = null;
  var activeXhr = null;
  var activeIndex = -1;

  function escHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function buildMenuIndex() {
    if (menuIndex !== null) return menuIndex;
    menuIndex = [];
    var links = document.querySelectorAll('.main-sidebar .sidebar-menu a[href]');
    for (var i = 0; i < links.length; i++) {
      var a = links[i];
      var href = a.getAttribute('href') || '';
      if (!href || href === '#' || href.indexOf('javascript:') === 0) continue;
      var text = (a.textContent || '').replace(/\s+/g, ' ').trim();
      if (!text) continue;
      var parentGroup = '';
      var parentTree = a.closest ? a.closest('ul.treeview-menu') : null;
      if (parentTree && parentTree.parentNode) {
        var headerLink = parentTree.parentNode.querySelector(':scope > a');
        if (headerLink) {
          parentGroup = (headerLink.textContent || '').replace(/\s+/g, ' ').trim();
        }
      }
      menuIndex.push({
        title: text,
        sub: parentGroup ? ('Menu · ' + parentGroup) : 'Menu',
        url: href,
        searchKey: (text + ' ' + parentGroup).toLowerCase()
      });
    }
    return menuIndex;
  }

  function filterMenus(qLower) {
    var list = buildMenuIndex();
    var out = [];
    for (var i = 0; i < list.length; i++) {
      if (list[i].searchKey.indexOf(qLower) !== -1) {
        out.push(list[i]);
        if (out.length >= 8) break;
      }
    }
    return out;
  }

  function setClientCache(key, val) {
    if (!clientCache[key]) {
      cacheOrder.push(key);
      if (cacheOrder.length > CACHE_MAX) {
        var oldest = cacheOrder.shift();
        delete clientCache[oldest];
      }
    }
    clientCache[key] = { ts: Date.now(), data: val };
  }

  function getClientCache(key) {
    var entry = clientCache[key];
    if (!entry) return null;
    if ((Date.now() - entry.ts) > CACHE_TTL) {
      delete clientCache[key];
      return null;
    }
    return entry.data;
  }

  function renderResults(menus, data, isLoading, qRaw) {
    var html = '';
    var hasAny = false;

    function addGroup(label, icon, arr) {
      if (!arr || arr.length === 0) return;
      hasAny = true;
      html += '<div class="gs-group-title"><i class="fa ' + icon + '"></i> ' + label + '</div>';
      for (var i = 0; i < arr.length; i++) {
        var it = arr[i];
        html += '<a class="gs-item" href="' + escHtml(it.url) + '">' +
                  '<div class="gs-item-title">' + escHtml(it.title) + '</div>' +
                  (it.sub ? '<div class="gs-item-sub">' + escHtml(it.sub) + '</div>' : '') +
                '</a>';
      }
    }

    addGroup('Menu', 'fa-bars', menus);
    if (data) {
      addGroup('Siswa', 'fa-user', data.siswa);
      addGroup('Guru', 'fa-graduation-cap', data.guru);
      addGroup('Kelas', 'fa-users', data.kelas);
      addGroup('Mata Pelajaran', 'fa-book', data.mapel);
    }

    if (isLoading) {
      html += '<div class="gs-loading"><i class="fa fa-spinner fa-spin"></i> Mencari data...</div>';
    } else if (!hasAny) {
      html += '<div class="gs-empty">Tidak ditemukan hasil untuk &ldquo;' + escHtml(qRaw) + '&rdquo;</div>';
    }

    box.innerHTML = html;
    box.style.display = 'block';
    activeIndex = -1;
  }

  function hideResults() {
    box.style.display = 'none';
    activeIndex = -1;
  }

  function runSearch() {
    var qRaw = (input.value || '').replace(/\s+/g, ' ').trim();
    clearBtn.style.display = qRaw ? 'block' : 'none';

    if (debounceTimer) {
      clearTimeout(debounceTimer);
      debounceTimer = null;
    }
    if (activeXhr && activeXhr.readyState !== 4) {
      activeXhr.abort();
      activeXhr = null;
    }

    if (qRaw.length === 0) {
      hideResults();
      return;
    }

    var qLower = qRaw.toLowerCase();
    // 1. Menu: 100% instan di browser (0 request server)
    var menus = filterMenus(qLower);

    // 2. Kurang dari 2 karakter: cukup tampilkan menu (hemat DB)
    if (qRaw.length < 2) {
      renderResults(menus, null, false, qRaw);
      return;
    }

    // 3. Cek cache browser dulu (0 request server)
    var cached = getClientCache(qLower);
    if (cached) {
      renderResults(menus, cached, false, qRaw);
      return;
    }

    renderResults(menus, null, true, qRaw);

    // 4. Debounce 300ms sebelum memanggil endpoint ringan
    debounceTimer = setTimeout(function() {
      var xhr = new XMLHttpRequest();
      activeXhr = xhr;
      xhr.open('GET', 'ajax_global_search.php?q=' + encodeURIComponent(qRaw), true);
      xhr.onreadystatechange = function() {
        if (xhr.readyState !== 4) return;
        if (xhr.status === 200) {
          try {
            var json = JSON.parse(xhr.responseText);
            if (json && json.ok && json.items) {
              setClientCache(qLower, json.items);
              if ((input.value || '').replace(/\s+/g, ' ').trim().toLowerCase() === qLower) {
                renderResults(filterMenus(qLower), json.items, false, qRaw);
              }
            } else {
              renderResults(menus, null, false, qRaw);
            }
          } catch (e) {
            renderResults(menus, null, false, qRaw);
          }
        } else if (xhr.status !== 0) {
          renderResults(menus, null, false, qRaw);
        }
      };
      xhr.send();
    }, 300);
  }

  input.addEventListener('input', runSearch);
  input.addEventListener('focus', function() {
    if ((input.value || '').trim().length > 0) runSearch();
  });

  clearBtn.addEventListener('click', function() {
    input.value = '';
    runSearch();
    input.focus();
  });

  input.addEventListener('keydown', function(e) {
    var items = box.querySelectorAll('.gs-item');
    if (e.keyCode === 27) { // Esc
      hideResults();
      input.blur();
      return;
    }
    if (box.style.display !== 'block' || items.length === 0) return;

    if (e.keyCode === 40) { // Down
      e.preventDefault();
      activeIndex = (activeIndex + 1) % items.length;
    } else if (e.keyCode === 38) { // Up
      e.preventDefault();
      activeIndex = (activeIndex - 1 + items.length) % items.length;
    } else if (e.keyCode === 13) { // Enter
      if (activeIndex >= 0 && items[activeIndex]) {
        e.preventDefault();
        window.location.href = items[activeIndex].getAttribute('href');
      } else if (items[0]) {
        e.preventDefault();
        window.location.href = items[0].getAttribute('href');
      }
      return;
    } else {
      return;
    }

    for (var i = 0; i < items.length; i++) {
      items[i].classList.toggle('gs-active', i === activeIndex);
    }
    if (items[activeIndex] && items[activeIndex].scrollIntoView) {
      items[activeIndex].scrollIntoView({ block: 'nearest' });
    }
  });

  document.addEventListener('click', function(e) {
    var wrap = document.getElementById('globalSearchWrap');
    if (wrap && !wrap.contains(e.target)) {
      hideResults();
    }
  });

  // Shortcut Ctrl+K atau / untuk fokus cepat
  document.addEventListener('keydown', function(e) {
    var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
    var inField = (tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable));
    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault();
      if (document.body.classList.contains('sidebar-collapse')) {
        document.body.classList.remove('sidebar-collapse');
      }
      input.focus();
      input.select();
    } else if (!inField && e.key === '/') {
      e.preventDefault();
      if (document.body.classList.contains('sidebar-collapse')) {
        document.body.classList.remove('sidebar-collapse');
      }
      input.focus();
    }
  });
})();
</script>

