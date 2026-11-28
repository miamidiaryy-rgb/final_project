<template>
  <div class="container">
    <h2 class="text-center fw-bold mb-4">รายการสินค้า</h2>

    <div v-if="loading" class="text-center py-5">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <div v-else-if="error" class="alert alert-danger text-center">
      {{ error }}
    </div>

    <div v-else class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4">
      <div class="col" v-for="product in products" :key="product.product_id">
        <div class="card h-100 shadow-sm border-0">
          <div class="p-3 bg-white d-flex align-items-center justify-content-center" style="height: 220px;">
            <img
              :src="getImageUrl(product.image)"
              :alt="product.product_name"
              class="img-fluid"
              style="max-height: 200px; object-fit: contain;"
              @error="onImgError"
            />
          </div>
          <div class="card-body text-center d-flex flex-column">
            <h6 class="card-title fw-bold mb-1">{{ product.product_name }}</h6>
            <p class="card-text text-muted small mb-2 flex-grow-1">{{ product.description }}</p>
            <p class="fw-semibold text-dark mb-3">{{ formatPrice(product.price) }} บาท</p>
            <div>
              <button class="btn btn-primary btn-sm px-4" @click="orderProduct(product)">
                สั่งซื้อ
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { API_BASE_URL, UPLOAD_BASE_URL } from '../config'

const products = ref([])
const loading = ref(true)
const error = ref('')

function getImageUrl(filename) {
  if (!filename) return ''
  return `${UPLOAD_BASE_URL}/${filename}`
}

function formatPrice(price) {
  return Number(price).toLocaleString('th-TH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })
}

function onImgError(e) {
  e.target.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><rect width="100%" height="100%" fill="%23e9ecef"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="%236c757d" font-size="14">No Image</text></svg>'
}

function orderProduct(product) {
  alert(`เลือกสั่งซื้อ: ${product.product_name} (${formatPrice(product.price)} บาท)`)
}

async function fetchProducts() {
  loading.value = true
  error.value = ''
  try {
    const res = await fetch(`${API_BASE_URL}/products.php`)
    const json = await res.json()
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'ไม่สามารถโหลดข้อมูลสินค้าได้')
    }
    products.value = json.data || []
  } catch (err) {
    error.value = err.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์'
  } finally {
    loading.value = false
  }
}

onMounted(fetchProducts)
</script>
