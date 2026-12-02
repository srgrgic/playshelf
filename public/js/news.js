const form = document.getElementById('news-filters');
const list = document.getElementById('news-list');
const pagination = document.getElementById('news-pagination');
const statusLine = document.getElementById('news-status');

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text ?? '';
  return div.innerHTML;
}

function formatDate(sqlDate) {
  return new Date(sqlDate.replace(' ', 'T')).toLocaleDateString('en-GB');
}

function currentFilters() {
  return { q: form.q.value.trim(), category: form.category.value, page: 1 };
}

async function load(filters) {
  const query = new URLSearchParams({
    q: filters.q,
    category: filters.category,
    page: filters.page,
  });
  statusLine.textContent = 'Loading...';
  try {
    const response = await fetch(`/api/v1/news?${query}`);
    const json = await response.json();
    if (json.error) {
      statusLine.textContent = 'News is currently unavailable.';
      return;
    }
    render(json, filters);
    history.replaceState(null, '', `/news?${query}`);
  } catch (e) {
    statusLine.textContent = 'Error while loading news.';
  }
}

function render({ data, meta }, filters) {
  statusLine.textContent = meta.total === 0
    ? 'No news matches your search.'
    : `${meta.total} article(s) found.`;

  list.innerHTML = data.map(item => `
    <article class="card">
      <div class="card-body">
        <span class="tag">${escapeHtml(item.category)}</span>
        <h3><a href="/news/${Number(item.id)}">${escapeHtml(item.title)}</a></h3>
        <p>${escapeHtml(item.summary ?? '')}</p>
        <small class="meta">By ${escapeHtml(item.author)} · ${formatDate(item.published_at)}</small>
      </div>
    </article>
  `).join('');

  pagination.innerHTML = '';
  for (let i = 1; i <= meta.pages; i++) {
    const link = document.createElement('a');
    link.href = '#';
    link.textContent = i;
    if (i === meta.page) link.classList.add('current');
    link.addEventListener('click', (event) => {
      event.preventDefault();
      load({ ...filters, page: i });
    });
    pagination.appendChild(link);
  }
}

form.addEventListener('submit', (event) => {
  event.preventDefault();
  load(currentFilters());
});

const params = new URLSearchParams(window.location.search);
form.q.value = params.get('q') ?? '';
form.category.value = params.get('category') ?? '0';
load({
  q: form.q.value,
  category: form.category.value,
  page: Math.max(1, parseInt(params.get('page') ?? '1', 10) || 1),
});