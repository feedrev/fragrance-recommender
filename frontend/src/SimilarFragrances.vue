<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { getSimilar } from './fragrance-data.js';
import { fragranceLink } from './routes.js';

const props = defineProps({
  id: { type: String, required: true },
  catalog: { type: Object, required: true },
});

defineEmits(['retry-catalog']);

const similar = ref({ status: 'loading' });
let similarRequest;

const matches = computed(() => {
  const byId = new Map(
      props.catalog.items.map(item => [item.id, item])
  );

  return (similar.value.items ?? []).map(item => ({
    ...item,
    fragrance: byId.get(item.id),
  }));
});

const missingMatch = computed(() =>
    matches.value.some(item => !item.fragrance)
);

function explanation({ accords, notes, families }) {
  const lines = [
    accords.length && 'Аккорды: ' + accords.slice(0, 2).join(', '),
    notes.length && 'Ноты: ' + notes.slice(0, 2).join(', '),
    families.length && 'Семейства: ' + families.slice(0, 2).join(', '),
  ].filter(Boolean);

  return lines.length
      ? lines.join(' · ')
      : 'Общие характеристики не указаны.';
}

async function loadSimilar() {
  similarRequest?.abort();

  const request = new AbortController();
  similarRequest = request;

  similar.value = { status: 'loading' };

  try {
    const result = await getSimilar(props.id, request.signal);

    if (!request.signal.aborted) {
      similar.value = { status: 'ready', ...result };
    }
  } catch {
    if (!request.signal.aborted) {
      similar.value = { status: 'error' };
    }
  }
}

watch(() => props.id, loadSimilar, { immediate: true });

onUnmounted(() => {
  similarRequest?.abort();
});
</script>

<template>
  <section class="section similar" aria-labelledby="similar-heading">
    <div class="similar-heading">
      <h2 id="similar-heading">Похожие ароматы</h2>
      <span v-if="similar.mode === 'fixture'" class="fixture-label">Тестовые данные</span>
    </div>
    <p v-if="similar.status === 'loading' || (matches.length && catalog.status === 'loading')" class="section-empty" role="status">
      Загружаем рекомендации…
    </p>
    <div v-else-if="similar.status === 'error'" class="recommendation-error" role="alert">
      <p>Не удалось загрузить рекомендации.</p>
      <button type="button" class="text-button" @click="loadSimilar">Повторить</button>
    </div>
    <div v-else-if="matches.length && catalog.status === 'error'" class="recommendation-error" role="alert">
      <p>Не удалось загрузить названия рекомендованных ароматов.</p>
      <button type="button" class="text-button" @click="$emit('retry-catalog')">Повторить</button>
    </div>
    <p v-else-if="!matches.length" class="section-empty">Для этого аромата пока нет рекомендаций.</p>
    <p v-else-if="missingMatch" class="section-empty" role="alert">Часть данных о похожих ароматах недоступна.</p>
    <ul v-else class="recommendations">
      <li v-for="match in matches" :key="match.id">
        <a class="recommendation" :href="fragranceLink(match.id)">
          <strong>{{ match.fragrance.name }}</strong>
          <span class="sku">{{ match.fragrance.sku }}</span>
          <span class="recommendation-reason">{{ explanation(match.shared) }}</span>
        </a>
      </li>
    </ul>
  </section>
</template>