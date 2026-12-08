<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Profil Sekolah (Manual)',
  },
})

const loading = ref(false)
const saving = ref(false)
const savedMsg = ref('')
const gurus = ref([])

const form = ref({
  nama: '',
  npsn: '',
  nss: '',
  alamat: '',
  desa_kelurahan: '',
  kecamatan: '',
  kabupaten: '',
  provinsi: '',
  kode_pos: '',
  no_telp: '',
  email: '',
  website: '',
  guru_id: null,
})

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/sekolah')
    if (res.item)
      form.value = { ...form.value, ...res.item }
    gurus.value = res.gurus || []
  } finally {
    loading.value = false
  }
}

const save = async () => {
  saving.value = true
  savedMsg.value = ''
  try {
    await $api('/manual/sekolah', {
      method: 'PUT',
      body: form.value,
    })
    savedMsg.value = 'Profil sekolah berhasil disimpan!'
  } finally {
    saving.value = false
  }
}

onMounted(fetchData)
</script>

<template>
  <VCard :loading="loading">
    <VCardItem>
      <VCardTitle>Profil Sekolah (Input Manual)</VCardTitle>
    </VCardItem>
    <VCardText>
      <VAlert v-if="savedMsg" type="success" class="mb-4" closable>
        {{ savedMsg }}
      </VAlert>
      <VRow>
        <VCol cols="12" md="6">
          <VTextField v-model="form.nama" label="Nama Sekolah" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.npsn" label="NPSN" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.nss" label="NSS" />
        </VCol>
        <VCol cols="12">
          <VTextField v-model="form.alamat" label="Alamat Jalan" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.desa_kelurahan" label="Desa / Kelurahan" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.kecamatan" label="Kecamatan" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.kabupaten" label="Kabupaten / Kota" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.provinsi" label="Provinsi" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.kode_pos" label="Kode Pos" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.no_telp" label="No. Telepon" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.email" label="Email Sekolah" />
        </VCol>
        <VCol cols="12" md="3">
          <VTextField v-model="form.website" label="Website" />
        </VCol>
        <VCol cols="12" md="6">
          <VAutocomplete
            v-model="form.guru_id"
            :items="gurus"
            item-title="nama"
            item-value="guru_id"
            label="Kepala Sekolah (untuk Tanda Tangan Rapor)"
            clearable
          />
        </VCol>
      </VRow>
      <div class="mt-4 d-flex justify-end">
        <VBtn color="primary" :loading="saving" @click="save">
          Simpan Profil Sekolah
        </VBtn>
      </div>
    </VCardText>
  </VCard>
</template>
