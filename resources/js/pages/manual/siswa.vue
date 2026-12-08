<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Peserta Didik (Manual)',
  },
})

const items = ref([])
const rombels = ref([])
const agamas = ref([])
const pekerjaans = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const isEdit = ref(false)
const editId = ref(null)
const tab = ref('utama')

const emptyForm = () => ({
  nama: '',
  no_induk: '',
  nisn: '',
  jenis_kelamin: 'L',
  tempat_lahir: '',
  tanggal_lahir: '2008-01-01',
  agama_id: 1,
  status: 'Anak Kandung',
  anak_ke: 1,
  alamat: '',
  rt: '',
  rw: '',
  desa_kelurahan: '',
  kecamatan: '',
  kode_pos: '',
  no_telp: '',
  sekolah_asal: '',
  diterima_kelas: 'X',
  diterima: '',
  nama_ayah: '',
  nama_ibu: '',
  kerja_ayah: null,
  kerja_ibu: null,
  nama_wali: '',
  alamat_wali: '',
  telp_wali: '',
  kerja_wali: null,
  rombongan_belajar_id: null,
})

const form = ref(emptyForm())

const headers = [
  { title: 'Nama Siswa', key: 'nama' },
  { title: 'NIS', key: 'no_induk' },
  { title: 'NISN', key: 'nisn' },
  { title: 'L/P', key: 'jenis_kelamin' },
  { title: 'Rombel', key: 'nama_rombel' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'end' },
]

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/siswa')
    items.value = res.items || []
    rombels.value = res.rombels || []
    agamas.value = res.agamas || []
    pekerjaans.value = res.pekerjaans || []
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  isEdit.value = false
  editId.value = null
  tab.value = 'utama'
  form.value = emptyForm()
  dialog.value = true
}

const openEdit = item => {
  isEdit.value = true
  editId.value = item.peserta_didik_id
  tab.value = 'utama'
  form.value = {
    ...emptyForm(),
    ...item,
    tanggal_lahir: item.tanggal_lahir || '2008-01-01',
    agama_id: item.agama_id || 1,
    status: item.status || 'Anak Kandung',
    anak_ke: item.anak_ke || 1,
  }
  dialog.value = true
}

const save = async () => {
  if (!form.value.nama || !form.value.no_induk)
    return
  saving.value = true
  try {
    if (isEdit.value) {
      await $api(`/manual/siswa/${editId.value}`, {
        method: 'PUT',
        body: form.value,
      })
    } else {
      await $api('/manual/siswa', {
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
  if (!confirm(`Hapus siswa "${item.nama}"?`))
    return
  await $api(`/manual/siswa/${item.peserta_didik_id}`, { method: 'DELETE' })
  await fetchData()
}

onMounted(fetchData)
</script>

<template>
  <VCard>
    <VCardItem class="d-flex justify-space-between align-center">
      <VCardTitle>Peserta Didik (Input Manual)</VCardTitle>
      <template #append>
        <VBtn color="primary" @click="openAdd">
          Tambah Siswa
        </VBtn>
      </template>
    </VCardItem>

    <VDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      no-data-text="Belum ada peserta didik. Klik Tambah Siswa untuk memulai."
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

  <VDialog v-model="dialog" max-width="760">
    <VCard>
      <VCardTitle>{{ isEdit ? 'Edit Peserta Didik' : 'Tambah Peserta Didik' }}</VCardTitle>
      <VTabs v-model="tab" class="px-4">
        <VTab value="utama">Data Utama</VTab>
        <VTab value="alamat">Alamat &amp; Sekolah Asal</VTab>
        <VTab value="ortu">Orang Tua &amp; Wali</VTab>
      </VTabs>
      <VDivider />
      <VCardText>
        <VWindow v-model="tab">
          <VWindowItem value="utama">
            <VRow dense class="pt-2">
              <VCol cols="12" md="6">
                <VTextField v-model="form.nama" label="Nama Lengkap Siswa" />
              </VCol>
              <VCol cols="12" md="3">
                <VTextField v-model="form.no_induk" label="NIS / No. Induk" />
              </VCol>
              <VCol cols="12" md="3">
                <VTextField v-model="form.nisn" label="NISN" />
              </VCol>
              <VCol cols="12" md="4">
                <VSelect
                  v-model="form.jenis_kelamin"
                  :items="[{ title: 'Laki-laki', value: 'L' }, { title: 'Perempuan', value: 'P' }]"
                  label="Jenis Kelamin"
                />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.tempat_lahir" label="Tempat Lahir" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.tanggal_lahir" label="Tanggal Lahir" type="date" />
              </VCol>
              <VCol cols="12" md="4">
                <VSelect
                  v-model="form.agama_id"
                  :items="agamas"
                  item-title="nama"
                  item-value="agama_id"
                  label="Agama"
                />
              </VCol>
              <VCol cols="12" md="5">
                <VTextField v-model="form.status" label="Status dalam Keluarga" />
              </VCol>
              <VCol cols="12" md="3">
                <VTextField v-model.number="form.anak_ke" label="Anak ke-" type="number" />
              </VCol>
              <VCol cols="12">
                <VAutocomplete
                  v-model="form.rombongan_belajar_id"
                  :items="rombels"
                  item-title="nama"
                  item-value="rombongan_belajar_id"
                  label="Rombongan Belajar"
                  clearable
                />
              </VCol>
            </VRow>
          </VWindowItem>

          <VWindowItem value="alamat">
            <VRow dense class="pt-2">
              <VCol cols="12" md="8">
                <VTextField v-model="form.alamat" label="Alamat Jalan" />
              </VCol>
              <VCol cols="6" md="2">
                <VTextField v-model="form.rt" label="RT" />
              </VCol>
              <VCol cols="6" md="2">
                <VTextField v-model="form.rw" label="RW" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.desa_kelurahan" label="Desa / Kelurahan" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.kecamatan" label="Kecamatan" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.kode_pos" label="Kode Pos" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.no_telp" label="Nomor Telepon / HP" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.sekolah_asal" label="Sekolah Asal (SMP/MTs)" />
              </VCol>
              <VCol cols="6" md="2">
                <VTextField v-model="form.diterima_kelas" label="Diterima Kls" />
              </VCol>
              <VCol cols="6" md="2">
                <VTextField v-model="form.diterima" label="Tgl Diterima" type="date" />
              </VCol>
            </VRow>
          </VWindowItem>

          <VWindowItem value="ortu">
            <VRow dense class="pt-2">
              <VCol cols="12" md="6">
                <VTextField v-model="form.nama_ayah" label="Nama Ayah" />
              </VCol>
              <VCol cols="12" md="6">
                <VAutocomplete
                  v-model="form.kerja_ayah"
                  :items="pekerjaans"
                  item-title="nama"
                  item-value="pekerjaan_id"
                  label="Pekerjaan Ayah"
                  clearable
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField v-model="form.nama_ibu" label="Nama Ibu" />
              </VCol>
              <VCol cols="12" md="6">
                <VAutocomplete
                  v-model="form.kerja_ibu"
                  :items="pekerjaans"
                  item-title="nama"
                  item-value="pekerjaan_id"
                  label="Pekerjaan Ibu"
                  clearable
                />
              </VCol>
              <VCol cols="12">
                <VDivider class="my-2" />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField v-model="form.nama_wali" label="Nama Wali (opsional)" />
              </VCol>
              <VCol cols="12" md="6">
                <VAutocomplete
                  v-model="form.kerja_wali"
                  :items="pekerjaans"
                  item-title="nama"
                  item-value="pekerjaan_id"
                  label="Pekerjaan Wali"
                  clearable
                />
              </VCol>
              <VCol cols="12" md="8">
                <VTextField v-model="form.alamat_wali" label="Alamat Wali" />
              </VCol>
              <VCol cols="12" md="4">
                <VTextField v-model="form.telp_wali" label="Telepon Wali" />
              </VCol>
            </VRow>
          </VWindowItem>
        </VWindow>
      </VCardText>
      <VCardActions class="justify-end">
        <VBtn variant="text" @click="dialog = false">Batal</VBtn>
        <VBtn color="primary" :loading="saving" @click="save">Simpan</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
