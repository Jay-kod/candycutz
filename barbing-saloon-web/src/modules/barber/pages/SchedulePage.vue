<template>
  <BarberLayout>
    <section class="space-y-3.5 sm:space-y-5 animate-fade-in pb-16 w-full min-w-0">
      <ScheduleSkeleton v-if="loading" />

      <template v-else>
        <ScheduleHeader
          v-model:activeSection="activeSection"
          :is-saving="isSaving"
          :is-refreshing="isRefreshing"
          :has-unsaved-changes="hasUnsavedChanges"
          :upcoming-count="appointments.length"
          @refresh="loadData({ silent: true })"
          @save="saveSchedule"
        />

        <ScheduleSummary
          :stats="scheduleStats"
          :active-section="activeSection"
          @select-section="activeSection = $event"
        />

        <div
          class="grid gap-3.5 sm:gap-5 items-start"
          :class="activeSection === 'all' ? 'lg:grid-cols-[1.15fr_0.85fr]' : 'grid-cols-1'"
        >
          <ScheduleHoursCard
            v-if="activeSection === 'all' || activeSection === 'roster'"
            :working-hours="workingHours"
            :day-name="dayName"
            :format-shift-duration="formatShiftDuration"
            @apply-weekdays="applyWeekdaysFromMonday"
          />

          <div
            v-if="activeSection === 'all' || activeSection === 'upcoming'"
            :class="{ 'lg:sticky lg:top-6': activeSection === 'all' }"
          >
            <ScheduleUpcomingCard
              :appointments="appointments"
              :get-month="getMonth"
              :get-day="getDay"
              :format-time-display="formatTimeDisplay"
            />
          </div>
        </div>
      </template>

      <ScheduleSaveBar
        :visible="hasUnsavedChanges"
        :saving="isSaving"
        @save="saveSchedule"
        @discard="discardChanges"
      />
    </section>
  </BarberLayout>
</template>

<script setup>
import { ref } from 'vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import { useBarberSchedule } from '../composables/useBarberSchedule';
import ScheduleHeader from '../components/schedule/ScheduleHeader.vue';
import ScheduleSummary from '../components/schedule/ScheduleSummary.vue';
import ScheduleHoursCard from '../components/schedule/ScheduleHoursCard.vue';
import ScheduleUpcomingCard from '../components/schedule/ScheduleUpcomingCard.vue';
import ScheduleSaveBar from '../components/schedule/ScheduleSaveBar.vue';
import ScheduleSkeleton from '../components/schedule/ScheduleSkeleton.vue';

const activeSection = ref('all');

const {
  loading,
  isRefreshing,
  isSaving,
  appointments,
  workingHours,
  hasUnsavedChanges,
  scheduleStats,
  dayName,
  getMonth,
  getDay,
  formatTimeDisplay,
  formatShiftDuration,
  applyWeekdaysFromMonday,
  discardChanges,
  loadData,
  saveSchedule,
} = useBarberSchedule();
</script>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
