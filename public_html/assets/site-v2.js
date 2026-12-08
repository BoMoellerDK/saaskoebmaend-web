(function () {
  'use strict';

  document.querySelectorAll('.video-facade[data-video-id]').forEach(function (facade) {
    facade.addEventListener('click', function () {
      var videoId = facade.getAttribute('data-video-id') || '';
      if (!/^[A-Za-z0-9_-]{11}$/.test(videoId)) return;

      var player = document.createElement('div');
      player.className = 'video-facade';
      var iframe = document.createElement('iframe');
      iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1&rel=0';
      iframe.title = facade.getAttribute('data-video-title') || 'YouTube-video';
      iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
      iframe.referrerPolicy = 'strict-origin-when-cross-origin';
      iframe.allowFullscreen = true;
      player.appendChild(iframe);
      facade.replaceWith(player);
      iframe.focus();
    }, { once: true });
  });

  var transcript = document.getElementById('transskription');
  if (transcript) {
    var transcriptTools = transcript.querySelector('.transcript-tools');
    var transcriptSearch = document.getElementById('transcript-search');
    var transcriptResults = document.getElementById('transcript-results');
    var passages = Array.from(transcript.querySelectorAll('.transcript-body p'), function (paragraph) {
      return { element: paragraph, text: searchKey(paragraph.querySelector('span').textContent) };
    });
    transcriptTools.hidden = false;
    transcriptSearch.addEventListener('input', function () {
      var query = searchKey(transcriptSearch.value);
      var matches = 0;
      passages.forEach(function (passage) {
        passage.element.hidden = !passage.text.includes(query);
        if (!passage.element.hidden) matches++;
      });
      transcriptResults.textContent = query ? (matches === 1 ? '1 afsnit fundet' : matches + ' afsnit fundet') : '';
    });
  }

  var search = document.getElementById('episode-search');
  var grid = document.getElementById('episode-grid');
  if (!search || !grid) return;

  var cards = Array.from(grid.querySelectorAll('.episode-card-v2'), function (card) {
    return {
      element: card,
      searchText: searchKey(card.dataset.search),
      topics: card.dataset.topics.split('|')
    };
  });
  var filters = Array.prototype.slice.call(document.querySelectorAll('.filter-btn[data-topic]'));
  var resultCount = document.getElementById('result-count');
  var emptyState = document.getElementById('empty-state');
  var activeTopic = 'all';

  function searchKey(value) {
    return (value || '').toLocaleLowerCase('da-DK').normalize('NFC')
      .replace(/æ/g, 'ae').replace(/ø/g, 'oe').replace(/å/g, 'aa')
      .normalize('NFD').replace(/\p{M}/gu, '')
      .replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
  }

  function updateEpisodes() {
    var tokens = searchKey(search.value).split(' ').filter(Boolean);
    var visible = 0;

    cards.forEach(function (card) {
      var matchesSearch = tokens.every(function (token) { return card.searchText.includes(token); });
      var matchesTopic = activeTopic === 'all' || card.topics.includes(activeTopic);
      card.element.hidden = !(matchesSearch && matchesTopic);
      if (!card.element.hidden) visible += 1;
    });

    if (resultCount) resultCount.textContent = visible + (visible === 1 ? ' episode' : ' episoder');
    if (emptyState) emptyState.style.display = visible ? 'none' : 'block';
  }

  search.addEventListener('input', updateEpisodes);
  filters.forEach(function (button) {
    button.addEventListener('click', function () {
      activeTopic = button.dataset.topic;
      filters.forEach(function (item) {
        item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
      });
      updateEpisodes();
    });
  });
}());
