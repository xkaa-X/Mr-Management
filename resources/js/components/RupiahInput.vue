<script setup>
import { computed } from 'vue';
import { formatDots } from '../services/finance';

const props = defineProps({
  modelValue: { type: [Number, String], default: '' },
  min: { type: Number, default: 0 },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  placeholder: { type: String, default: '0' },
});

const emit = defineEmits(['update:modelValue']);

const displayValue = computed(() => {
  if (props.modelValue === '' || props.modelValue === null || props.modelValue === undefined) {
    return '';
  }
  const num = Number(props.modelValue);
  if (!Number.isFinite(num)) return '';
  if (num === 0 && props.min > 0) return '';
  return Math.max(0, Math.trunc(num)).toLocaleString('id-ID');
});

function onInput(event) {
  const input = event.target;
  const raw = input.value;
  const cursorFromEnd = raw.length - (input.selectionStart ?? raw.length);
  const digits = raw.replace(/\D/g, '');

  if (!digits) {
    input.value = '';
    emit('update:modelValue', props.min === 0 ? 0 : '');
    return;
  }

  const parsed = Number(digits);
  if (!Number.isSafeInteger(parsed)) {
    input.value = displayValue.value;
    return;
  }

  const formatted = formatDots(digits);
  input.value = formatted;
  emit('update:modelValue', parsed);

  const nextCursor = Math.max(0, formatted.length - cursorFromEnd);
  requestAnimationFrame(() => {
    try { input.setSelectionRange(nextCursor, nextCursor); } catch { /* ignore */ }
  });
}
</script>

<template>
  <input
    type="text"
    inputmode="numeric"
    :value="displayValue"
    :required="required"
    :disabled="disabled"
    :placeholder="placeholder"
    autocomplete="off"
    @input="onInput"
  />
</template>
