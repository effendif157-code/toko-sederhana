<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import PublicLayout from '../component/PublicLayout.vue'
import { getCart, removeFromCart, updateCartItem } from '../utils/cart'

const items = ref([])

const refreshCart = () => { items.value = getCart() }
const totalItems = computed(() => items.value.reduce((total, item) => total + item.quantity, 0))
const totalPrice = computed(() => items.value.reduce((total, item) => total + item.price * item.quantity, 0))
const formatCurrency = (amount) => `Rp ${amount.toLocaleString('id-ID')}`

const changeQuantity = (item, amount) => {
  updateCartItem(item.id, item.quantity + amount)
  refreshCart()
}

const removeItem = (id) => {
  removeFromCart(id)
  refreshCart()
}

onMounted(() => {
  refreshCart()
  window.addEventListener('cart-updated', refreshCart)
})

onUnmounted(() => window.removeEventListener('cart-updated', refreshCart))
</script>

<template>
  <PublicLayout>
    <div class="container fade-in cart-page">
      <div class="cart-heading">
        <div>
          <p class="eyebrow">Belanja Anda</p>
          <h1>Keranjang</h1>
        </div>
        <RouterLink to="/produk" class="btn btn-secondary">Lanjut Belanja</RouterLink>
      </div>

      <div v-if="items.length === 0" class="glass-card empty-cart text-center">
        <span class="empty-cart-icon">🛒</span>
        <h2>Keranjang masih kosong</h2>
        <p class="text-muted">Pilih produk yang ingin Anda beli dari katalog.</p>
        <RouterLink to="/produk" class="btn btn-primary">Lihat Produk</RouterLink>
      </div>

      <div v-else class="cart-layout">
        <section class="cart-items glass-card">
          <div v-for="item in items" :key="item.id" class="cart-item">
            <div class="cart-item-image">📦</div>
            <div class="cart-item-info">
              <h2>{{ item.name }}</h2>
              <p class="text-muted">{{ formatCurrency(item.price) }} per item</p>
            </div>
            <div class="quantity-control" aria-label="Jumlah produk">
              <button @click="changeQuantity(item, -1)" :disabled="item.quantity <= 1" aria-label="Kurangi jumlah">−</button>
              <span>{{ item.quantity }}</span>
              <button @click="changeQuantity(item, 1)" :disabled="item.quantity >= item.stock" aria-label="Tambah jumlah">+</button>
            </div>
            <strong class="cart-item-total">{{ formatCurrency(item.price * item.quantity) }}</strong>
            <button @click="removeItem(item.id)" class="remove-button" aria-label="Hapus produk">Hapus</button>
          </div>
        </section>

        <aside class="cart-summary glass-card">
          <h2>Ringkasan Belanja</h2>
          <div class="summary-line"><span>Total produk</span><span>{{ totalItems }} item</span></div>
          <div class="summary-total"><span>Total</span><strong>{{ formatCurrency(totalPrice) }}</strong></div>
          <button class="btn btn-primary w-100 checkout-button" disabled>Checkout segera hadir</button>
        </aside>
      </div>
    </div>
  </PublicLayout>
</template>

<style scoped>
.cart-page { padding-top: 1rem; }
.cart-heading { display: flex; justify-content: space-between; align-items: end; margin-bottom: 2rem; }
.cart-heading h1 { font-size: 2.5rem; }
.eyebrow { color: var(--primary-color); font-size: 0.8rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
.empty-cart { padding: 4rem 2rem; }
.empty-cart-icon { display: block; font-size: 3.5rem; margin-bottom: 1rem; }
.empty-cart p { margin: 0.5rem 0 1.5rem; }
.cart-layout { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(280px, 0.8fr); gap: 1.5rem; align-items: start; }
.cart-items { padding: 0 1.5rem; }
.cart-item { display: grid; grid-template-columns: 64px minmax(120px, 1fr) auto auto auto; gap: 1rem; align-items: center; padding: 1.25rem 0; border-bottom: 1px solid var(--border-color); }
.cart-item:last-child { border-bottom: 0; }
.cart-item-image { display: grid; place-items: center; width: 64px; height: 64px; border-radius: var(--radius-md); background: var(--bg-light); font-size: 1.8rem; }
.cart-item-info h2 { font-size: 1rem; margin-bottom: 0.2rem; }
.cart-item-info p { font-size: 0.85rem; }
.quantity-control { display: flex; align-items: center; gap: 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.25rem; }
.quantity-control button { width: 1.8rem; height: 1.8rem; border-radius: 0.25rem; background: var(--bg-light); color: var(--text-dark); font-size: 1.1rem; }
.quantity-control button:disabled { opacity: 0.4; cursor: not-allowed; }
.cart-item-total { min-width: 110px; text-align: right; }
.remove-button { background: transparent; color: #ef4444; font-size: 0.85rem; }
.cart-summary { position: sticky; top: 6rem; }
.cart-summary h2 { font-size: 1.15rem; margin-bottom: 1.5rem; }
.summary-line, .summary-total { display: flex; justify-content: space-between; gap: 1rem; }
.summary-line { color: var(--text-muted); padding-bottom: 1rem; }
.summary-total { border-top: 1px solid var(--border-color); padding: 1rem 0 1.5rem; font-size: 1.15rem; }
.summary-total strong { color: var(--primary-color); }
.checkout-button { cursor: not-allowed; opacity: 0.65; }
@media (max-width: 760px) {
  .cart-heading { align-items: start; gap: 1rem; }
  .cart-heading h1 { font-size: 2rem; }
  .cart-layout { grid-template-columns: 1fr; }
  .cart-summary { position: static; }
  .cart-item { grid-template-columns: 52px minmax(0, 1fr) auto; gap: 0.75rem; }
  .cart-item-image { width: 52px; height: 52px; }
  .cart-item-total { grid-column: 2; min-width: auto; text-align: left; }
  .remove-button { grid-column: 3; grid-row: 2; }
  .quantity-control { grid-column: 3; grid-row: 1; }
}
</style>
