const CART_KEY = 'toko-sederhana-cart'

const readCart = () => {
    try {
        return JSON.parse(localStorage.getItem(CART_KEY) || '[]')
    } catch {
        return []
    }
}

const saveCart = (items) => {
    localStorage.setItem(CART_KEY, JSON.stringify(items))
    window.dispatchEvent(new CustomEvent('cart-updated'))
}

export const getCart = () => readCart()

export const getCartCount = () => readCart().reduce((total, item) => total + item.quantity, 0)

export const addToCart = (product) => {
    const items = readCart()
    const existing = items.find((item) => item.id === product.id)

    if (existing) {
        existing.quantity = Math.min(existing.quantity + 1, Number(product.stok))
    } else {
        items.push({
            id: product.id,
            name: product.nama_barang,
            price: Number(product.harga_barang),
            stock: Number(product.stok),
            quantity: 1,
        })
    }

    saveCart(items)
}

export const updateCartItem = (id, quantity) => {
    const items = readCart()
    const item = items.find((cartItem) => cartItem.id === id)
    if (!item) return

    item.quantity = Math.max(1, Math.min(Number(quantity), item.stock))
    saveCart(items)
}

export const removeFromCart = (id) => saveCart(readCart().filter((item) => item.id !== id))
export const clearCart = () => saveCart([])
