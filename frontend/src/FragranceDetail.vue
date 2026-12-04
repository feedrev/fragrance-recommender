<script setup>
import { onUnmounted, ref, watch } from 'vue';
import bottle from './bottle.svg';
import { getFragrance, usesStaticData } from './fragrance-data.js';
import { catalogLink } from './routes.js';
import SimilarFragrances from './SimilarFragrances.vue';

document.title = 'Аромат · Демонстрация рекомендаций';

const props = defineProps({
  id: { type: String, required: true },
  catalog: { type: Object, required: true },
});

defineEmits(['retry-catalog']);

const detail = ref({ status: 'loading' });

let detailRequest;

const labels = { top: 'Верхние ноты', middle: 'Ноты сердца', base: 'Базовые ноты' };
const accentSets = [
  ['древесный', 'пачулиевый', 'удовый', 'землистый', 'ореховый', 'мшистый', 'кожаный'],
  ['амбровый', 'теплый пряный', 'пряный', 'табачный', 'бальзамический', 'дымный'],
  ['цитрусовый', 'тропический', 'фруктовый', 'свежий пряный'],
  ['фужерный', 'зеленый', 'травяной', 'свежий', 'морской', 'водный'],
  ['цветочный', 'розовый', 'пудровый', 'белые цветы', 'фиалковый', 'ирис'],
  ['сладкий', 'ванильный', 'медовый', 'карамельный', 'лактонный'],
];
const accordTone = value => accentSets.findIndex(set => set.includes(value));

async function loadDetail() {
  detailRequest?.abort();
  const request = new AbortController();
  detailRequest = request;
  detail.value = { status: 'loading' };
  try {
    const data = await getFragrance(props.id, props.catalog.items, request.signal);
    if (!request.signal.aborted) {
      detail.value = { status: 'ready', data };
      document.title = data.name + ' · Демонстрация рекомендаций';
    }
  } catch (error) {
    if (!request.signal.aborted) {
      detail.value = { status: error.status === 404 && (!usesStaticData || !props.catalog.items.some(item => item.id === props.id))
        ? 'missing' : 'error' };
    }
  }
}

watch(() => props.catalog.status, status => {
  if (!usesStaticData) return;
  if (status === 'ready') loadDetail();
}, { immediate: true });

if (!usesStaticData) loadDetail();

onUnmounted(() => {
  detailRequest?.abort();
});
</script>

<template>
  <nav class="crumbs" aria-label="Хлебные крошки">
    <a :href="catalogLink">Каталог</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ detail.data?.name ?? id }}</span>
  </nav>

  <section v-if="usesStaticData && catalog.status === 'error'" class="status" role="alert">
    <p>Не удалось загрузить каталог ароматов.</p>
    <button class="text-button" type="button" @click="$emit('retry-catalog')">Повторить</button>
  </section>
  <p v-else-if="detail.status === 'loading'" class="status" role="status">Загружаем аромат…</p>
  <section v-else-if="detail.status === 'missing'" class="status">
    <h1>Аромат не найден</h1>
    <a :href="catalogLink">Вернуться в каталог</a>
  </section>
  <section v-else-if="detail.status === 'error'" class="status" role="alert">
    <p>Не удалось загрузить аромат.</p>
    <button class="text-button" type="button" @click="loadDetail">Повторить</button>
  </section>

  <article v-else class="product-layout">
    <figure class="product-image">
      <img :src="bottle" alt="Нейтральная иллюстрация парфюмерного флакона" width="640" height="640">
    </figure>

    <div class="product-copy">
      <h1>{{ detail.data.name }}</h1>
      <p class="product-sku">Артикул <span class="sku">{{ detail.data.sku }}</span></p>

      <details class="section" open>
        <summary>Семейства и ноты</summary>
        <dl class="profile">
          <div>
            <dt>Семейства</dt>
            <dd>{{ detail.data.families?.join(', ') ?? 'Нет данных' }}</dd>
          </div>
          <div v-for="(label, layer) in labels" :key="layer">
            <dt>{{ label }}</dt>
            <dd>{{ detail.data.notes[layer]?.join(', ') ?? 'Нет данных' }}</dd>
          </div>
        </dl>
      </details>

      <details class="section" open>
        <summary>Аккорды</summary>
        <ul v-if="detail.data.accords" class="accords">
          <li v-for="accord in detail.data.accords" :key="accord" :class="'accord tone-' + accordTone(accord)">{{ accord }}</li>
        </ul>
        <p v-else class="section-empty">Нет данных</p>
      </details>

      <SimilarFragrances
          :id="id"
          :catalog="catalog"
          @retry-catalog="$emit('retry-catalog')"
      />
    </div>
  </article>
</template>
