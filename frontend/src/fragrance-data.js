const source = import.meta.env.VITE_DATA_SOURCE || 'static';
const apiBase = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '');

export class FragranceRequestError extends Error {
  constructor(status) {
    super('Fragrance request returned HTTP ' + status);
    this.status = status;
  }
}

async function get(path, signal) {
  const response = await fetch(path, { signal, headers: { Accept: 'application/json' } });
  if (!response.ok) throw new FragranceRequestError(response.status);
  return response.json();
}

function urlFor(resource) {
  if (source === 'api') return apiBase + '/' + resource;
  return import.meta.env.BASE_URL + 'data/' + resource + '.json';
}

export function getCatalog(signal) {
  return get(urlFor('fragrances'), signal);
}

export async function getFragrance(id, catalog, signal) {
  if (source === 'static' && !catalog.some(item => item.id === id)) {
    throw new FragranceRequestError(404);
  }
  return get(urlFor('fragrances/' + encodeURIComponent(id)), signal);
}

export async function getSimilar(id, signal) {
  return get(urlFor('fragrances/' + encodeURIComponent(id) + '/similar'), signal);
}

export const usesStaticData = source === 'static';
