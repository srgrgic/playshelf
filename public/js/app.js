const input = document.getElementById('search');
const results = document.getElementById('results');
let timer;

input.addEventListener('input', () => {
  clearTimeout(timer);
  timer = setTimeout(() => search(input.value.trim()), 400);
});

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text ?? '';
  return div.innerHTML;
}

function sourceNote(meta) {
  const time = new Date(meta.fetched_at).toLocaleString('en-GB');
  const text = meta.stale
    ? `RAWG is not responding. Showing the last saved results from ${time}.`
    : `Data from RAWG, last fetched ${time}.`;
  return `<p class="meta" style="grid-column: 1 / -1">${escapeHtml(text)}</p>`;
}

async function search(query) {
  if (query.length < 2) {
    results.innerHTML = '';
    return;
  }
  results.innerHTML = '<p>Loading...</p>';
  try {
    const response = await fetch(`/api/v1/games?q=${encodeURIComponent(query)}`);
    const json = await response.json();

    if (json.error) {
      results.innerHTML = '<p>The service is currently unavailable. Please try again later.</p>';
      return;
    }
    if (json.data.games.length === 0) {
      results.innerHTML = '<p>No results found.</p>';
      return;
    }
    results.innerHTML = sourceNote(json.meta) + json.data.games.map(game => `
      <a class="card" href="/games/${Number(game.id)}">
        <img src="${escapeHtml(game.image ?? '')}" alt="${escapeHtml(game.title)}" loading="lazy">
        <div class="card-body">
          <h3>${escapeHtml(game.title)}</h3>
          <p>Rating: ${escapeHtml(String(game.rating ?? '-'))}</p>
        </div>
      </a>
    `).join('');
  } catch (e) {
    results.innerHTML = '<p>Error while fetching data.</p>';
  }
}