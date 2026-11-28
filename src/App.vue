<template>
  <div class="min-vh-100 d-flex flex-column bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
      <div class="container">
        <router-link class="navbar-brand fw-bold" to="/">
          <i class="bi bi-shop me-2"></i>Final Shop &amp; Employee
        </router-link>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#mainNavbar"
          aria-controls="mainNavbar"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <li class="nav-item">
              <router-link class="nav-link" active-class="active fw-semibold" to="/">
                Home
              </router-link>
            </li>
            <li class="nav-item" v-if="authState.user">
              <router-link class="nav-link" active-class="active fw-semibold" to="/employees">
                Employee
              </router-link>
            </li>
          </ul>

          <div class="d-flex align-items-center gap-2">
            <template v-if="authState.user">
              <span class="text-white small me-2">
                <i class="bi bi-person-circle me-1"></i>
                {{ authState.user.first_name }} {{ authState.user.last_name }}
              </span>
              <button class="btn btn-outline-light btn-sm" @click="handleLogout">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
              </button>
            </template>
            <template v-else>
              <router-link class="btn btn-light btn-sm fw-semibold" to="/login">
                <i class="bi bi-box-arrow-in-right me-1"></i>Login
              </router-link>
            </template>
          </div>
        </div>
      </div>
    </nav>

    <main class="flex-grow-1 py-4">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { authState, clearLoggedInUser } from './auth'

const router = useRouter()

function handleLogout() {
  clearLoggedInUser()
  router.push({ name: 'login' })
}
</script>
