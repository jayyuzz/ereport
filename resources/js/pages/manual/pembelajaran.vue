<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Pembelajaran (Manual)',
  },
})

const items = ref([])
const rombels = ref([])
const gurus = ref([])
const mapels = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const isEdit = ref(false)
const editId = ref(null)

const form = ref({
  rombongan_belajar_id: null,
  mata_pelajaran_id: null,
  nama_mata_pelajaran: '',
  guru_id: null,
})

const headers = [
  { title: 'Rombel', key: 'nama_rombel' },
  { title: 'Mata Pelajaran', key: 'nama_mata_pelajaran' },
  { title: 'Guru Pengajar', key: 'nama_guru' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/pembelajaran')
    items.value = res.items || []
    rombels.value = res.rombels || []
    gurus.value = res.gurus || []
    mapels.value = res.mapels || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  form.value = {
    rombongan_belajar_id: null,
    mata_pelajaran_id: null,
    nama_mata_pelajaran: '',
    guru_id: null,
  }
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.pembelajaran_id
  form.value = {
    rombongan_belajar_id: item.rombongan_belajar_id,
    mata_pelajaran_id: item.mata_pelajaran_id,
    nama_mata_pelajaran: item.nama_mata_pelajaran || '',
    guru_id: item.guru_id,
  }
  dialog.value = true
}

const onMapelChange = val => {
  const found = mapels.value.find(m => m.mata_pelajaran_id === val)
  if (found && !form.value.nama_mata_pelajaran)
    form.value.nama_mata_pelajaran = found.nama
}

const save = async () => {
  if (!form.value.rombongan_belajar_id || !form.value.mata_pelajaran_id || !form.value.nama_mata_pelajaran)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/pembelajaran/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/pembelajaran', {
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
  if (!confirm(`Hapus pembelajaran "${item.nama_mata_pelajaran}" di "${item.nama_rombel}"?`))
    return
  await $api(`/manual/pembelajaran/${item.pembelajaran_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>Pembelajaran / Mapel per Rombel (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah Pembelajaran
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada pembelajaran. Klik Tambah Pembelajaran untuk memulai."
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

  <VDialog v-model="dialog" max-width="600">
    <VCard>
      <VCardTitle>{{ isEdit ? 'Edit Pembelajaran' : 'Tambah Pembelajaran' }}</VCardTitle>
      <VCardText>
        <VAutocomplete
          v-model="form.rombongan_belajar_id"
          :items="rombels"
          item-title="nama"
          item-value="rombongan_belajar_id"
          label="Rombongan Belajar"
          class="mb-3"
        />
        <VAutocomplete
          v-model="form.mata_pelajaran_id"
          :items="mapels"
          item-title="nama"
          item-value="mata_pelajaran_id"
          label="Referensi Mata Pelajaran"
          class="mb-3"
          @update:model-value="onMapelChange"
        />
        <VTextField
          v-model="form.nama_mata_pelajaran"
          label="Nama Mata Pelajaran di Rapor"
          class="mb-3"
        />
        <VAutocomplete
          v-model="form.guru_id"
          :items="gurus"
          item-title="nama"
          item-value="guru_id"
          label="Guru Pengajar"
          clearable
        />
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
