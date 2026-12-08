<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Rombongan Belajar (Manual)',
  },
})

const items = ref([])
const gurus = ref([])
const jurusans = ref([])
const kurikulums = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const isEdit = ref(false)
const editId = ref(null)

const form = ref({
  nama: '',
  tingkat: 10,
  guru_id: null,
  jurusan_sp_id: null,
  kurikulum_id: null,
})

const headers = [
  { title: 'Nama Rombel', key: 'nama' },
  { title: 'Tingkat', key: 'tingkat' },
  { title: 'Jurusan', key: 'jurusan' },
  { title: 'Wali Kelas', key: 'wali_kelas' },
  { title: 'Kurikulum', key: 'kurikulum' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/rombel')
    items.value = res.items || []
    gurus.value = res.gurus || []
    jurusans.value = res.jurusans || []
    kurikulums.value = res.kurikulums || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  form.value = {
    nama: '',
    tingkat: 10,
    guru_id: null,
    jurusan_sp_id: null,
    kurikulum_id: kurikulums.value[0]?.kurikulum_id || null,
  }
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.rombongan_belajar_id
  form.value = {
    nama: item.nama || '',
    tingkat: item.tingkat || 10,
    guru_id: item.guru_id,
    jurusan_sp_id: item.jurusan_sp_id,
    kurikulum_id: item.kurikulum_id,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.nama || !form.value.guru_id || !form.value.kurikulum_id)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/rombel/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/rombel', {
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
  if (!confirm(`Hapus rombel "${item.nama}"?`))
    return
  await $api(`/manual/rombel/${item.rombongan_belajar_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>Rombongan Belajar (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah Rombel
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada rombongan belajar. Klik Tambah Rombel untuk memulai."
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
      <VCardTitle>{{ isEdit ? 'Edit Rombongan Belajar' : 'Tambah Rombongan Belajar' }}</VCardTitle>
      <VCardText>
        <VTextField v-model="form.nama" label="Nama Rombel (contoh: X TKJ 1)" class="mb-3" />
        <VSelect
          v-model="form.tingkat"
          :items="[10, 11, 12, 13]"
          label="Tingkat Kelas"
          class="mb-3"
        />
        <VAutocomplete
          v-model="form.jurusan_sp_id"
          :items="jurusans"
          item-title="nama_jurusan_sp"
          item-value="jurusan_sp_id"
          label="Jurusan Sekolah"
          clearable
          class="mb-3"
        />
        <VAutocomplete
          v-model="form.guru_id"
          :items="gurus"
          item-title="nama"
          item-value="guru_id"
          label="Wali Kelas"
          class="mb-3"
        />
        <VAutocomplete
          v-model="form.kurikulum_id"
          :items="kurikulums"
          item-title="nama_kurikulum"
          item-value="kurikulum_id"
          label="Kurikulum"
        />
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
