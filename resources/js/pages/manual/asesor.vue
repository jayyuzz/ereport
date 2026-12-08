<script setup>
definePage({ meta: { action: 'read', subject: 'Administrator', title: 'Asesor (Manual)' } })
const headers = [
  { title: 'Nama Asesor', key: 'nama' },
  { title: 'L/P', key: 'jenis_kelamin' },
  { title: 'Email', key: 'email' },
]
</script>
<template>
  <VCard>
    <VCardItem><VCardTitle>Data Asesor (Input Manual)</VCardTitle></VCardItem>
    <VDataTable :headers="headers" :items="[]" no-data-text="Belum ada data Asesor." />
  </VCard>
</template>
