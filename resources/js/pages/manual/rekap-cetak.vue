<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'Administrator',
    title: 'Pusat Cetak & Rekap Nilai',
  },
})

const loading = ref(false)
const items = ref([])
const rombels = ref([])
const sekolahId = ref('')
const semesterId = ref('')

const filterJurusan = ref(null)
const filterTingkat = ref(null)
const filterRombel = ref(null)
const search = ref('')

const fetchData = async () => {
  loading.value = true
  try {
    const res = await $api('/manual/rekap-cetak')
    items.value = res.items || []
    rombels.value = res.rombels || []
    sekolahId.value = res.sekolah_id || ''
    semesterId.value = res.semester_id || ''
  } finally {
    loading.value = false
  }
}

const jurusanOptions = computed(() => {
  const set = new Set(rombels.value.map(r => r.jurusan).filter(Boolean))
  return Array.from(set).sort()
})

const tingkatOptions = computed(() => {
  const set = new Set(rombels.value.map(r => r.tingkat).filter(Boolean))
  return Array.from(set).sort((a, b) => a - b)
})

const rombelOptions = computed(() => {
  return rombels.value.filter(r => {
    if (filterJurusan.value && r.jurusan !== filterJurusan.value) return false
    if (filterTingkat.value && r.tingkat !== filterTingkat.value) return false
    return true
  })
})

const filteredItems = computed(() => {
  const q = search.value.trim().toLowerCase()
  return items.value.filter(row => {
    if (filterJurusan.value && row.jurusan !== filterJurusan.value) return false
    if (filterTingkat.value && row.tingkat !== filterTingkat.value) return false
    if (filterRombel.value && row.rombongan_belajar_id !== filterRombel.value) return false
    if (q) {
      const hay = `${row.nama} ${row.no_induk || ''} ${row.nisn || ''} ${row.nama_rombel || ''}`.toLowerCase()
      if (!hay.includes(q)) return false
    }
    return true
  })
})

const totalSiswa = computed(() => filteredItems.value.length)
const siswaTuntas = computed(() => filteredItems.value.filter(r => r.total_mapel > 0 && r.mapel_dinilai >= r.total_mapel).length)
const rataRataSekolah = computed(() => {
  const scored = filteredItems.value.filter(r => r.rata_rata !== null)
  if (!scored.length) return '-'
  const avg = scored.reduce((acc, r) => acc + Number(r.rata_rata), 0) / scored.length
  return avg.toFixed(1)
})

const pctRow = row => row.total_mapel > 0 ? Math.min(100, Math.round((row.mapel_dinilai / row.total_mapel) * 100)) : 0

const urlRaporModern = row => `/cetak/rapor-modern/${row.anggota_rombel_id}/${sekolahId.value}/${semesterId.value}`
const urlNilaiAkhir = row => `/cetak/rapor-nilai-akhir/${row.anggota_rombel_id}/${sekolahId.value}/${semesterId.value}`
const urlCover = row => `/cetak/rapor-cover/${row.peserta_didik_id}/${sekolahId.value}/${semesterId.value}`
const urlPelengkap = row => `/cetak/rapor-pelengkap/${row.peserta_didik_id}/${sekolahId.value}/${semesterId.value}`

const exportCsv = () => {
  const header = ['No', 'Nama Siswa', 'NIS', 'NISN', 'Rombel', 'Tingkat', 'Jurusan', 'Mapel Dinilai', 'Total Mapel', 'Rata-Rata']
  const rows = filteredItems.value.map((r, i) => [
    i + 1,
    `"${(r.nama || '').replace(/"/g, '""')}"`,
    `"${r.no_induk || ''}"`,
    `"${r.nisn || ''}"`,
    `"${r.nama_rombel || ''}"`,
    r.tingkat || '',
    `"${r.jurusan || ''}"`,
    r.mapel_dinilai,
    r.total_mapel,
    r.rata_rata ?? '',
  ].join(','))
  const csv = [header.join(','), ...rows].join('\n')
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const link = document.createElement('a')
  link.href = URL.createObjectURL(blob)
  link.download = `rekap-nilai-${semesterId.value || 'semester'}.csv`
  link.click()
}

const resetFilters = () => {
  filterJurusan.value = null
  filterTingkat.value = null
  filterRombel.value = null
  search.value = ''
}

onMounted(fetchData)
</script>

<template>
  <div class="d-flex flex-column gap-6">
    <div class="d-flex flex-wrap align-center justify-space-between gap-4">
      <div>
        <h2 class="text-h5 font-weight-semibold mb-1">
          Pusat Cetak Rapor &amp; Rekap Nilai
        </h2>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Pantau kelengkapan nilai dan cetak rapor PDF lintas kelas &amp; jurusan.
        </p>
      </div>
      <div class="d-flex gap-2">
        <VBtn
          variant="tonal"
          color="secondary"
          :loading="loading"
          @click="fetchData"
        >
          Muat Ulang
        </VBtn>
        <VBtn
          color="primary"
          :disabled="!filteredItems.length"
          @click="exportCsv"
        >
          Ekspor Rekap CSV
        </VBtn>
      </div>
    </div>

    <VRow>
      <VCol
        cols="12"
        sm="4"
      >
        <VCard class="pa-4">
          <div class="text-caption text-medium-emphasis mb-1">
            Total Siswa (Terfilter)
          </div>
          <div class="text-h4 font-weight-bold">
            {{ totalSiswa }}
          </div>
        </VCard>
      </VCol>
      <VCol
        cols="12"
        sm="4"
      >
        <VCard class="pa-4">
          <div class="text-caption text-medium-emphasis mb-1">
            Nilai Lengkap (100% Mapel)
          </div>
          <div class="text-h4 font-weight-bold">
            {{ siswaTuntas }} <span class="text-body-2 text-medium-emphasis font-weight-regular">/ {{ totalSiswa }}</span>
          </div>
        </VCard>
      </VCol>
      <VCol
        cols="12"
        sm="4"
      >
        <VCard class="pa-4">
          <div class="text-caption text-medium-emphasis mb-1">
            Rata-Rata Nilai Akhir
          </div>
          <div class="text-h4 font-weight-bold text-primary">
            {{ rataRataSekolah }}
          </div>
        </VCard>
      </VCol>
    </VRow>

    <VCard class="pa-4">
      <VRow dense>
        <VCol
          cols="12"
          md="3"
        >
          <VSelect
            v-model="filterJurusan"
            :items="jurusanOptions"
            label="Filter Jurusan"
            clearable
            density="compact"
            hide-details
            @update:model-value="filterRombel = null"
          />
        </VCol>
        <VCol
          cols="12"
          md="2"
        >
          <VSelect
            v-model="filterTingkat"
            :items="tingkatOptions"
            label="Tingkat"
            clearable
            density="compact"
            hide-details
            @update:model-value="filterRombel = null"
          />
        </VCol>
        <VCol
          cols="12"
          md="3"
        >
          <VSelect
            v-model="filterRombel"
            :items="rombelOptions"
            item-title="nama"
            item-value="rombongan_belajar_id"
            label="Rombongan Belajar"
            clearable
            density="compact"
            hide-details
          />
        </VCol>
        <VCol
          cols="12"
          md="3"
        >
          <VTextField
            v-model="search"
            label="Cari nama / NIS..."
            clearable
            density="compact"
            hide-details
          />
        </VCol>
        <VCol
          cols="12"
          md="1"
          class="d-flex align-center"
        >
          <VBtn
            variant="text"
            size="small"
            block
            @click="resetFilters"
          >
            Reset
          </VBtn>
        </VCol>
      </VRow>
    </VCard>

    <VCard :loading="loading">
      <VTable>
        <thead>
          <tr>
            <th
              class="text-center"
              style="width: 48px;"
            >
              No
            </th>
            <th>Siswa</th>
            <th>Rombel &amp; Jurusan</th>
            <th style="width: 165px;">
              Kelengkapan
            </th>
            <th
              class="text-center"
              style="width: 90px;"
            >
              Rata-Rata
            </th>
            <th
              class="text-end"
              style="width: 230px;"
            >
              Cetak Rapor PDF
            </th>
          </tr>
        </thead>
        <tbody>
          <template v-if="filteredItems.length">
            <tr
              v-for="(row, idx) in filteredItems"
              :key="row.anggota_rombel_id"
            >
              <td class="text-center text-medium-emphasis">
                {{ idx + 1 }}
              </td>
              <td class="py-3">
                <div class="font-weight-medium">
                  {{ row.nama }}
                </div>
                <div class="text-caption text-medium-emphasis">
                  NIS: {{ row.no_induk || '-' }} <span v-if="row.nisn">· NISN: {{ row.nisn }}</span>
                </div>
              </td>
              <td class="py-3">
                <div class="font-weight-medium">
                  {{ row.nama_rombel }}
                </div>
                <div class="text-caption text-medium-emphasis">
                  {{ row.jurusan }}
                </div>
              </td>
              <td class="text-no-wrap">
                <div class="d-flex align-center gap-2">
                  <VProgressLinear
                    :model-value="pctRow(row)"
                    :color="pctRow(row) === 100 ? 'success' : pctRow(row) > 0 ? 'warning' : 'secondary'"
                    height="6"
                    rounded
                    style="width: 72px;"
                  />
                  <span class="text-body-2">{{ row.mapel_dinilai }} / {{ row.total_mapel }}</span>
                </div>
              </td>
              <td class="text-center font-weight-semibold">
                {{ row.rata_rata !== null ? row.rata_rata : '-' }}
              </td>
              <td class="text-end text-no-wrap">
                <div class="d-inline-flex gap-1">
                  <VBtn
                    size="small"
                    color="primary"
                    :href="urlRaporModern(row)"
                    target="_blank"
                  >
                    Report
                  </VBtn>
                  <VBtn
                    size="small"
                    color="secondary"
                    variant="tonal"
                    :href="urlNilaiAkhir(row)"
                    target="_blank"
                  >
                    Resmi
                  </VBtn>
                  <VBtn
                    size="small"
                    color="secondary"
                    variant="text"
                    :href="urlCover(row)"
                    target="_blank"
                  >
                    Cover
                  </VBtn>
                </div>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr>
              <td
                colspan="6"
                class="text-center py-8 text-medium-emphasis"
              >
                Tidak ada data siswa yang cocok dengan filter.
              </td>
            </tr>
          </template>
        </tbody>
      </VTable>
    </VCard>
  </div>
</template>
