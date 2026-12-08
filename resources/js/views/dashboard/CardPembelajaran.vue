<script setup>
const props = defineProps({
  cardTitle: {
    type: String,
    required: false,
  },
  cardSubTitle: {
    type: Boolean,
    default: false,
  },
  cardUrl: {
    type: String,
    required: true,
  },
  showSummary: {
    type: Boolean,
    default: false,
  },
})

const cardTitleAlt = ref(props.cardTitle)
onMounted(async () => {
  await fetchData()
})

const loadingBody = ref(true)
const isDialogVisible = ref(false)
const titleDetilNilai = ref('')
const rombel = ref()
const status_penilaian = ref(false)
const rombel_pilihan = ref()
const pembelajaran = ref([])
const pembelajaran_pilihan = ref([])
const textDialog = ref('')
const isConfirmDialogVisible = ref(false)
const isNotifVisible = ref(false)
const loadingBtn = ref({})
const notif = ref({
  color: '',
  title: '',
  text: '',
})

const totalMapel = computed(() => pembelajaran.value?.length || 0)
const totalPd = computed(() => (pembelajaran.value || []).reduce((sum, item) => sum + Number(item.mata_pelajaran_id === 800001000 ? (item.pd_pkl_count || 0) : (item.pd || 0)), 0))
const totalDinilai = computed(() => (pembelajaran.value || []).reduce((sum, item) => sum + Number(item.mata_pelajaran_id === 800001000 ? (item.pd_pkl_dinilai || 0) : (item.pd_dinilai || 0)), 0))
const progressPct = computed(() => totalPd.value > 0 ? Math.round((totalDinilai.value / totalPd.value) * 100) : 0)

const itemPd = item => Number(item.mata_pelajaran_id === 800001000 ? (item.pd_pkl_count || 0) : (item.pd || 0))
const itemDinilai = item => Number(item.mata_pelajaran_id === 800001000 ? (item.pd_pkl_dinilai || 0) : (item.pd_dinilai || 0))
const itemPct = item => {
  const pd = itemPd(item)
  return pd > 0 ? Math.round((itemDinilai(item) / pd) * 100) : 0
}

const fetchData = async () => {
  try {
    await $api(props.cardUrl, {
      method: 'POST',
      body: {
        guru_id: $user.guru_id,
        periode_aktif: $semester.nama,
        sekolah_id: $user.sekolah_id,
        semester_id: $semester.semester_id,
      },
      onResponse({ response }) {
        const getData = response._data
        rombel.value = getData.rombel
        if (getData.rombel) {
          if (getData.rombel.jenis_rombel == 1)
            cardTitleAlt.value = `Wali Kelas — ${rombel.value.nama}`
          else
            cardTitleAlt.value = `Wali Kelas (Matpel Pilihan) — ${rombel.value.nama}`
        }
        status_penilaian.value = !rombel.value?.kunci_nilai
        rombel_pilihan.value = getData.rombel_pilihan
        pembelajaran.value = getData.pembelajaran || []
        pembelajaran_pilihan.value = getData.pembelajaran_pilihan || []
      },
    })
  } catch (error) {
    console.error(error)
  } finally {
    loadingBody.value = false
  }
}

const induk = ref()
const sub_mapel = ref()
const data_siswa = ref([])
const merdeka = ref(false)
const is_ppa = ref(false)
const itemData = ref({})

const detilPenilaian = async params => {
  loadingBtn.value[params.pembelajaran_id] = true
  await $api('/dashboard/detil-penilaian', {
    method: 'POST',
    body: {
      pembelajaran_id: params.pembelajaran_id,
      rombongan_belajar_id: params.rombongan_belajar_id,
    },
    onResponse({ response }) {
      const getData = response._data
      loadingBtn.value[params.pembelajaran_id] = false
      isDialogVisible.value = true
      itemData.value = getData.pembelajaran
      titleDetilNilai.value = `Detil Penilaian — ${getData.pembelajaran.nama_mata_pelajaran}`
      induk.value = getData.pembelajaran.induk
      sub_mapel.value = getData.pembelajaran.mata_pelajaran_id == 800001000 ? 1 : getData.pembelajaran.tema_count
      data_siswa.value = getData.data_siswa
      merdeka.value = getData.merdeka
      is_ppa.value = getData.is_ppa
    },
  })
}

const pembelajaranId = ref()
const rombonganBelajarId = ref()
const detil = async item => {
  pembelajaranId.value = item.pembelajaran_id
  rombonganBelajarId.value = item.rombongan_belajar_id
  detilPenilaian({
    pembelajaran_id: item.pembelajaran_id,
    rombongan_belajar_id: item.rombongan_belajar_id,
  })
}

const changeStatus = val => {
  textDialog.value = val ? 'Penilaian akan diaktifkan' : 'Penilaian akan dinonaktifkan'
  isConfirmDialogVisible.value = true
}

const confirmDialog = async val => {
  if (!val)
    status_penilaian.value = !status_penilaian.value
  await $api('/dashboard/status-penilaian', {
    method: 'POST',
    body: {
      status: status_penilaian.value,
      rombongan_belajar_id: rombel.value.rombongan_belajar_id,
    },
    onResponse({ response }) {
      isNotifVisible.value = true
      notif.value = response._data
    },
  })
}

const confirmClose = () => {
  isNotifVisible.value = false
  setTimeout(() => {
    notif.value = { color: '', title: '', text: '' }
  }, 300)
  fetchData()
}

const refreshNilai = () => {
  detilPenilaian({
    pembelajaran_id: pembelajaranId.value,
    rombongan_belajar_id: rombonganBelajarId.value,
  })
}
</script>

<template>
  <div>
    <VRow
      v-if="showSummary && !loadingBody"
      class="mb-4"
    >
      <VCol
        cols="12"
        sm="4"
      >
        <VCard class="pa-4">
          <div class="text-caption text-medium-emphasis mb-1">
            Mata Pelajaran Diampu
          </div>
          <div class="text-h4 font-weight-bold">
            {{ totalMapel }}
          </div>
        </VCard>
      </VCol>
      <VCol
        cols="12"
        sm="4"
      >
        <VCard class="pa-4">
          <div class="text-caption text-medium-emphasis mb-1">
            Total Peserta Didik
          </div>
          <div class="text-h4 font-weight-bold">
            {{ totalPd }}
          </div>
        </VCard>
      </VCol>
      <VCol
        cols="12"
        sm="4"
      >
        <VCard class="pa-4">
          <div class="d-flex justify-space-between align-center mb-1">
            <span class="text-caption text-medium-emphasis">Progres Penilaian</span>
            <span class="text-caption font-weight-semibold text-primary">{{ progressPct }}%</span>
          </div>
          <div class="text-h4 font-weight-bold mb-2">
            {{ totalDinilai }} <span class="text-body-2 text-medium-emphasis font-weight-regular">/ {{ totalPd }}</span>
          </div>
          <VProgressLinear
            :model-value="progressPct"
            color="primary"
            height="6"
            rounded
          />
        </VCard>
      </VCol>
    </VRow>

    <VCard
      v-if="loadingBody"
      class="text-center py-12"
    >
      <VProgressCircular
        :size="42"
        indeterminate
        color="primary"
      />
    </VCard>

    <VCard v-else>
      <VCardItem class="py-4">
        <VCardTitle class="text-subtitle-1 font-weight-semibold">
          {{ cardTitleAlt }}
        </VCardTitle>
        <template
          v-if="cardSubTitle"
          #append
        >
          <div class="d-flex align-center gap-3 text-body-2 text-medium-emphasis">
            <span>Status Penilaian:</span>
            <VSwitch
              v-model="status_penilaian"
              :label="status_penilaian ? 'Aktif' : 'Nonaktif'"
              density="compact"
              hide-details
              @update:model-value="changeStatus"
            />
          </div>
        </template>
      </VCardItem>

      <VDivider />

      <VTable class="dashboard-table">
        <thead>
          <tr>
            <th
              class="text-center"
              style="width: 48px;"
            >
              No
            </th>
            <th>Mata Pelajaran</th>
            <th v-if="rombel">
              Guru Mata Pelajaran
            </th>
            <th v-else>
              Rombel &amp; Wali Kelas
            </th>
            <th style="width: 170px;">
              Progres
            </th>
            <th
              class="text-end"
              style="width: 96px;"
            >
              Aksi
            </th>
          </tr>
        </thead>
        <tbody>
          <template v-if="pembelajaran.length">
            <tr
              v-for="(item, index) in pembelajaran"
              :key="item.pembelajaran_id"
              :class="{ 'bg-light-warning': item.induk_pembelajaran_id }"
            >
              <td class="text-center text-medium-emphasis">
                {{ index + 1 }}
              </td>
              <td class="font-weight-medium py-3">
                {{ item.nama_mata_pelajaran }}
              </td>
              <td
                v-if="rombel"
                class="py-3"
              >
                {{ item.guru }}
              </td>
              <td
                v-else
                class="py-3"
              >
                <div class="font-weight-medium">
                  {{ item.rombel }}
                </div>
                <div class="text-caption text-medium-emphasis">
                  Wali: {{ item.wali_kelas }}
                </div>
              </td>
              <td class="text-no-wrap">
                <div class="d-flex align-center gap-2">
                  <VProgressLinear
                    :model-value="itemPct(item)"
                    :color="itemPct(item) === 100 ? 'success' : itemPct(item) > 0 ? 'warning' : 'secondary'"
                    height="6"
                    rounded
                    style="width: 84px;"
                  />
                  <span class="text-body-2">
                    {{ itemDinilai(item) }} / {{ itemPd(item) }}
                  </span>
                </div>
              </td>
              <td class="text-end text-no-wrap">
                <VBtn
                  size="small"
                  variant="tonal"
                  color="primary"
                  :loading="loadingBtn[item.pembelajaran_id]"
                  :disabled="loadingBtn[item.pembelajaran_id]"
                  @click="detil(item)"
                >
                  Detil
                </VBtn>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr>
              <td
                colspan="5"
                class="text-center py-8 text-medium-emphasis"
              >
                Belum ada mata pelajaran yang diampu pada semester ini.
              </td>
            </tr>
          </template>
        </tbody>
      </VTable>
    </VCard>

    <DetilNilaiDialog
      v-model:isDialogVisible="isDialogVisible"
      :item-data="itemData"
      :title-detil-nilai="titleDetilNilai"
      :merdeka="merdeka"
      :is-ppa="is_ppa"
      :data-siswa="data_siswa"
      :sub-mapel="sub_mapel"
      @refresh="refreshNilai"
    />
    <ConfirmDialog
      v-model:isDialogVisible="isConfirmDialogVisible"
      v-model:isNotifVisible="isNotifVisible"
      confirmation-question="Apakah Anda yakin?"
      :confirmation-text="textDialog"
      :confirm-color="notif.color"
      :confirm-title="notif.title"
      :confirm-msg="notif.text"
      @confirm="confirmDialog"
      @close="confirmClose"
    />
  </div>
</template>

<style lang="scss">
.scrollable-dialog {
  overflow: visible !important;
}
</style>
