<template>
  <section class="max-w-[900px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between gap-2">
      <h1 class="text-2xl font-semibold">
        User <span class="text-neutral-500">#{{ user?.id }}</span>
      </h1>
      <RouterLink :to="{name:'admin.users'}" class="btn-3d px-3 py-2">Back</RouterLink>
    </div>

    <div v-if="user" class="grid md:grid-cols-2 gap-4">
      <div class="card-3d p-3 space-y-2">
        <div class="text-xs text-neutral-600">Name</div>
        <div class="font-medium">{{ (user.first_name||'') + ' ' + (user.last_name||'') }}</div>
        <div class="text-xs text-neutral-600">Email</div>
        <div class="font-mono">{{ user.email }}</div>
        <div class="text-xs text-neutral-600">Phone</div>
        <div>{{ user.phone || '—' }}</div>
        <div class="text-xs text-neutral-600">Role</div>
        <div><span class="badge-3d">{{ user.role }}</span></div>
        <div class="text-xs text-neutral-600">Status</div>
        <div><span class="badge-3d" :class="user.status!=='active'?'text-red-700':''">{{ user.status }}</span></div>

        <div class="grid grid-cols-3 gap-2 mt-3">
          <div class="p-2 rounded border">
            <div class="text-xs text-neutral-600">Orders</div>
            <div class="font-semibold">{{ user.orders_count ?? 0 }}</div>
          </div>
          <div class="p-2 rounded border">
            <div class="text-xs text-neutral-600">Refunds</div>
            <div class="font-semibold">{{ user.refund_requests_count ?? 0 }}</div>
          </div>
          <div class="p-2 rounded border">
            <div class="text-xs text-neutral-600">Vendors</div>
            <div class="font-semibold">{{ user.vendors_owned ?? 0 }}</div>
          </div>
        </div>
      </div>

      <div class="card-3d p-3 space-y-3">
        <h2 class="font-semibold">Admin actions</h2>

        <div class="space-y-2">
          <div class="text-xs text-neutral-600">Update status</div>
          <select v-model="status" class="input-3d px-3 py-2">
            <option disabled value="">Choose…</option>
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="banned">Banned</option>
          </select>
          <textarea v-model.trim="note" rows="3" class="input-3d px-3 py-2" placeholder="Optional note to include in notification…"></textarea>
          <button class="btn-3d px-3 py-2" :disabled="busy || !status" @click="saveStatus">Save status</button>
        </div>

        <hr class="my-2"/>

        <div class="space-y-2">
          <div class="text-xs text-neutral-600">Send notification</div>
          <input v-model.trim="nTitle" placeholder="Title" class="input-3d px-3 py-2" />
          <textarea v-model.trim="nMessage" rows="3" placeholder="Message (optional)" class="input-3d px-3 py-2"></textarea>
          <input v-model.trim="nKind" placeholder="Kind (optional, e.g. admin.broadcast)" class="input-3d px-3 py-2" />
          <button class="btn-3d px-3 py-2" :disabled="busy || !nTitle" @click="sendNotif">Send</button>
        </div>

        <div v-if="msg" class="text-sm text-emerald-700">{{ msg }}</div>
        <div v-if="error" class="text-sm text-red-600">{{ error }}</div>
      </div>
    </div>

    <div v-else class="p-3 text-neutral-600" v-if="loading">Loading…</div>
    <div v-if="!loading && error" class="p-3 text-red-600 text-sm">{{ error }}</div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { adminUsers } from '@/lib/adminUsers'

const route = useRoute()
const id = Number(route.params.id)

const user = ref(null)
const loading = ref(false)
const error = ref(null)
const msg = ref('')
const busy = ref(false)

const status = ref('')
const note = ref('')

const nTitle = ref('')
const nMessage = ref('')
const nKind = ref('')

async function load(){
  try{
    loading.value = true; error.value = null; msg.value = ''
    user.value = await adminUsers.show(id)
    status.value = user.value.status
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load'
  }finally{
    loading.value = false
  }
}

async function saveStatus(){
  try{
    busy.value = true; error.value = null; msg.value = ''
    const res = await adminUsers.updateStatus(id, { status: status.value, note: note.value || null })
    msg.value = res.message || 'Status updated'
    await load()
    note.value = ''
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to update status'
  }finally{
    busy.value = false
  }
}

async function sendNotif(){
  try{
    busy.value = true; error.value = null; msg.value = ''
    const res = await adminUsers.notify(id, {
      title: nTitle.value, message: nMessage.value || null, kind: nKind.value || null
    })
    msg.value = res.message || 'Notification sent'
    nTitle.value = ''; nMessage.value = ''; nKind.value = ''
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to send notification'
  }finally{
    busy.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.input-3d { border:1px solid rgba(0,0,0,.1); border-radius:.5rem; width:100%; }
.card-3d  { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d   { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.badge-3d { background:rgba(0,0,0,.05); padding:.125rem .5rem; border-radius:.5rem; }
</style>
