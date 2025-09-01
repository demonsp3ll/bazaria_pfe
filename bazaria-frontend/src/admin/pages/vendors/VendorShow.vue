<template>
  <section class="max-w-[900px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">Vendor <span class="text-neutral-500">#{{ vendor?.id }}</span></h1>
      <router-link to="/vendors" class="btn-3d px-3 py-2">Back</router-link>
    </div>

    <div v-if="vendor" class="grid md:grid-cols-2 gap-4">
      <div class="card-3d p-3 space-y-1">
        <div class="text-xs text-neutral-600">Shop</div>
        <div class="font-medium">{{ vendor.shop_name }}</div>
        <div class="text-xs text-neutral-600 mt-2">Slug</div>
        <div class="font-mono">{{ vendor.shop_slug }}</div>
        <div class="text-xs text-neutral-600 mt-2">Owner</div>
        <div>{{ vendor.user?.first_name }} {{ vendor.user?.last_name }} — {{ vendor.user?.email }}</div>
      </div>

      <div class="card-3d p-3 space-y-2">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-neutral-600">Status</div>
            <div><span class="badge-3d">{{ vendor.status }}</span></div>
          </div>
        </div>
        <div class="grid grid-cols-1 gap-2">
          <select v-model="nextStatus" class="input-3d px-3 py-2">
            <option disabled value="">Set status…</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="suspended">Suspended</option>
            <option value="rejected">Rejected</option>
          </select>
          <textarea v-model="note" rows="3" class="input-3d px-3 py-2" placeholder="Optional note"></textarea>
          <div class="flex gap-2">
            <button class="btn-3d px-3 py-2" :disabled="saving || !nextStatus" @click="saveStatus">Save</button>
            <span v-if="saving" class="text-sm text-neutral-600">Saving…</span>
          </div>
          <div v-if="msg" class="text-sm text-emerald-600">{{ msg }}</div>
          <div v-if="error" class="text-sm text-red-600">{{ error }}</div>
        </div>
      </div>
    </div>

    <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
    <div v-if="error && !vendor" class="p-3 text-red-600 text-sm">{{ error }}</div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const vendor = ref(null)
const loading = ref(false)
const error = ref(null)

const nextStatus = ref('')
const note = ref('')
const saving = ref(false)
const msg = ref('')

async function load(){
  try{
    loading.value = true; error.value = null
    const { data } = await api.get(`/admin/vendors/${route.params.id}`)
    vendor.value = data
    nextStatus.value = data.status
  }catch(e){ error.value = e?.response?.data?.message || e.message || 'Failed to load vendor' }
  finally{ loading.value = false }
}

async function saveStatus(){
  try{
    saving.value = true; error.value = null; msg.value = ''
    const { data } = await api.patch(`/admin/vendors/${vendor.value.id}/status`, {
      status: nextStatus.value, note: note.value || null
    })
    vendor.value = data.vendor
    msg.value = 'Status updated'
  }catch(e){ error.value = e?.response?.data?.message || e.message || 'Failed to update' }
  finally{ saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.input-3d { border:1px solid rgba(0,0,0,.1); border-radius:.5rem; width:100%; }
.card-3d  { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d   { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.badge-3d { background:rgba(0,0,0,.05); padding:.125rem .5rem; border-radius:.5rem; }
</style>
