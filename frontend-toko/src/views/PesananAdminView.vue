<script setup>
import { ref, computed, onMounted } from 'vue'
import AdminLayout from '../component/AdminLayout.vue'
import api from '../utils/api'

const pesanans = ref([])
const pelanggans = ref([])
const produks = ref([])
const loading = ref(true)
const showForm = ref(false)
const isEdit = ref(false)
const selectedPesanan = ref(null)
const searchQuery = ref('')
const statusFilter = ref('semua')
const statuses = [
  { value: 'menunggu', label: 'Menunggu' },
  { value: 'diproses', label: 'Diproses' },
  { value: 'selesai', label: 'Selesai' },
  { value: 'dibatalkan', label: 'Dibatalkan' },
]
const form = ref({
  id: null,
  id_pelanggan: '',
  tanggal: new Date().toISOString().slice(0, 10),
  status: 'menunggu',
  items: [{ id_produk: '', jumlah: 1 }],
})

const errorMessage = (error, fallback) => error.response?.data?.message || fallback

const totalBarang = (pesanan) => pesanan.produk.reduce(
  (total, produk) => total + Number(produk.pivot.jumlah), 0
)

const totalHarga = (pesanan) => pesanan.produk.reduce(
  (total, produk) => total + (Number(produk.harga_barang) * Number(produk.pivot.jumlah)), 0
)

const filteredPesanans = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()
  return pesanans.value.filter((pesanan) => {
    const matchesStatus = statusFilter.value === 'semua' || (pesanan.status || 'menunggu') === statusFilter.value
    const matchesQuery = !query
      || pesanan.pelanggan?.nama_pelanggan?.toLowerCase().includes(query)
      || pesanan.produk.some((produk) => produk.nama_barang.toLowerCase().includes(query))
    return matchesStatus && matchesQuery
  })
})

const summary = computed(() => ({
  total: pesanans.value.length,
  menunggu: pesanans.value.filter((pesanan) => (pesanan.status || 'menunggu') === 'menunggu').length,
  selesai: pesanans.value.filter((pesanan) => pesanan.status === 'selesai').length,
  omzet: pesanans.value
    .filter((pesanan) => pesanan.status !== 'dibatalkan')
    .reduce((total, pesanan) => total + totalHarga(pesanan), 0),
}))

const fetchData = async () => {
  loading.value = true
  try {
    const [pesananResponse, pelangganResponse, produkResponse] = await Promise.all([
      api.get('/pesanan'),
      api.get('/pelanggan'),
      api.get('/produk'),
    ])
    pesanans.value = pesananResponse.data.data
    pelanggans.value = pelangganResponse.data.data
    produks.value = produkResponse.data.data
  } catch (error) {
    alert(errorMessage(error, 'Gagal mengambil data pesanan'))
  } finally {
    loading.value = false
  }
}

const emptyItem = () => ({ id_produk: '', jumlah: 1 })

const openAddForm = () => {
  isEdit.value = false
  form.value = {
    id: null,
    id_pelanggan: pelanggans.value[0]?.id || '',
    tanggal: new Date().toISOString().slice(0, 10),
    status: 'menunggu',
    items: [emptyItem()],
  }
  showForm.value = true
}

const openEditForm = (pesanan) => {
  isEdit.value = true
  form.value = {
    id: pesanan.id,
    id_pelanggan: pesanan.id_pelanggan,
    tanggal: pesanan.tanggal,
    status: pesanan.status || 'menunggu',
    items: pesanan.produk.length
      ? pesanan.produk.map((produk) => ({
          id_produk: produk.id,
          jumlah: produk.pivot.jumlah,
        }))
      : [emptyItem()],
  }
  showForm.value = true
}

const openDetail = (pesanan) => {
  selectedPesanan.value = pesanan
}

const closeDetail = () => {
  selectedPesanan.value = null
}

const addItem = () => form.value.items.push(emptyItem())

const availableProduks = (index) => {
  const selectedProductIds = form.value.items
    .filter((_, itemIndex) => itemIndex !== index)
    .map((item) => item.id_produk)

  return produks.value.filter((produk) => !selectedProductIds.includes(produk.id))
}

const canAddItem = computed(() => form.value.items.length < produks.value.length)

const removeItem = (index) => {
  if (form.value.items.length > 1) form.value.items.splice(index, 1)
}

const savePesanan = async () => {
  try {
    const payload = {
      id_pelanggan: form.value.id_pelanggan,
      tanggal: form.value.tanggal,
      status: form.value.status,
      items: form.value.items,
    }
    if (isEdit.value) {
      await api.put(`/pesanan/${form.value.id}`, payload)
    } else {
      await api.post('/pesanan', payload)
    }
    showForm.value = false
    await fetchData()
  } catch (error) {
    alert(errorMessage(error, 'Gagal menyimpan pesanan'))
  }
}

const hapusPesanan = async (id) => {
  if (!confirm('Yakin ingin menghapus pesanan ini?')) return

  try {
    await api.delete(`/pesanan/${id}`)
    await fetchData()
  } catch (error) {
    alert(errorMessage(error, 'Gagal menghapus pesanan'))
  }
}

const formatDate = (date) => new Date(`${date}T00:00:00`).toLocaleDateString('id-ID')
const formatCurrency = (amount) => new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
}).format(amount)

onMounted(fetchData)
</script>

<template>
  <AdminLayout>
    <div class="fade-in">
      <div class="d-flex justify-between align-center" style="margin-bottom: 1.5rem;">
        <h2>Manajemen Pesanan</h2>
        <button v-if="!showForm" @click="openAddForm" class="btn btn-primary">+ Tambah Pesanan</button>
      </div>

      <div class="order-summary-grid">
        <div class="glass-card summary-card">
          <span class="summary-label">Total Pesanan</span>
          <strong>{{ summary.total }}</strong>
        </div>
        <div class="glass-card summary-card">
          <span class="summary-label">Menunggu</span>
          <strong>{{ summary.menunggu }}</strong>
        </div>
        <div class="glass-card summary-card">
          <span class="summary-label">Selesai</span>
          <strong>{{ summary.selesai }}</strong>
        </div>
        <div class="glass-card summary-card">
          <span class="summary-label">Omzet</span>
          <strong>{{ formatCurrency(summary.omzet) }}</strong>
        </div>
      </div>

      <div v-if="showForm" class="glass-card" style="margin-bottom: 2rem;">
        <h3>{{ isEdit ? 'Edit Pesanan' : 'Tambah Pesanan' }}</h3>
        <form @submit.prevent="savePesanan" style="margin-top: 1.5rem;">
          <div class="d-flex gap-3">
            <div class="form-group" style="flex: 1;">
              <label class="form-label">Pelanggan</label>
              <select v-model="form.id_pelanggan" class="form-control" required>
                <option disabled value="">Pilih pelanggan</option>
                <option v-for="pelanggan in pelanggans" :key="pelanggan.id" :value="pelanggan.id">
                  {{ pelanggan.nama_pelanggan }}
                </option>
              </select>
            </div>
            <div class="form-group" style="flex: 1;">
              <label class="form-label">Tanggal</label>
              <input v-model="form.tanggal" type="date" class="form-control" required>
            </div>
            <div class="form-group" style="flex: 1;">
              <label class="form-label">Status</label>
              <select v-model="form.status" class="form-control" required>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
              </select>
            </div>
          </div>

          <label class="form-label">Produk</label>
          <div v-for="(item, index) in form.items" :key="index" class="d-flex gap-2" style="margin-bottom: 0.75rem;">
            <select v-model="item.id_produk" class="form-control" required style="flex: 1;">
              <option disabled value="">Pilih produk</option>
              <option v-for="produk in availableProduks(index)" :key="produk.id" :value="produk.id">
                {{ produk.nama_barang }}
              </option>
            </select>
            <input v-model.number="item.jumlah" type="number" min="1" class="form-control" style="width: 100px;" required>
            <button type="button" @click="removeItem(index)" class="btn btn-danger" title="Hapus item">X</button>
          </div>

          <div class="d-flex gap-2" style="margin-top: 1rem;">
            <button type="button" @click="addItem" class="btn btn-secondary" :disabled="!canAddItem">+ Produk</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" @click="showForm = false" class="btn btn-secondary">Batal</button>
          </div>
        </form>
      </div>

      <div class="order-toolbar">
        <input v-model="searchQuery" class="form-control" type="search" placeholder="Cari pelanggan atau produk...">
        <select v-model="statusFilter" class="form-control">
          <option value="semua">Semua status</option>
          <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
        </select>
      </div>

      <div class="glass-card table-responsive order-table-wrapper">
        <div v-if="loading" class="text-center text-muted" style="padding: 2rem;">Memuat data...</div>
        <table v-else class="order-table">
          <colgroup>
            <col class="order-number-column">
            <col class="order-date-column">
            <col class="order-customer-column">
            <col>
            <col class="order-total-column">
            <col class="order-price-column">
            <col class="order-status-column">
            <col class="order-actions-column">
          </colgroup>
          <thead>
            <tr>
              <th style="width: 80px;">No.</th>
              <th>Tanggal</th>
              <th>Pelanggan</th>
              <th>Produk</th>
              <th class="text-center">Total Barang</th>
              <th class="text-right">Total Harga</th>
              <th>Status</th>
              <th class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(pesanan, index) in filteredPesanans" :key="pesanan.id">
              <td>{{ index + 1 }}</td>
              <td>{{ formatDate(pesanan.tanggal) }}</td>
              <td><strong>{{ pesanan.pelanggan?.nama_pelanggan || '-' }}</strong></td>
              <td>
                <div v-for="produk in pesanan.produk" :key="produk.id">
                  {{ produk.nama_barang }}
                </div>
              </td>
              <td class="text-center total-value">{{ totalBarang(pesanan) }}</td>
              <td class="text-right total-value">{{ formatCurrency(totalHarga(pesanan)) }}</td>
              <td><span class="status-badge" :class="`status-${pesanan.status || 'menunggu'}`">{{ statuses.find((status) => status.value === (pesanan.status || 'menunggu'))?.label }}</span></td>
              <td class="text-right">
                <div class="d-flex gap-2 action-buttons">
                  <button @click="openDetail(pesanan)" class="btn btn-secondary action-button">Detail</button>
                  <button @click="openEditForm(pesanan)" class="btn btn-secondary action-button">Edit</button>
                  <button @click="hapusPesanan(pesanan.id)" class="btn btn-danger action-button">Hapus</button>
                </div>
              </td>
            </tr>
            <tr v-if="filteredPesanans.length === 0">
              <td colspan="8" class="text-center text-muted" style="padding: 2rem;">Tidak ada pesanan yang sesuai.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="selectedPesanan" class="detail-backdrop" @click.self="closeDetail">
        <div class="glass-card detail-modal" role="dialog" aria-modal="true" aria-labelledby="detail-title">
          <div class="d-flex justify-between align-center detail-header">
            <h3 id="detail-title">Detail Pesanan #{{ selectedPesanan.id }}</h3>
            <button type="button" class="btn btn-secondary detail-close" @click="closeDetail" aria-label="Tutup detail">X</button>
          </div>

          <div class="detail-meta">
            <div><span class="detail-label">Pelanggan</span><strong>{{ selectedPesanan.pelanggan?.nama_pelanggan || '-' }}</strong></div>
            <div><span class="detail-label">Tanggal</span><strong>{{ formatDate(selectedPesanan.tanggal) }}</strong></div>
            <div><span class="detail-label">Status</span><span class="status-badge" :class="`status-${selectedPesanan.status || 'menunggu'}`">{{ statuses.find((status) => status.value === (selectedPesanan.status || 'menunggu'))?.label }}</span></div>
          </div>

          <div class="table-responsive">
            <table class="detail-table">
              <thead>
                <tr><th>Produk</th><th class="text-center">Jumlah</th><th class="text-right">Subtotal</th></tr>
              </thead>
              <tbody>
                <tr v-for="produk in selectedPesanan.produk" :key="produk.id">
                  <td>{{ produk.nama_barang }}</td>
                  <td class="text-center">{{ produk.pivot.jumlah }}</td>
                  <td class="text-right">{{ formatCurrency(Number(produk.harga_barang) * Number(produk.pivot.jumlah)) }}</td>
                </tr>
              </tbody>
              <tfoot>
                <tr><th>Total</th><th class="text-center">{{ totalBarang(selectedPesanan) }}</th><th class="text-right">{{ formatCurrency(totalHarga(selectedPesanan)) }}</th></tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
.order-table {
  table-layout: fixed;
  min-width: 1000px;
}

.order-number-column {
  width: 6%;
}

.order-date-column {
  width: 11%;
}

.order-customer-column {
  width: 14%;
}

.order-total-column {
  width: 8%;
}

.order-price-column {
  width: 15%;
}

.order-status-column {
  width: 10%;
}

.order-actions-column {
  width: 20%;
}

.order-table th,
.order-table td {
  vertical-align: middle;
}

.order-table td:nth-child(4) {
  overflow-wrap: normal;
  word-break: normal;
}

.order-table td:nth-child(4) div {
  white-space: normal;
}

.text-center {
  text-align: center;
}

.text-right {
  text-align: right;
}

.total-value {
  font-weight: 600;
}

.action-buttons {
  justify-content: flex-end;
  flex-wrap: nowrap;
  width: 100%;
}

.action-button {
  flex: 1 1 0;
  min-width: 0;
  padding: 0.4rem 0.5rem;
  font-size: 0.875rem;
  white-space: nowrap;
}

.detail-backdrop {
  position: fixed;
  inset: 0;
  z-index: 200;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgba(15, 23, 42, 0.72);
}

.detail-modal {
  width: min(680px, 100%);
  max-height: min(720px, 90vh);
  overflow-y: auto;
}

.detail-header {
  margin-bottom: 1.5rem;
}

.detail-close {
  min-width: 2.5rem;
  padding: 0.4rem 0.75rem;
}

.detail-meta {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.detail-meta > div {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.detail-label {
  color: var(--text-muted);
  font-size: 0.75rem;
  text-transform: uppercase;
}

.detail-table {
  margin-bottom: 0;
}

.detail-table tfoot th {
  background: transparent;
  color: var(--text-dark);
  font-size: 0.9rem;
  text-transform: none;
  letter-spacing: 0;
}

@media (max-width: 768px) {
  .detail-meta {
    grid-template-columns: 1fr;
  }
}

.order-summary-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.summary-card {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  padding: 1.25rem;
}

.summary-card strong {
  font-size: 1.35rem;
}

.summary-label {
  color: var(--text-muted);
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
}

.order-toolbar {
  display: flex;
  gap: 1rem;
  margin-bottom: 1rem;
}

.order-toolbar .form-control:first-child {
  flex: 1;
}

.order-toolbar select {
  max-width: 190px;
}

.status-badge {
  display: inline-flex;
  padding: 0.3rem 0.6rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.status-menunggu {
  background: rgba(245, 158, 11, 0.16);
  color: #f59e0b;
}

.status-diproses {
  background: rgba(59, 130, 246, 0.16);
  color: #3b82f6;
}

.status-selesai {
  background: rgba(34, 197, 94, 0.16);
  color: #22c55e;
}

.status-dibatalkan {
  background: rgba(239, 68, 68, 0.16);
  color: #ef4444;
}

@media (max-width: 768px) {
  .order-summary-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .order-toolbar {
    flex-direction: column;
  }

  .order-toolbar select {
    max-width: none;
  }

  .d-flex.gap-3 {
    flex-wrap: wrap;
  }

  .d-flex.gap-3 > .form-group {
    flex-basis: 100%;
  }

  .order-table {
    min-width: 800px;
  }
}
</style>
