const newsWidgets = Array.from(document.querySelectorAll('[data-maritime-news-widget]'));

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function isSafeHttpUrl(url) {
    return typeof url === 'string' && /^https?:\/\//i.test(url.trim());
}

function formatDate(isoOrString, locale) {
    if (!isoOrString) {
        return '-';
    }

    const parsed = new Date(isoOrString);
    if (Number.isNaN(parsed.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat(locale === 'id' ? 'id-ID' : 'en-US', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(parsed);
}

function buildArticleCardHtml(article, widget) {
    const locale = widget.dataset.locale === 'id' ? 'id' : 'en';
    const compact = widget.dataset.compact === 'true';
    const readLabel = widget.dataset.readSourceLabel || 'Read Source Article';
    const publishedLabel = widget.dataset.publishedLabel || 'Published';
    const fetchedLabel = widget.dataset.fetchedLabel || 'Fetched';
    const placeholderLabel = widget.dataset.placeholderLabel || 'No RSS Image';

    const mediaBlock = isSafeHttpUrl(article.image_url)
        ? `<div class="ct-news-media-wrap ${compact ? 'ct-news-media-wrap-compact' : ''}">
               <img src="${escapeHtml(article.image_url)}" alt="${escapeHtml(article.title)}" loading="lazy" class="ct-news-thumb">
           </div>`
        : '';

    const categoriesHtml = Array.isArray(article.raw_categories) && article.raw_categories.length > 0
        ? article.raw_categories.slice(0, 2).map((cat) => `<span class="ct-pill ct-pill-slate">${escapeHtml(cat)}</span>`).join('')
        : (article.category ? `<span class="ct-pill ct-pill-slate">${escapeHtml(article.category)}</span>` : '');

    const portBadge = article.port_city
        ? `<span class="ct-pill ct-pill-teal">${escapeHtml(article.port_city)}</span>`
        : '';

    const linkHtml = isSafeHttpUrl(article.article_url)
        ? `<a href="${escapeHtml(article.article_url)}" target="_blank" rel="noopener noreferrer" class="ct-btn ct-btn-sm ct-btn-outline">${escapeHtml(readLabel)} &rarr;</a>`
        : '';

    const pubFormatted = article.published_at_human || formatDate(article.published_at, locale);
    const fetchedFormatted = article.fetched_at_human || formatDate(article.fetched_at, locale);

    return `
        <article class="ct-news-card ct-news-card-live-enter" data-news-hash="${escapeHtml(article.url_hash || '')}" data-news-id="${escapeHtml(article.id || '')}">
            ${mediaBlock}
            <div class="ct-news-card-top">
                <span class="ct-pill ct-pill-navy">${escapeHtml(article.source_name || 'Maritime Feed')}</span>
                <span class="ct-tabular ct-news-date">${escapeHtml(pubFormatted)}</span>
            </div>
            <h4 class="ct-news-title">${escapeHtml(article.title)}</h4>
            ${article.summary ? `<p class="ct-news-summary">${escapeHtml(article.summary)}</p>` : ''}
            <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                ${portBadge}
                ${categoriesHtml}
            </div>
            <div class="ct-news-meta-footer">
                <small class="ct-tabular" style="font-size:11px; color:var(--ct-text-light);">${escapeHtml(fetchedLabel)}: ${escapeHtml(fetchedFormatted)}</small>
                ${linkHtml}
            </div>
        </article>
    `;
}

function updateLiveConnectionBadge(isConnected) {
    newsWidgets.forEach((widget) => {
        const badge = widget.querySelector('[data-news-live-badge]');
        if (!badge) {
            return;
        }

        const label = isConnected
            ? (widget.dataset.liveConnected || 'LIVE Real-Time')
            : (widget.dataset.liveStandby || 'Scheduled Feed');

        badge.className = isConnected ? 'ct-pill ct-pill-emerald' : 'ct-pill ct-pill-slate';
        badge.innerHTML = isConnected
            ? `<span class="ct-live-dot" aria-hidden="true"></span> ${escapeHtml(label)}`
            : escapeHtml(label);
    });
}

function applyFeedHealthUpdate(feedHealth) {
    if (!feedHealth) {
        return;
    }

    const overallStatus = String(feedHealth.status || 'UNAVAILABLE').toUpperCase();
    const toneClass = overallStatus === 'ACTIVE'
        ? 'ct-pill ct-pill-emerald'
        : (overallStatus === 'DELAYED' ? 'ct-pill ct-pill-amber' : 'ct-pill ct-pill-red');

    newsWidgets.forEach((widget) => {
        const statusEl = widget.querySelector('[data-news-feed-status]');
        if (statusEl) {
            statusEl.className = toneClass;
            statusEl.textContent = overallStatus;
        }

        const updatedEl = widget.querySelector('[data-news-last-updated]');
        if (updatedEl && (feedHealth.last_success_human || feedHealth.last_success_at)) {
            updatedEl.textContent = feedHealth.last_success_human || formatDate(feedHealth.last_success_at, widget.dataset.locale);
        }
    });
}

function handleIncomingNewsPayload(payload) {
    if (!payload || !Array.isArray(payload.articles)) {
        return;
    }

    applyFeedHealthUpdate(payload.feed_health);

    let anyPrepended = false;

    newsWidgets.forEach((widget) => {
        const listEl = widget.querySelector('[data-maritime-news-feed]');
        if (!listEl) {
            return;
        }

        const filterPortId = widget.dataset.filterPortId ? Number(widget.dataset.filterPortId) : null;
        const filterCategory = widget.dataset.filterCategory || '';
        const maxItems = Math.max(1, Number(widget.dataset.maxItems || 12));

        const matchingArticles = payload.articles.filter((article) => {
            if (filterPortId && Number(article.port_id || 0) !== filterPortId) {
                return false;
            }
            if (filterCategory && String(article.category || '') !== filterCategory) {
                return false;
            }
            return true;
        });

        if (matchingArticles.length === 0) {
            return;
        }

        const emptyBox = widget.querySelector('[data-news-empty-state]');
        if (emptyBox) {
            emptyBox.remove();
        }

        [...matchingArticles].reverse().forEach((article) => {
            const hash = String(article.url_hash || '');
            const id = String(article.id || '');
            const alreadyPresent = (hash && listEl.querySelector(`[data-news-hash="${CSS.escape(hash)}"]`))
                || (id && listEl.querySelector(`[data-news-id="${CSS.escape(id)}"]`));
            if (alreadyPresent) {
                return;
            }

            listEl.insertAdjacentHTML('afterbegin', buildArticleCardHtml(article, widget));
            anyPrepended = true;
        });

        while (listEl.children.length > maxItems) {
            listEl.lastElementChild?.remove();
        }
    });

    if (anyPrepended && payload.inserted_count > 0) {
        const firstWidget = newsWidgets[0];
        const toast = document.querySelector('[data-notification-toast]');
        const toastTitle = toast?.querySelector('[data-notification-toast-title]');
        const toastMessage = toast?.querySelector('[data-notification-toast-message]');
        if (toast && toastTitle && toastMessage && firstWidget) {
            const msgTemplate = firstWidget.dataset.newArticleToast || ':count new maritime article(s) received';
            toastTitle.textContent = firstWidget.dataset.liveConnected || 'LIVE Maritime News';
            toastMessage.textContent = msgTemplate.replaceAll(':count', String(payload.inserted_count));
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 5500);
        }
    }
}

if (newsWidgets.length > 0 && window.Echo) {
    const channel = window.Echo.private('maritime.news');

    channel.listen('.maritime.news.updated', (payload) => {
        handleIncomingNewsPayload(payload);
    });

    channel.subscribed(() => {
        updateLiveConnectionBadge(true);
    });

    channel.error(() => {
        updateLiveConnectionBadge(false);
    });
} else if (newsWidgets.length > 0) {
    updateLiveConnectionBadge(false);
}
