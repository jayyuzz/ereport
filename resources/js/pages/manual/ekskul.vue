<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Ekstrakurikuler (Manual)',
  },
})

const items = ref([])
const gurus = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const isEdit = ref(false)
const editId = ref(null)

const form = ref({
  nama_ekskul: '',
  guru_id: null,
})

const headers = [
  { title: 'Nama Ekstrakurikuler', key: 'nama_ekskul' },
  { title: 'Pembina', key: 'pembina' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/ekskul')
    items.value = res.items || []
    gurus.value = res.gurus || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  form.value = { nama_ekskul: '', guru_id: null }
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.ekstrakurikuler_id
  form.value = {
    nama_ekskul: item.nama_ekskul || '',
    guru_id: item.guru_id,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.nama_ekskul || !form.value.guru_id)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/ekskul/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/ekskul', {
        method: 'POST',
        body: form.value,
      })
    }
    dialog.value = false
    await fetchData()
  } finally {
    saving.value = false
  }
}

const remove = async item => {
  if (!confirm(`Hapus ekstrakurikuler "${item.nama_ekskul}"?`))
    return
  await $api(`/manual/ekskul/${item.ekstrakurikuler_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>Ekstrakurikuler (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah Ekstrakurikuler
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada ekstrakurikuler."
    >
      <template #item.actions="{ item }">
        <VBtn size="small" variant="text" color="primary" @click="openEdit(item)">
          Edit
        </VBtn>
        <VBtn size="small" variant="text" color="error" @click="remove(item)">
          Hapus
        </VBtn>
      </template>
    </VDataTable>
  </VCard>

  <VDialog v-model="dialog" max-width="520">
    <VCard>
      <VCardTitle>{{ isEdit ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler' }}</VCardTitle>
      <VCardText>
        <VTextField v-model="form.nama_ekskul" label="Nama Ekstrakurikuler" class="mb-3" />
        <VAutocomplete
          v-model="form.guru_id"
          :items="gurus"
          item-title="nama"
          item-value="guru_id"
          label="Pembina"
        />
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
