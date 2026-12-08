<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Jurusan Sekolah (Manual)',
  },
})

const items = ref([])
const refJurusan = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const isEdit = ref(false)
const editId = ref(null)

const form = ref({
  jurusan_id: null,
  nama_jurusan_sp: '',
})

const headers = [
  { title: 'Nama Jurusan Sekolah', key: 'nama_jurusan_sp' },
  { title: 'Referensi Jurusan', key: 'ref_nama_jurusan' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/jurusan-sp')
    items.value = res.items || []
    refJurusan.value = res.ref_jurusan || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  form.value = { jurusan_id: null, nama_jurusan_sp: '' }
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.jurusan_sp_id
  form.value = {
    jurusan_id: item.jurusan_id,
    nama_jurusan_sp: item.nama_jurusan_sp,
  }
  dialog.value = true
}

const onRefChange = val => {
  if (!form.value.nama_jurusan_sp) {
    const found = refJurusan.value.find(j => j.jurusan_id === val)
    if (found)
      form.value.nama_jurusan_sp = found.nama_jurusan
  }
}

const save = async () => {
  if (!form.value.jurusan_id || !form.value.nama_jurusan_sp)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/jurusan-sp/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/jurusan-sp', {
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
  if (!confirm(`Hapus jurusan "${item.nama_jurusan_sp}"?`))
    return
  await $api(`/manual/jurusan-sp/${item.jurusan_sp_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>Jurusan Sekolah (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah Jurusan
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada jurusan sekolah. Klik Tambah Jurusan untuk memulai."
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
      <VCardTitle>{{ isEdit ? 'Edit Jurusan' : 'Tambah Jurusan' }}</VCardTitle>
      <VCardText>
        <VAutocomplete
          v-model="form.jurusan_id"
          :items="refJurusan"
          item-title="nama_jurusan"
          item-value="jurusan_id"
          label="Referensi Jurusan"
          class="mb-4"
          @update:model-value="onRefChange"
        />
        <VTextField
          v-model="form.nama_jurusan_sp"
          label="Nama Jurusan di Sekolah"
          placeholder="Contoh: Teknik Komputer dan Jaringan"
        />
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
