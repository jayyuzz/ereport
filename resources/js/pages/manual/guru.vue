<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Data Guru (Manual)',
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
  jenis_kelamin: 'L',
  nuptk: '',
  nip: '',
  tempat_lahir: '',
  tanggal_lahir: '1990-01-01',
  email: '',
})

const headers = [
  { title: 'Nama Guru', key: 'nama' },
  { title: 'L/P', key: 'jenis_kelamin' },
  { title: 'NUPTK', key: 'nuptk' },
  { title: 'NIP', key: 'nip' },
  { title: 'Email (Login)', key: 'email' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/guru')
    items.value = res.items || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  form.value = {
    nama: '',
    jenis_kelamin: 'L',
    nuptk: '',
    nip: '',
    tempat_lahir: '',
    tanggal_lahir: '1990-01-01',
    email: '',
  }
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.guru_id
  form.value = {
    nama: item.nama || '',
    jenis_kelamin: item.jenis_kelamin || 'L',
    nuptk: item.nuptk || '',
    nip: item.nip || '',
    tempat_lahir: item.tempat_lahir || '',
    tanggal_lahir: item.tanggal_lahir || '1990-01-01',
    email: item.email || '',
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.nama)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/guru/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/guru', {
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
  if (!confirm(`Hapus guru "${item.nama}"?`))
    return
  await $api(`/manual/guru/${item.guru_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>Data Guru (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah Guru
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada data guru. Klik Tambah Guru untuk memulai."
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
      <VCardTitle>{{ isEdit ? 'Edit Data Guru' : 'Tambah Data Guru' }}</VCardTitle>
      <VCardText>
        <VTextField v-model="form.nama" label="Nama Lengkap (dengan gelar)" class="mb-3" />
        <VSelect
          v-model="form.jenis_kelamin"
          :items="[{ title: 'Laki-laki', value: 'L' }, { title: 'Perempuan', value: 'P' }]"
          label="Jenis Kelamin"
          class="mb-3"
        />
        <VTextField v-model="form.nuptk" label="NUPTK (opsional)" class="mb-3" />
        <VTextField v-model="form.nip" label="NIP (opsional)" class="mb-3" />
        <VTextField v-model="form.tempat_lahir" label="Tempat Lahir" class="mb-3" />
        <VTextField v-model="form.tanggal_lahir" label="Tanggal Lahir (YYYY-MM-DD)" type="date" class="mb-3" />
        <VTextField
          v-model="form.email"
          label="Email (opsional, otomatis buat akun login password: 12345678)"
          type="email"
        />
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
