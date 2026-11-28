import { reactive } from 'vue'

const STORAGE_KEY = 'final_project_user'

function loadStoredUser() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

export const authState = reactive({
  user: loadStoredUser()
})

export function isLoggedIn() {
  return !!authState.user
}

export function setLoggedInUser(user) {
  authState.user = user
  localStorage.setItem(STORAGE_KEY, JSON.stringify(user))
}

export function clearLoggedInUser() {
  authState.user = null
  localStorage.removeItem(STORAGE_KEY)
}
