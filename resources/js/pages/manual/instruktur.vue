<script setup>
definePage({ meta: { action: 'read', subject: 'Administrator', title: 'Instruktur (Manual)' } })
const headers = [
  { title: 'Nama Instruktur', key: 'nama' },
  { title: 'L/P', key: 'jenis_kelamin' },
  { title: 'Email', key: 'email' },
]
</script>
<template>
  <VCard>
    <VCardItem><VCardTitle>Data Instruktur (Input Manual)</VCardTitle></VCardItem>
    <VDataTable :headers="headers" :items="[]" no-data-text="Belum ada data Instruktur." />
  </VCard>
</template>
