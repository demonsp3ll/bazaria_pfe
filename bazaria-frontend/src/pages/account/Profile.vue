<template>
  <section class="max-w-3xl mx-auto p-6">
    <div class="card-3d p-6">
      <h1 class="text-xl font-semibold mb-4">Your profile</h1>

      <div v-if="loading" class="text-sm text-neutral-600">Loading…</div>

      <template v-else>
        <div class="flex items-start gap-6">
          <!-- Avatar -->
          <div class="w-28">
            <div class="aspect-square rounded-full overflow-hidden bg-neutral-100 border">
              <img v-if="previewUrl || user.avatar_url"
                   :src="previewUrl || user.avatar_url"
                   class="w-full h-full object-cover"
                   alt="avatar" />
            </div>
            <input ref="fileInput" type="file" accept="image/*" class="block w-full text-xs mt-3" @change="onPick" />

            <!-- Upload Button -->
            <button type="button" @click="uploadAvatar" class="btn-3d px-3 py-1.5 w-full mt-2" :disabled="avatarBusy || !file">
              <span v-if="avatarBusy">Uploading…</span>
              <span v-else>Update avatar</span>
            </button>

            <!-- Error Display -->
            <div v-if="avatarErr" class="text-xs text-red-600">{{ avatarErr }}</div>
          </div>

          <!-- Profile Form -->
          <form class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-3" @submit.prevent="save">
            <div class="sm:col-span-2">
              <label class="text-xs text-neutral-600">Email</label>
              <input :value="user.email" class="w-full rounded border px-3 py-2 bg-neutral-50" disabled />
            </div>

            <div>
              <label class="text-xs text-neutral-600">First name</label>
              <input v-model.trim="form.first_name" class="w-full rounded border px-3 py-2" required />
            </div>
            <div>
              <label class="text-xs text-neutral-600">Last name</label>
              <input v-model.trim="form.last_name" class="w-full rounded border px-3 py-2" required />
            </div>

            <div class="sm:col-span-2">
              <label class="text-xs text-neutral-600">Phone</label>
              <input v-model.trim="form.phone" class="w-full rounded border px-3 py-2" />
            </div>

            <div class="sm:col-span-2 grid grid-cols-3 gap-3 text-sm text-neutral-600 mt-1">
              <div><span class="text-neutral-500">Role:</span> <span class="font-medium">{{ user.role }}</span></div>
              <div><span class="text-neutral-500">Status:</span> <span class="font-medium">{{ user.status }}</span></div>
              <div><span class="text-neutral-500">Joined:</span> <span class="font-medium">{{ formatDate(user.created_at) }}</span></div>
            </div>

            <div v-if="err" class="sm:col-span-2 text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-wrap">
              {{ err }}
            </div>
            <div v-if="ok" class="sm:col-span-2 text-green-700 bg-green-50 border border-green-200 rounded p-3 text-sm">
              {{ ok }}
            </div>

            <div class="sm:col-span-2 mt-2">
              <button type="submit" class="btn-3d-primary px-4 py-2" :disabled="busy">
                <span v-if="busy">Saving…</span>
                <span v-else>Save changes</span>
              </button>
            </div>
          </form>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '@/lib/api'

const loading = ref(true)
const busy = ref(false)
const err = ref('')
const ok = ref('')

const user = reactive({
  id: null,
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  avatar: null,
  avatar_url: null,
  role: '',
  status: '',
  created_at: null,
})

const form = reactive({
  first_name: '',
  last_name: '',
  phone: ''
})

function assignProfile(p) {
  user.id = p.id
  user.first_name = p.first_name || ''
  user.last_name = p.last_name || ''
  user.email = p.email || ''
  user.phone = p.phone || ''
  user.avatar = p.avatar || null
  user.avatar_url = p.avatar_url || null
  user.role = p.role || ''
  user.status = p.status || ''
  user.created_at = p.created_at

  form.first_name = user.first_name
  form.last_name = user.last_name
  form.phone = user.phone || ''
}

async function load() {
  loading.value = true
  err.value = ''
  ok.value = ''
  try {
    const { data } = await api.get('/buyer/profile')
    assignProfile(data)
  } catch (e) {
    console.error('Profile load error:', e)
    err.value = e?.response?.data?.message || e?.message || 'Failed to load profile'
  } finally {
    loading.value = false
  }
}

async function save() {
  if (busy.value) return;
  busy.value = true;
  err.value = '';
  ok.value = '';
  try {
    const { data } = await api.patch('/buyer/profile', {
      first_name: form.first_name,
      last_name: form.last_name,
      phone: form.phone || null,
    });
    assignProfile(data.user || data);
    ok.value = 'Profile updated';
  } catch (e) {
    console.error('Profile save error:', e);
    err.value = e?.response?.data?.message || e?.message || 'Failed to update profile';
  } finally {
    busy.value = false;
    window.location.reload();
  }
}

const fileInput = ref(null)
const file = ref(null)
const previewUrl = ref(null)
const avatarBusy = ref(false)
const avatarErr = ref('')

function onPick(ev) {
  avatarErr.value = ''
  const f = ev?.target?.files?.[0]
  if (!f) {
    file.value = null
    previewUrl.value = null
    return
  }
  if (!f.type.startsWith('image/')) {
    avatarErr.value = 'Pick an image, not a spreadsheet 🙃'
    return
  }
  if (f.size > 2 * 1024 * 1024) {
    avatarErr.value = 'Max 2MB. Compress it.'
    return
  }

  file.value = f
  previewUrl.value = URL.createObjectURL(f)

  uploadAvatar()
}

async function uploadAvatar() {
  if (!file.value) {
    avatarErr.value = 'Choose a file first.'
    return
  }

  avatarBusy.value = true
  avatarErr.value = ''
  ok.value = ''

  const formData = new FormData()
  formData.append('avatar', file.value)

  try {
    const response = await api.post('/buyer/profile/avatar', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })

    user.avatar = response.data.avatar
    user.avatar_url = response.data.avatar_url
    previewUrl.value = response.data.avatar_url
  } catch (error) {
    avatarErr.value = 'Upload failed. Try again.'
  } finally {
    avatarBusy.value = false
  }
}

function formatDate(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  return isNaN(d) ? '—' : d.toLocaleDateString()
}

onMounted(load)
</script>
