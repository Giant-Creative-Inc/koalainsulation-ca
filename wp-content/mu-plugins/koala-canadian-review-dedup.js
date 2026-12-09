/* Keep the Canadian aggregate feed unique across NiceJob pagination batches. */
(function koalaCanadianReviewDedup() {
  'use strict';
  const region = document.getElementById('main-page-stories-widget');
  if (!region || region.dataset.koalaDedup === 'ready') return;
  region.dataset.koalaDedup = 'ready';
  let scheduled = false;
  function reconcile() {
    scheduled = false;
    const stories = new Set();
    const reviews = new Set();
    let removed = false;
    region.querySelectorAll('.nj-card:not(.nj-card--grid--empty)').forEach(card => {
      let metadata;
      try { metadata = JSON.parse(card.getAttribute('data-metadata') || '{}'); }
      catch (_) { return; }
      const story = metadata.story_id;
      const reviewIds = Array.isArray(metadata.review_ids) ? metadata.review_ids.filter(Boolean) : [];
      if ((story && stories.has(story)) || reviewIds.some(id => reviews.has(id))) {
        card.remove();
        removed = true;
        return;
      }
      if (story) stories.add(story);
      reviewIds.forEach(id => reviews.add(id));
    });
    // Use the SDK's existing responsive layout handler to close any gaps.
    // Its DOM moves trigger another scan, which dispatches no resize when unique.
    if (removed) window.dispatchEvent(new Event('resize'));
  }
  const observer = new MutationObserver(() => {
    if (!scheduled) {
      scheduled = true;
      requestAnimationFrame(reconcile);
    }
  });
  observer.observe(region, {childList:true, subtree:true});
  reconcile();
})();
