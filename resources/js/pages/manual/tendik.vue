<script setup>
definePage({ meta: { action: 'read', subject: 'Administrator', title: 'Tendik (Manual)' } })
const headers = [
  { title: 'Nama Tendik', key: 'nama' },
  { title: 'L/P', key: 'jenis_kelamin' },
  { title: 'NIP', key: 'nip' },
  { title: 'Email', key: 'email' },
]
</script>
<template>
  <VCard>
    <VCardItem><VCardTitle>Data Tendik (Input Manual)</VCardTitle></VCardItem>
    <VDataTable :headers="headers" :items="[]" no-data-text="Belum ada data Tendik." />
  </VCard>
</template>
