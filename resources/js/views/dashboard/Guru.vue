<script setup>
import CardPembelajaran from './CardPembelajaran.vue'
</script>

<template>
  <div class="d-flex flex-column gap-6">
    <div class="d-flex flex-wrap align-center justify-space-between gap-4">
      <div>
        <h2 class="text-h5 font-weight-semibold mb-1">
          Selamat datang, {{ $user.name }}
        </h2>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Semester aktif: <strong>{{ $semester.nama }}</strong>
        </p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <VBtn
          variant="tonal"
          color="primary"
          :to="{ name: 'referensi-tujuan-pembelajaran' }"
        >
          Kelola TP
        </VBtn>
        <VBtn
          color="primary"
          :to="{ name: 'nilai-akademik-nilai-akhir' }"
        >
          Input Nilai Akhir
        </VBtn>
      </div>
    </div>

    <VRow>
      <VCol cols="12">
        <CardPembelajaran
          :card-title="`Mata Pelajaran yang Diampu — ${$semester.nama}`"
          card-url="/dashboard"
          :show-summary="true"
        />
      </VCol>
      <VCol
        v-if="$can('read', 'Wali')"
        cols="12"
      >
        <CardPembelajaran
          card-url="/dashboard/wali"
          :card-sub-title="true"
        />
      </VCol>
      <VCol
        v-if="$can('read', 'Pilihan')"
        cols="12"
      >
        <CardPembelajaran
          card-url="/dashboard/wali-matpil"
          :card-sub-title="true"
        />
      </VCol>
    </VRow>
  </div>
</template>
