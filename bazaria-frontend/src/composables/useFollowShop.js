import { ref } from 'vue'
import { followShop, unfollowShop } from '@/lib/buyer'

export default function useFollowShop({ vendorId, initialFollowed=false, initialCount=0 }){
  const isFollowed = ref(!!initialFollowed)
  const followers  = ref(Number(initialCount) || 0)
  const busy = ref(false)

  const toggle = async () => {
    if (busy.value) return
    busy.value = true
    const prev = isFollowed.value
    isFollowed.value = !prev
    followers.value += isFollowed.value ? 1 : -1
    try{
      prev ? await unfollowShop(vendorId) : await followShop(vendorId)
    }catch(e){
      isFollowed.value = prev
      followers.value += prev ? 1 : -1
      console.warn('follow failed', e)
    }finally{ busy.value = false }
  }

  return { isFollowed, followers, busy, toggle }
}
