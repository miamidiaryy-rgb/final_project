<template>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 col-sm-8 col-md-5 col-lg-4">
        <div class="card shadow border-0 rounded-4">
          <div class="card-body p-4">
            <h3 class="text-center fw-bold mb-4">
              <i class="bi bi-lock-fill text-warning me-2"></i>เข้าสู่ระบบผู้ดูแล
            </h3>

            <div v-if="errorMessage" class="alert alert-danger py-2 small" role="alert">
              <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ errorMessage }}
            </div>

            <form @submit.prevent="handleLogin">
              <div class="mb-3">
                <label for="username" class="form-label fw-semibold">ชื่อผู้ใช้</label>
                <div class="input-group">
                  <span class="input-group-text bg-light">
                    <i class="bi bi-person-fill text-secondary"></i>
                  </span>
                  <input
                    id="username"
                    v-model.trim="username"
                    type="text"
                    class="form-control"
                    placeholder="กรอกชื่อผู้ใช้"
                    required
                    autocomplete="username"
                  />
                </div>
              </div>

              <div class="mb-4">
                <label for="password" class="form-label fw-semibold">รหัสผ่าน</label>
                <div class="input-group">
                  <span class="input-group-text bg-light">
                    <i class="bi bi-key-fill text-secondary"></i>
                  </span>
                  <input
                    id="password"
                    v-model="password"
                    type="password"
                    class="form-control"
                    placeholder="กรอกรหัสผ่าน"
                    required
                    autocomplete="current-password"
                  />
                </div>
              </div>

              <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" :disabled="submitting">
                <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
                เข้าสู่ระบบ
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { API_BASE_URL } from '../config'
import { setLoggedInUser } from '../auth'

const router = useRouter()
const username = ref('')
const password = ref('')
const errorMessage = ref('')
const submitting = ref(false)

async function handleLogin() {
  errorMessage.value = ''
  if (!username.value || !password.value) {
    errorMessage.value = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'
    return
  }

  submitting.value = true
  try {
    const res = await fetch(`${API_BASE_URL}/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        username: username.value,
        password: password.value
      })
    })
    const json = await res.json()
    if (!res.ok || !json.success) {
      errorMessage.value = json.message || 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'
      return
    }

    setLoggedInUser(json.user)
    router.push({ name: 'employees' })
  } catch {
    errorMessage.value = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'
  } finally {
    submitting.value = false
  }
}
</script>
