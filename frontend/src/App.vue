<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import FragranceDetail from './FragranceDetail.vue';
import { getCatalog } from './fragrance-data.js';
import { catalogLink, readRoute } from './routes.js';
import FragranceCatalog from './FragranceCatalog.vue';

const route = ref(readRoute());
const catalog = ref({ status: 'loading', items: [] });
const main = ref(null);
let catalogRequest;

async function loadCatalog() {
  catalogRequest?.abort();
  const controller = new AbortController();
  catalogRequest = controller;
  catalog.value = { status: 'loading', items: [] };
  try {
    const { items } = await getCatalog(controller.signal);
    if (!controller.signal.aborted) catalog.value = { status: 'ready', items };
  } catch {
    if (!controller.signal.aborted) catalog.value = { status: 'error', items: [] };
  }
}

function syncRoute() {
  route.value = readRoute();
  nextTick(() => {
    window.scrollTo(0, 0);
    main.value?.focus({ preventScroll: true });
  });
}

onMounted(() => {
  window.addEventListener('hashchange', syncRoute);
  loadCatalog();
});
onUnmounted(() => {
  window.removeEventListener('hashchange', syncRoute);
  catalogRequest?.abort();
});
watch(route, current => {
  if (current.type !== 'fragrance') document.title = 'Коллекция ароматов · Демонстрация рекомендаций';
});
</script>

<template>
  <header class="site-header">
    <div class="frame header-inner">
      <a class="wordmark" :href="catalogLink">Коллекция ароматов</a>
      <span class="prototype-label">Неофициальный экспериментальный прототип</span>
      <a class="header-link" :href="catalogLink" :aria-current="route.type === 'catalog' ? 'page' : undefined">Каталог</a>
    </div>
  </header>

  <main ref="main" class="frame site-main" tabindex="-1">
    <FragranceCatalog
        v-if="route.type === 'catalog'"
        :catalog="catalog"
        @retry="loadCatalog"
    />
    <FragranceDetail
      v-else-if="route.type === 'fragrance'"
      :key="route.id"
      :id="route.id"
      :catalog="catalog"
      @retry-catalog="loadCatalog"
    />

    <section v-else class="status">
      <h1>Страница не найдена</h1>
      <a :href="catalogLink">Вернуться в каталог</a>
    </section>
  </main>

  <footer class="site-footer">
    <div class="frame footer-inner">
      <span>Синтетическая выборка ароматов</span>
      <a :href="catalogLink">К каталогу</a>
    </div>
  </footer>
</template>
