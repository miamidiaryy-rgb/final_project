<template>
  <div class="container">
    <h2 class="text-center fw-bold mb-4">Employee List</h2>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <button class="btn btn-primary" @click="openAddModal">
        Add+
      </button>
    </div>

    <div v-if="alertMessage" class="alert alert-success alert-dismissible fade show py-2" role="alert">
      {{ alertMessage }}
      <button type="button" class="btn-close" @click="alertMessage = ''"></button>
    </div>

    <div v-if="errorMessage" class="alert alert-danger py-2" role="alert">
      {{ errorMessage }}
    </div>

    <div class="card shadow-sm border-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-primary">
            <tr>
              <th style="width: 90px;">รูปภาพ</th>
              <th style="width: 110px;">รหัส</th>
              <th>ชื่อ</th>
              <th>นามสกุล</th>
              <th>ที่อยู่</th>
              <th>เบอร์โทรศัพท์</th>
              <th style="width: 150px;">แก้ไข/ลบ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="text-center py-4">
                <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                กำลังโหลดข้อมูล...
              </td>
            </tr>
            <tr v-else-if="employees.length === 0">
              <td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลพนักงาน</td>
            </tr>
            <tr v-else v-for="emp in employees" :key="emp.emp_id">
              <td>
                <img
                  :src="getImageUrl(emp.image)"
                  :alt="emp.first_name"
                  class="rounded border"
                  style="width: 60px; height: 60px; object-fit: cover;"
                  @error="onImgError"
                />
              </td>
              <td>{{ formatEmpId(emp.emp_id) }}</td>
              <td>{{ emp.first_name }}</td>
              <td>{{ emp.last_name }}</td>
              <td>{{ emp.address }}</td>
              <td>{{ emp.phone }}</td>
              <td>
                <button class="btn btn-warning btn-sm me-2 text-dark fw-semibold" @click="openEditModal(emp)">
                  Edit
                </button>
                <button class="btn btn-danger btn-sm fw-semibold" @click="deleteEmployee(emp)">
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add / Edit Employee Modal -->
    <div v-if="showModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
          <div class="modal-header border-0 pb-0">
            <h4 class="modal-title w-100 text-center fw-bold">
              {{ isEditMode ? 'Edit Employee' : 'Add Employee' }}
            </h4>
          </div>
          <div class="modal-body pt-3">
            <div v-if="modalError" class="alert alert-danger py-2 small">
              {{ modalError }}
            </div>

            <form @submit.prevent="submitForm">
              <div class="mb-3">
                <input
                  v-model.trim="form.first_name"
                  type="text"
                  class="form-control"
                  placeholder="First Name"
                  required
                />
              </div>

              <div class="mb-3">
                <input
                  v-model.trim="form.last_name"
                  type="text"
                  class="form-control"
                  placeholder="Last Name"
                  required
                />
              </div>

              <div class="mb-3">
                <textarea
                  v-model.trim="form.address"
                  class="form-control"
                  rows="3"
                  placeholder="Address"
                  required
                ></textarea>
              </div>

              <div class="mb-3">
                <input
                  v-model.trim="form.phone"
                  type="text"
                  class="form-control"
                  placeholder="Phone"
                  required
                />
              </div>

              <div class="row g-2 mb-3">
                <div class="col-6">
                  <input
                    v-model.trim="form.username"
                    type="text"
                    class="form-control"
                    placeholder="Username"
                    :required="!isEditMode"
                  />
                </div>
                <div class="col-6">
                  <input
                    v-model="form.password"
                    type="password"
                    class="form-control"
                    :placeholder="isEditMode ? 'Password (เว้นว่างหากไม่เปลี่ยน)' : 'Password'"
                    :required="!isEditMode"
                  />
                </div>
              </div>

              <div class="mb-3">
                <input
                  ref="fileInput"
                  type="file"
                  class="form-control"
                  accept="image/*"
                  @change="onFileChange"
                />
                <div v-if="previewUrl" class="mt-2">
                  <img
                    :src="previewUrl"
                    alt="Preview"
                    class="rounded border"
                    style="width: 80px; height: 80px; object-fit: cover;"
                    @error="onImgError"
                  />
                </div>
              </div>

              <button type="submit" class="btn btn-primary w-100 mb-2" :disabled="saving">
                <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>
                {{ isEditMode ? 'Update' : 'Add' }}
              </button>
              <button type="button" class="btn btn-secondary w-100" @click="closeModal" :disabled="saving">
                Cancel
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { API_BASE_URL, UPLOAD_BASE_URL } from '../config'

const employees = ref([])
const loading = ref(true)
const errorMessage = ref('')
const alertMessage = ref('')

const showModal = ref(false)
const isEditMode = ref(false)
const saving = ref(false)
const modalError = ref('')
const selectedFile = ref(null)
const previewUrl = ref('')
const fileInput = ref(null)

const form = reactive({
  emp_id: '',
  first_name: '',
  last_name: '',
  address: '',
  phone: '',
  username: '',
  password: '',
  image: ''
})

const FALLBACK_AVATAR = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="100%" height="100%" fill="%23e9ecef"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="%236c757d" font-size="12">No Img</text></svg>'

function formatEmpId(id) {
  return String(id).padStart(8, '0')
}

function getImageUrl(filename) {
  if (!filename) return FALLBACK_AVATAR
  return `${UPLOAD_BASE_URL}/${filename}`
}

function onImgError(e) {
  e.target.src = FALLBACK_AVATAR
}

function resetForm() {
  form.emp_id = ''
  form.first_name = ''
  form.last_name = ''
  form.address = ''
  form.phone = ''
  form.username = ''
  form.password = ''
  form.image = ''
  selectedFile.value = null
  previewUrl.value = ''
  modalError.value = ''
  if (fileInput.value) fileInput.value.value = ''
}

function openAddModal() {
  resetForm()
  isEditMode.value = false
  showModal.value = true
}

function openEditModal(emp) {
  resetForm()
  isEditMode.value = true
  form.emp_id = emp.emp_id
  form.first_name = emp.first_name
  form.last_name = emp.last_name
  form.address = emp.address || ''
  form.phone = emp.phone || ''
  form.username = emp.username || ''
  form.password = ''
  form.image = emp.image || ''
  previewUrl.value = emp.image ? getImageUrl(emp.image) : ''
  showModal.value = true
}

function closeModal() {
  showModal.value = false
  resetForm()
}

function onFileChange(e) {
  const file = e.target.files?.[0] || null
  selectedFile.value = file
  if (file) {
    previewUrl.value = URL.createObjectURL(file)
  } else {
    previewUrl.value = form.image ? getImageUrl(form.image) : ''
  }
}

async function fetchEmployees() {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await fetch(`${API_BASE_URL}/employees.php`)
    const json = await res.json()
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'ไม่สามารถโหลดข้อมูลพนักงานได้')
    }
    employees.value = json.data || []
  } catch (err) {
    errorMessage.value = err.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์'
  } finally {
    loading.value = false
  }
}

async function submitForm() {
  modalError.value = ''
  if (!form.first_name || !form.last_name || !form.address || !form.phone) {
    modalError.value = 'กรุณากรอกข้อมูลให้ครบถ้วน'
    return
  }

  saving.value = true
  try {
    const fd = new FormData()
    fd.append('action', isEditMode.value ? 'update' : 'create')
    if (isEditMode.value) {
      fd.append('emp_id', form.emp_id)
    }
    fd.append('first_name', form.first_name)
    fd.append('last_name', form.last_name)
    fd.append('address', form.address)
    fd.append('phone', form.phone)
    fd.append('username', form.username)
    fd.append('password', form.password)
    if (selectedFile.value) {
      fd.append('image', selectedFile.value)
    }

    const res = await fetch(`${API_BASE_URL}/employees.php`, {
      method: 'POST',
      body: fd
    })
    const json = await res.json()
    if (!res.ok || !json.success) {
      modalError.value = json.message || 'บันทึกข้อมูลไม่สำเร็จ'
      return
    }

    alertMessage.value = json.message || 'บันทึกข้อมูลสำเร็จ'
    closeModal()
    await fetchEmployees()
  } catch {
    modalError.value = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์'
  } finally {
    saving.value = false
  }
}

async function deleteEmployee(emp) {
  const confirmed = window.confirm('Are you sure you want to delete this employee?')
  if (!confirmed) return

  errorMessage.value = ''
  try {
    const res = await fetch(`${API_BASE_URL}/employees.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'delete',
        emp_id: emp.emp_id
      })
    })
    const json = await res.json()
    if (!res.ok || !json.success) {
      errorMessage.value = json.message || 'ลบข้อมูลไม่สำเร็จ'
      return
    }

    alertMessage.value = json.message || 'ลบข้อมูลพนักงานสำเร็จ'
    await fetchEmployees()
  } catch {
    errorMessage.value = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์'
  }
}

onMounted(fetchEmployees)
</script>
