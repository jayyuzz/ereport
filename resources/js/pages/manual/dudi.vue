<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'DU/DI Tempat PKL (Manual)',
  },
})

const items = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const isEdit = ref(false)
const editId = ref(null)

const form = ref({
  nama: '',
  nama_bidang_usaha: '',
  alamat_jalan: '',
  telp: '',
})

const headers = [
  { title: 'Nama DU/DI', key: 'nama' },
  { title: 'Bidang Usaha', key: 'nama_bidang_usaha' },
  { title: 'Alamat', key: 'alamat_jalan' },
  { title: 'Telepon', key: 'telp' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/dudi')
    items.value = res.items || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  form.value = { nama: '', nama_bidang_usaha: '', alamat_jalan: '', telp: '' }
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.dudi_id
  form.value = {
    nama: item.nama || '',
    nama_bidang_usaha: item.nama_bidang_usaha || '',
    alamat_jalan: item.alamat_jalan || '',
    telp: item.telp || '',
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.nama || !form.value.nama_bidang_usaha || !form.value.alamat_jalan)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/dudi/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/dudi', {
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
  if (!confirm(`Hapus DU/DI "${item.nama}"?`))
    return
  await $api(`/manual/dudi/${item.dudi_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>DU/DI Tempat PKL (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah DU/DI
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada data DU/DI."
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

  <VDialog v-model="dialog" max-width="560">
    <VCard>
      <VCardTitle>{{ isEdit ? 'Edit DU/DI' : 'Tambah DU/DI' }}</VCardTitle>
      <VCardText>
        <VTextField v-model="form.nama" label="Nama Perusahaan / Instansi" class="mb-3" />
        <VTextField v-model="form.nama_bidang_usaha" label="Bidang Usaha" class="mb-3" />
        <VTextField v-model="form.alamat_jalan" label="Alamat Lengkap" class="mb-3" />
        <VTextField v-model="form.telp" label="No. Telepon (opsional)" />
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
