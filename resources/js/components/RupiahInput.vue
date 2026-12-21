<script setup>
import { computed, ref, watch } from 'vue';
import { formatDots, parseRupiahStrict } from '../services/finance';

const props = defineProps({
  modelValue: { type: [Number, String], default: '' },
  min: { type: Number, default: 0 },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  placeholder: { type: String, default: '0' },
});

const emit = defineEmits(['update:modelValue', 'invalid']);
const inputEl = ref(null);
const inputError = ref('');

watch(() => props.modelValue, () => {
  if (inputError.value) {
    inputError.value = '';
    inputEl.value?.setCustomValidity?.('');
    emit('invalid', '');
  }
});

const displayValue = computed(() => {
  if (props.modelValue === '' || props.modelValue === null || props.modelValue === undefined) {
    return '';
  }
  const num = Number(props.modelValue);
  if (!Number.isFinite(num) || num < 0) return '';
  if (num === 0 && props.min > 0) return '';
  return Math.trunc(num).toLocaleString('id-ID');
});

function onInput(event) {
  const input = event.target;
  const raw = input.value;
  const cursorFromEnd = raw.length - (input.selectionStart ?? raw.length);
  const parsed = parseRupiahStrict(raw);

  if (!parsed.ok) {
    inputError.value = parsed.error;
    input.setCustomValidity(parsed.error);
    emit('invalid', parsed.error);
    return;
  }

  inputError.value = '';
  input.setCustomValidity('');
  emit('invalid', '');

  if (parsed.value === '') {
    input.value = '';
    emit('update:modelValue', props.min === 0 ? 0 : '');
    return;
  }

  const formatted = formatDots(parsed.value);
  input.value = formatted;
  emit('update:modelValue', parsed.value);

  const nextCursor = Math.max(0, formatted.length - cursorFromEnd);
  requestAnimationFrame(() => {
    try { input.setSelectionRange(nextCursor, nextCursor); } catch { /* ignore */ }
  });
}
</script>

<template>
  <span class="rupiah-input-wrap">
    <input
      ref="inputEl"
      type="text"
      inputmode="numeric"
      :value="displayValue"
      :required="required"
      :disabled="disabled"
      :placeholder="placeholder"
      :aria-invalid="Boolean(inputError)"
      autocomplete="off"
      @input="onInput"
    />
    <small v-if="inputError" class="form-error" role="alert">{{ inputError }}</small>
  </span>
</template>
