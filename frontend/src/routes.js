export const catalogLink = '#/';

export function fragranceLink(id) {
  return '#/fragrances/' + encodeURIComponent(id);
}

export function readRoute() {
  const hash = window.location.hash;
  if (!hash || hash === '#' || hash === catalogLink) return { type: 'catalog' };
  const id = hash.match(/^#\/fragrances\/([FMU]\d{3})$/)?.[1];
  return id ? { type: 'fragrance', id } : { type: 'missing' };
}
