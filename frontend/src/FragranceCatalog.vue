<script setup>
import { fragranceLink } from './routes.js';

defineProps({
  catalog: {
    type: Object,
    required: true,
  },
});

defineEmits(['retry']);
</script>

<template>
  <h1 class="catalog-title">
    Парфюмерная коллекция
  </h1>

  <p
      v-if="catalog.status === 'loading'"
      class="status"
      role="status"
  >
    Загружаем каталог…
  </p>

  <section
      v-else-if="catalog.status === 'error'"
      class="status"
      role="alert"
  >
    <p>Не удалось загрузить каталог.</p>

    <button
        class="text-button"
        type="button"
        @click="$emit('retry')"
    >
      Повторить
    </button>
  </section>

  <ul v-else class="catalog-grid" aria-label="Ароматы">
    <li v-for="item in catalog.items" :key="item.id">
      <a class="catalog-card" :href="fragranceLink(item.id)">
        <span class="catalog-name">{{ item.name }}</span>
        <span class="sku">{{ item.sku }}</span>
      </a>
    </li>
  </ul>
</template>