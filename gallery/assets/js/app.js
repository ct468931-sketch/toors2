/* 光影画廊 前端脚本
 * - 站内链接无刷新切换，带滑动 / 淡入动画（History API + fetch）
 * - 搜索浮层：实时调用 api/search.php
 * - 滚动显现、画派筛选、收藏、大图浏览、注册表单实时校验
 */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var BASE = ($('meta[name="base-url"]') || {}).content || '/';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var LEAVE_MS = reduceMotion ? 0 : 420;

  function api(path) { return BASE.replace(/\/$/, '') + '/' + path; }
  function csrf() { return ($('meta[name="csrf-token"]') || {}).content || ''; }
  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function highlight(text, q) {
    var safe = escapeHtml(text);
    if (!q) return safe;
    var re = new RegExp('(' + escapeHtml(q).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
    return safe.replace(re, '<mark>$1</mark>');
  }
  function toast(msg) {
    var t = $('.toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('is-show');
    clearTimeout(toast._t);
    toast._t = setTimeout(function () { t.classList.remove('is-show'); }, 2400);
  }

  /* ---------- 首次进入的幕布：同一会话内只播放一次 ---------- */
  try {
    if (sessionStorage.getItem('gallery-seen')) {
      document.documentElement.classList.add('no-curtain');
    } else {
      sessionStorage.setItem('gallery-seen', '1');
    }
  } catch (e) { /* 隐私模式下忽略 */ }

  /* ---------- 进度条 ---------- */
  var progress = document.createElement('div');
  progress.className = 'page-progress';
  document.body.appendChild(progress);
  function progressStart() { progress.style.opacity = '1'; progress.style.width = '30%'; setTimeout(function () { progress.style.width = '70%'; }, 200); }
  function progressDone() { progress.style.width = '100%'; setTimeout(function () { progress.style.opacity = '0'; progress.style.width = '0'; }, 350); }

  /* ---------- 无刷新页面切换 ---------- */
  var navigating = false;
  var historyIndex = (history.state && history.state.idx) || 0;
  history.replaceState({ idx: historyIndex }, '', location.href);

  function isInternal(url) {
    if (url.origin !== location.origin) return false;
    var p = url.pathname;
    var b = BASE.replace(/\/$/, '');
    if (p.indexOf(b + '/') !== 0 && p !== b) return false;
    if (/\/(api|setup|assets)\//.test(p.slice(b.length))) return false;
    if (/\.(jpe?g|png|gif|webp|svg|pdf|zip|css|js)$/i.test(p)) return false;
    return true;
  }

  function navigate(href, opts) {
    opts = opts || {};
    if (navigating) return;
    var url = new URL(href, location.href);
    if (url.pathname === location.pathname && url.search === location.search && url.hash && !opts.pop) {
      location.hash = url.hash;
      return;
    }
    navigating = true;
    closeSearch();
    closeMenu();
    progressStart();

    var page = $('#page');
    var back = !!opts.back;
    page.classList.remove('page-enter', 'is-back');
    if (back) page.classList.add('is-back');
    page.classList.add('page-leave');

    var leave = new Promise(function (r) { setTimeout(r, LEAVE_MS); });
    var load = fetch(url.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (res) {
        var type = res.headers.get('Content-Type') || '';
        if (type.indexOf('text/html') === -1) throw new Error('not html');
        return res.text().then(function (html) { return { html: html, url: res.url }; });
      });

    Promise.all([load, leave]).then(function (r) {
      var doc = new DOMParser().parseFromString(r[0].html, 'text/html');
      var newPage = doc.getElementById('page');
      var newHeader = doc.querySelector('.site-header');
      if (!newPage) throw new Error('no #page');

      if (!opts.pop) {
        historyIndex++;
        history.pushState({ idx: historyIndex }, '', r[0].url + (url.hash || ''));
      }
      document.title = doc.title;
      var newCsrf = doc.querySelector('meta[name="csrf-token"]');
      if (newCsrf) $('meta[name="csrf-token"]').content = newCsrf.content;
      if (newHeader) $('.site-header').replaceWith(document.importNode(newHeader, true));

      var fresh = document.importNode(newPage, true);
      fresh.classList.add('page-enter');
      if (back) fresh.classList.add('is-back');
      page.replaceWith(fresh);
      document.body.className = fresh.getAttribute('data-body-class') || '';
      window.scrollTo(0, 0);
      fresh.addEventListener('animationend', function () { fresh.classList.remove('page-enter', 'is-back'); }, { once: true });
      initPage();
      progressDone();
      navigating = false;
    }).catch(function () {
      // 出错时退回普通跳转，保证可用
      location.href = url.href;
    });
  }

  document.addEventListener('click', function (ev) {
    if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    var a = ev.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.closest('[data-no-transition]')) return;
    var url = new URL(a.href, location.href);
    if (!isInternal(url)) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return; // 页内锚点
    ev.preventDefault();
    navigate(url.href);
  });

  window.addEventListener('popstate', function (ev) {
    var idx = (ev.state && ev.state.idx) || 0;
    var back = idx < historyIndex;
    historyIndex = idx;
    navigate(location.href, { pop: true, back: back });
  });

  /* ---------- 顶栏滚动状态 ---------- */
  var lastY = 0;
  function onScroll() {
    var y = window.scrollY;
    var header = $('.site-header');
    if (!header) return;
    header.classList.toggle('is-scrolled', y > 40);
    header.classList.toggle('is-hidden', y > 300 && y > lastY && !$('.main-nav.is-open'));
    lastY = y;
  }
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- 移动端菜单 ---------- */
  function closeMenu() {
    var nav = $('.main-nav'), btn = $('.menu-toggle');
    if (nav) nav.classList.remove('is-open');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.menu-toggle');
    if (!btn) return;
    var nav = $('.main-nav');
    var open = !nav.classList.contains('is-open');
    nav.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', String(open));
  });
  /* ---------- 搜索浮层 ---------- */
  var searchTimer = null, searchCtrl = null, activeIdx = -1;

  function openSearch() {
    var ov = $('.search-overlay');
    if (!ov) return;
    ov.hidden = false;
    requestAnimationFrame(function () { ov.classList.add('is-open'); });
    var input = $('.search-input', ov);
    setTimeout(function () { input.focus(); input.select(); }, 60);
    document.body.style.overflow = 'hidden';
  }
  function closeSearch() {
    var ov = $('.search-overlay');
    if (!ov || ov.hidden) return;
    ov.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(function () { ov.hidden = true; }, reduceMotion ? 0 : 300);
  }
  function renderSuggest(q, data) {
    var list = $('.search-suggest');
    activeIdx = -1;
    if (!q) { list.innerHTML = ''; return; }
    if (!data.results.length) {
      list.innerHTML = '<li class="s-empty">没有找到与 “' + escapeHtml(q) + '” 相关的作品</li>';
      return;
    }
    list.innerHTML = data.results.map(function (r, i) {
      return '<li role="option"><a href="' + escapeHtml(r.url) + '" style="--i:' + i + '">' +
        '<img src="' + escapeHtml(r.thumb) + '" alt="" loading="lazy">' +
        '<span><span class="s-title">' + highlight(r.title, q) + '</span><br>' +
        '<span class="s-meta">' + highlight(r.artist, q) + ' · ' + escapeHtml(r.year) + '</span></span>' +
        '<span class="s-school">' + highlight(r.school, q) + '</span></a></li>';
    }).join('') +
      '<li class="s-all"><a href="' + escapeHtml(api('search.php?q=' + encodeURIComponent(q))) + '">查看全部结果 →</a></li>';
  }
  function runSearch(q) {
    if (searchCtrl && searchCtrl.abort) searchCtrl.abort();
    searchCtrl = window.AbortController ? new AbortController() : null;
    fetch(api('api/search.php?q=' + encodeURIComponent(q)), {
      credentials: 'same-origin', signal: searchCtrl ? searchCtrl.signal : undefined
    })
      .then(function (r) { return r.json(); })
      .then(function (data) { if (data.ok) renderSuggest(q, data); })
      .catch(function (e) { if (e.name !== 'AbortError') console.warn(e); });
  }

  document.addEventListener('click', function (ev) {
    if (ev.target.closest('.search-toggle')) { openSearch(); return; }
    if (ev.target.closest('.search-close')) { closeSearch(); return; }
    var ov = ev.target.closest('.search-overlay');
    if (ov && ev.target === ov) closeSearch();
  });
  document.addEventListener('input', function (ev) {
    if (!ev.target.classList.contains('search-input')) return;
    var q = ev.target.value.trim();
    clearTimeout(searchTimer);
    if (!q) { renderSuggest('', null); return; }
    searchTimer = setTimeout(function () { runSearch(q); }, 180);
  });
  document.addEventListener('keydown', function (ev) {
    if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); openSearch(); return; }
    if (ev.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { ev.preventDefault(); openSearch(); return; }
    var ov = $('.search-overlay');
    if (ev.key === 'Escape') {
      if (ov && !ov.hidden) closeSearch();
      closeLightbox();
      return;
    }
    if (!ov || ov.hidden) return;
    var items = $$('.search-suggest li a', ov);
    if (!items.length) return;
    if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
      ev.preventDefault();
      activeIdx = (activeIdx + (ev.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
      items.forEach(function (a, i) { a.classList.toggle('is-active', i === activeIdx); });
      items[activeIdx].scrollIntoView({ block: 'nearest' });
    } else if (ev.key === 'Enter' && activeIdx >= 0) {
      ev.preventDefault();
      navigate(items[activeIdx].href);
    }
  });
  // 搜索表单提交（浮层与搜索页内的表单）也走无刷新切换
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!f.matches('.search-form, .inline-search')) return;
    ev.preventDefault();
    var q = (f.querySelector('input[name="q"]').value || '').trim();
    if (!q) return;
    navigate(f.action + '?q=' + encodeURIComponent(q));
  });
  /* ---------- 收藏 ---------- */
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.fav-btn');
    if (!btn) return;
    if (btn.getAttribute('data-logged-in') !== '1') {
      toast('请先登录后再收藏');
      setTimeout(function () { navigate(api('login.php?next=' + encodeURIComponent(location.pathname + location.search))); }, 700);
      return;
    }
    btn.disabled = true;
    var body = new URLSearchParams({ artwork_id: btn.getAttribute('data-artwork') });
    fetch(api('api/favorite.php'), {
      method: 'POST', credentials: 'same-origin', body: body,
      headers: { 'X-CSRF-Token': csrf(), 'Content-Type': 'application/x-www-form-urlencoded' }
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { toast(d.error || '操作失败'); return; }
        btn.classList.toggle('is-on', d.favorited);
        btn.setAttribute('aria-pressed', String(d.favorited));
        $('.fav-label', btn).textContent = d.favorited ? '已收藏' : '收藏';
        $('.fav-count', btn).textContent = d.count;
        btn.classList.remove('is-pop'); void btn.offsetWidth; btn.classList.add('is-pop');
        toast(d.favorited ? '已加入我的画廊' : '已取消收藏');
      })
      .catch(function () { toast('网络错误，请稍后再试'); })
      .then(function () { btn.disabled = false; });
  });

  /* ---------- 大图浏览 ---------- */
  function closeLightbox() {
    var lb = $('.lightbox');
    if (!lb || lb.hidden) return;
    lb.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(function () { lb.hidden = true; }, 300);
  }
  document.addEventListener('click', function (ev) {
    var z = ev.target.closest('.artwork-zoom');
    if (z) {
      var lb = $('.lightbox');
      $('img', lb).src = z.getAttribute('data-full');
      $('img', lb).alt = $('img', z).alt;
      lb.hidden = false;
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(function () { lb.classList.add('is-open'); });
      return;
    }
    if (ev.target.closest('.lightbox')) closeLightbox();
  });

  /* ---------- 画派筛选（馆藏页） ---------- */
  document.addEventListener('click', function (ev) {
    var chip = ev.target.closest('[data-filter]');
    if (!chip) return;
    var f = chip.getAttribute('data-filter');
    $$('[data-filter]').forEach(function (c) { c.classList.toggle('active', c === chip); });
    $$('.filter-item').forEach(function (item) {
      var show = f === 'all' || item.getAttribute('data-school') === f;
      if (show) {
        item.classList.remove('is-gone');
        requestAnimationFrame(function () { item.classList.remove('is-out'); });
        var card = $('.reveal', item);
        if (card) card.classList.add('is-visible');
      } else {
        item.classList.add('is-out');
        setTimeout(function () { if (item.classList.contains('is-out')) item.classList.add('is-gone'); }, reduceMotion ? 0 : 450);
      }
    });
  });

  /* ---------- 注册表单实时校验 ---------- */
  function setField(field, ok, msg) {
    field.classList.toggle('has-error', ok === false);
    field.classList.toggle('is-ok', ok === true);
    var m = $('.field-msg', field);
    if (m && msg !== undefined) m.textContent = msg;
  }
  function passwordScore(p) {
    var s = 0;
    if (p.length >= 8) s++;
    if (p.length >= 12) s++;
    if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
    if (/\d/.test(p)) s++;
    if (/[^A-Za-z0-9]/.test(p)) s++;
    return s;
  }
  var checkTimers = {};
  document.addEventListener('input', function (ev) {
    var form = ev.target.closest('form[data-validate="register"]');
    if (!form) return;
    var input = ev.target, field = input.closest('.field');
    var kind = input.getAttribute('data-check');
    if (kind) {
      clearTimeout(checkTimers[kind]);
      var v = input.value.trim();
      if (!v) { setField(field, null, ''); return; }
      checkTimers[kind] = setTimeout(function () {
        fetch(api('api/check.php?field=' + kind + '&value=' + encodeURIComponent(v)), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (d) { if (d.ok && input.value.trim() === v) setField(field, d.available, d.msg); });
      }, 350);
    }
    if (input.name === 'password' || input.name === 'password2') {
      var p = $('#password', form).value, p2 = $('#password2', form).value;
      var pf = $('#password', form).closest('.field'), p2f = $('#password2', form).closest('.field');
      var score = passwordScore(p);
      var bar = $('.strength span', form);
      bar.style.width = (p ? Math.max(score, 1) * 20 : 0) + '%';
      bar.style.background = score >= 4 ? 'var(--grass)' : score >= 3 ? 'var(--ochre)' : '#b24a3f';
      if (!p) setField(pf, null, '至少 8 位，需包含字母和数字');
      else if (p.length < 8 || !/[A-Za-z]/.test(p) || !/\d/.test(p)) setField(pf, false, '至少 8 位，需包含字母和数字');
      else setField(pf, true, ['', '', '', '强度：一般', '强度：较强', '强度：很强'][score] || '强度：一般');
      if (p2) setField(p2f, p === p2, p === p2 ? '两次输入一致' : '两次输入的密码不一致');
    }
  });

  /* ---------- 评论 ---------- */
  function commentApi(data) {
    return fetch(api('api/comments.php'), {
      method: 'POST', credentials: 'same-origin', body: new URLSearchParams(data),
      headers: { 'X-CSRF-Token': csrf(), 'Content-Type': 'application/x-www-form-urlencoded' }
    }).then(function (r) { return r.json(); });
  }
  function setCommentTotal(n) {
    $$('.comment-total').forEach(function (el) { el.textContent = n; });
    var empty = $('.comment-empty');
    if (empty) empty.hidden = n > 0;
  }
  function htmlToNodes(html) {
    var t = document.createElement('template');
    t.innerHTML = html;
    return Array.prototype.slice.call(t.content.children);
  }
  function loadComments(reset) {
    var box = $('.comments');
    if (!box) return;
    var list = $('.comment-list', box), more = $('.comment-more', box);
    var sort = ($('.comment-sort .active', box) || {}).getAttribute ? $('.comment-sort .active', box).getAttribute('data-sort') : 'new';
    var offset = reset ? 0 : parseInt(box.getAttribute('data-next-offset'), 10) || 0;
    more.disabled = true;
    if (reset) list.classList.add('is-loading');
    fetch(api('api/comments.php?artwork_id=' + box.getAttribute('data-artwork') + '&sort=' + sort + '&offset=' + offset), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { toast(d.error || '加载失败'); return; }
        if (reset) list.innerHTML = '';
        htmlToNodes(d.html).forEach(function (n, i) { n.style.setProperty('--i', i); n.classList.add('is-new'); list.appendChild(n); });
        box.setAttribute('data-next-offset', d.next_offset);
        more.hidden = !d.more;
        setCommentTotal(d.count);
      })
      .catch(function () { toast('网络错误，请稍后再试'); })
      .then(function () { more.disabled = false; list.classList.remove('is-loading'); });
  }

  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (!form.matches('.comment-form')) return;
    ev.preventDefault();
    var box = form.closest('.comments'), ta = $('textarea', form), btn = $('button[type="submit"]', form);
    var body = ta.value.trim();
    if (body.length < 2) { toast('评论至少需要 2 个字'); ta.focus(); return; }
    btn.disabled = true;
    commentApi({ action: 'create', artwork_id: box.getAttribute('data-artwork'), body: body })
      .then(function (d) {
        if (!d.ok) {
          toast(d.error || '发表失败');
          if (d.login) setTimeout(function () { navigate(d.login); }, 800);
          return;
        }
        var list = $('.comment-list', box);
        var node = htmlToNodes(d.html)[0];
        node.classList.add('is-new', 'is-fresh');
        list.insertBefore(node, list.firstChild);
        box.setAttribute('data-next-offset', (parseInt(box.getAttribute('data-next-offset'), 10) || 0) + 1);
        ta.value = '';
        $('.comment-chars', form).textContent = '0';
        setCommentTotal(d.count);
        toast('评论已发表');
      })
      .catch(function () { toast('网络错误，请稍后再试'); })
      .then(function () { btn.disabled = false; });
  });

  document.addEventListener('input', function (ev) {
    var ta = ev.target;
    if (!ta.matches('.comment-form textarea')) return;
    var n = $('.comment-chars', ta.form);
    if (n) n.textContent = ta.value.length;
    ta.style.height = 'auto';
    ta.style.height = Math.min(ta.scrollHeight, 320) + 'px';
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && (ev.ctrlKey || ev.metaKey) && ev.target.matches('.comment-form textarea')) {
      ev.preventDefault();
      ev.target.form.requestSubmit ? ev.target.form.requestSubmit() : $('button[type="submit"]', ev.target.form).click();
    }
  });

  document.addEventListener('click', function (ev) {
    var t = ev.target;
    var sortBtn = t.closest('.comment-sort [data-sort]');
    if (sortBtn) {
      $$('.comment-sort [data-sort]').forEach(function (b) {
        var on = b === sortBtn;
        b.classList.toggle('active', on);
        b.setAttribute('aria-selected', String(on));
      });
      loadComments(true);
      return;
    }
    if (t.closest('.comment-more')) { loadComments(false); return; }

    var item = t.closest('.comment');
    if (!item) return;
    var id = item.getAttribute('data-id');

    var like = t.closest('.comment-like');
    if (like) {
      if ($('.comment-list').getAttribute('data-logged-in') !== '1') { toast('登录后才能点赞'); return; }
      like.disabled = true;
      commentApi({ action: 'like', comment_id: id })
        .then(function (d) {
          if (!d.ok) { toast(d.error || '操作失败'); return; }
          like.classList.toggle('is-on', d.liked);
          like.setAttribute('aria-pressed', String(d.liked));
          $('.comment-like-n', like).textContent = d.likes;
          like.classList.remove('is-pop'); void like.offsetWidth; like.classList.add('is-pop');
        })
        .catch(function () { toast('网络错误，请稍后再试'); })
        .then(function () { like.disabled = false; });
      return;
    }

    if (t.closest('.comment-delete')) {
      if (!confirm('确定删除这条评论吗？')) return;
      commentApi({ action: 'delete', comment_id: id })
        .then(function (d) {
          if (!d.ok) { toast(d.error || '删除失败'); return; }
          item.classList.add('is-removing');
          setTimeout(function () { item.remove(); }, reduceMotion ? 0 : 400);
          var box = $('.comments');
          box.setAttribute('data-next-offset', Math.max(0, (parseInt(box.getAttribute('data-next-offset'), 10) || 1) - 1));
          setCommentTotal(d.count);
          toast('评论已删除');
        })
        .catch(function () { toast('网络错误，请稍后再试'); });
    }
  });

  /* ---------- 滚动显现 & 数字滚动 ---------- */
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (!en.isIntersecting) return;
      en.target.classList.add('is-visible');
      io.unobserve(en.target);
      $$('[data-count]', en.target).forEach(countUp);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }) : null;

  function countUp(el) {
    var end = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduceMotion) { el.textContent = end; return; }
    var t0 = null;
    function step(t) {
      if (!t0) t0 = t;
      var k = Math.min((t - t0) / 1200, 1);
      el.textContent = Math.round(end * (1 - Math.pow(1 - k, 3)));
      if (k < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  /* 首页大图视差 */
  function parallax() {
    var bg = $('.hero-bg');
    if (!bg || reduceMotion) return;
    var y = window.scrollY;
    if (y < window.innerHeight) bg.style.translate = '0 ' + (y * 0.3) + 'px';
  }
  window.addEventListener('scroll', parallax, { passive: true });

  /* 每次页面（含无刷新切换后）初始化 */
  function initPage() {
    lastY = window.scrollY;
    onScroll();
    $$('.reveal').forEach(function (el, i) {
      if (!el.style.getPropertyValue('--i')) el.style.setProperty('--i', String(i % 4));
      if (io) io.observe(el); else el.classList.add('is-visible');
    });
    $$('.quote-band').forEach(function (el) { if (io) io.observe(el); });
    var flash = $('[data-flash]');
    if (flash) setTimeout(function () { flash.style.transition = 'opacity .6s'; flash.style.opacity = '0'; }, 4000);
  }
  initPage();
})();
