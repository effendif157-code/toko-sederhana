<script setup>
import { ref, onMounted } from 'vue'
import AdminLayout from '../component/AdminLayout.vue'
import api from '../utils/api'

const pelanggans = ref([])
const loading = ref(true)
const showForm = ref(false)
const isEdit = ref(false)
const form = ref({ id: null, nama_pelanggan: '', alamat: '' })

const fetchPelanggans = async () => {
  loading.value = true
  try {
    const response = await api.get('/pelanggan')
    pelanggans.value = response.data.data
  } catch (error) {
    alert(error.response?.data?.message || 'Gagal mengambil data pelanggan')
  } finally {
    loading.value = false
  }
}

const openAddForm = () => {
  isEdit.value = false
  form.value = { id: null, nama_pelanggan: '', alamat: '' }
  showForm.value = true
}

const openEditForm = (pelanggan) => {
  isEdit.value = true
  form.value = { ...pelanggan }
  showForm.value = true
}

const savePelanggan = async () => {
  try {
    if (isEdit.value) {
      await api.put(`/pelanggan/${form.value.id}`, form.value)
    } else {
      await api.post('/pelanggan', form.value)
    }
    showForm.value = false
    await fetchPelanggans()
  } catch (error) {
    alert(error.response?.data?.message || 'Gagal menyimpan pelanggan')
  }
}

const hapusPelanggan = async (id) => {
  if (!confirm('Yakin ingin menghapus pelanggan ini?')) return

  try {
    await api.delete(`/pelanggan/${id}`)
    await fetchPelanggans()
  } catch (error) {
    alert(error.response?.data?.message || 'Gagal menghapus pelanggan')
  }
}

onMounted(fetchPelanggans)
</script>

<template>
  <AdminLayout>
    <div class="fade-in">
      <div class="d-flex justify-between align-center" style="margin-bottom: 1.5rem;">
        <h2>Manajemen Pelanggan</h2>
        <button v-if="!showForm" @click="openAddForm" class="btn btn-primary">+ Tambah Pelanggan</button>
      </div>

      <div v-if="showForm" class="glass-card mb-4" style="margin-bottom: 2rem;">
        <h3>{{ isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h3>
        <form @submit.prevent="savePelanggan" style="margin-top: 1.5rem;">
          <div class="form-group">
            <label class="form-label">Nama Pelanggan</label>
            <input v-model="form.nama_pelanggan" type="text" class="form-control" placeholder="Nama pelanggan..." required>
          </div>
          <div class="form-group">
            <label class="form-label">Alamat</label>
            <textarea v-model="form.alamat" class="form-control" placeholder="Alamat pelanggan..." rows="3" required></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" @click="showForm = false" class="btn btn-secondary">Batal</button>
          </div>
        </form>
      </div>

      <div class="glass-card table-responsive">
        <div v-if="loading" class="text-center text-muted" style="padding: 2rem;">Memuat data...</div>
        <table v-else>
          <thead>
            <tr>
              <th style="width: 80px;">No.</th>
              <th>Nama Pelanggan</th>
              <th>Alamat</th>
              <th style="text-align: right; width: 200px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(pelanggan, index) in pelanggans" :key="pelanggan.id">
              <td>{{ index + 1 }}</td>
              <td><strong>{{ pelanggan.nama_pelanggan }}</strong></td>
              <td>{{ pelanggan.alamat }}</td>
              <td style="text-align: right;">
                <div class="d-flex gap-2" style="justify-content: flex-end;">
                  <button @click="openEditForm(pelanggan)" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">Edit</button>
                  <button @click="hapusPelanggan(pelanggan.id)" class="btn btn-danger" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">Hapus</button>
                </div>
              </td>
            </tr>
            <tr v-if="pelanggans.length === 0">
              <td colspan="4" class="text-center text-muted" style="padding: 2rem;">Belum ada pelanggan.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AdminLayout>
</template>
