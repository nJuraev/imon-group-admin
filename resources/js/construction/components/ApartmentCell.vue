<script setup>
import { computed } from 'vue'

const props = defineProps({
  apartment: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['click'])

// Get status color
const statusColor = computed(() => {
  return props.apartment.statusColor || 'secondary'
})

// Get status label for tooltip
const statusLabel = computed(() => {
  return props.apartment.statusLabel || 'Не определен'
})

// Format area
const formattedArea = computed(() => {
  return `${props.apartment.area.toFixed(1)} кв.м`
})

// Handle click
const handleClick = () => {
  emit('click', props.apartment)
}
</script>

<template>
  <div
    class="apartment-cell"
    :class="`status-${apartment.status}`"
    @click="handleClick"
    role="button"
    :title="statusLabel"
  >
    <!-- Background color based on status -->
    <div class="cell-background" :style="{ backgroundColor: getStatusBgColor() }" />

    <!-- Cell content -->
    <div class="cell-content">
      <!-- Room count or title -->
      <div class="apartment-number">
        {{ apartment.roomCountLabel || `Апт. ${apartment.apartmentNumber}` }}
      </div>

      <!-- Area -->
      <div class="apartment-area">
        {{ formattedArea }}
      </div>

      <!-- Status indicator -->
      <div class="status-badge" :class="`status-${apartment.status}`">
        <VIcon :icon="getStatusIcon()" size="16" />
      </div>
    </div>
  </div>
</template>

<script>
export default {
  methods: {
    getStatusBgColor() {
      const colorMap = {
        available: '#10b981',
        reserved: '#f59e0b',
        sold: '#ef4444',
      }
      return colorMap[this.$props.apartment.status] || '#9ca3af'
    },
    getStatusIcon() {
      const iconMap = {
        available: 'tabler-check-circle',
        reserved: 'tabler-alert-circle',
        sold: 'tabler-lock',
      }
      return iconMap[this.$props.apartment.status] || 'tabler-help-circle'
    },
  },
}
</script>

<style lang="scss" scoped>
.apartment-cell {
  position: relative;
  width: 100%;
  min-height: 120px;
  border-radius: 8px;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.2s ease-in-out;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;

  &:hover {
    transform: translateY(-4px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  }

  &:active {
    transform: translateY(-2px);
  }

  .cell-background {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    opacity: 0.9;
    z-index: 0;
  }

  .cell-content {
    position: relative;
    z-index: 1;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 8px;
    gap: 4px;
    text-align: center;
    color: white;

    .apartment-number {
      font-weight: 600;
      font-size: 0.875rem;
      line-height: 1.25rem;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
      word-break: break-word;
    }

    .apartment-area {
      font-size: 0.75rem;
      line-height: 1rem;
      opacity: 0.95;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .status-badge {
      margin-top: 2px;
      opacity: 0.9;
    }
  }

  // Status-specific styles
  &.status-available {
    .cell-background {
      background-color: #10b981;
    }
  }

  &.status-reserved {
    .cell-background {
      background-color: #f59e0b;
    }
  }

  &.status-sold {
    .cell-background {
      background-color: #ef4444;
    }
  }

  @media (max-width: 768px) {
    min-height: 100px;

    .cell-content {
      .apartment-number {
        font-size: 0.75rem;
      }

      .apartment-area {
        font-size: 0.65rem;
      }
    }
  }
}
</style>



