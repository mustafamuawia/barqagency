<template>
  <div class="max-w-6xl mx-auto p-4 md:p-6 space-y-6">

    <!-- Section Header -->
    <PageHeader title="لوحة تحكم الوكالة" subtitle="نظرة عامة على رصيدك وطلباتك الأخيرة">
      <template #actions>
        <Button variant="secondary" @click="loadData">
          <RefreshCw class="w-4 h-4" />
          تحديث
        </Button>
      </template>
    </PageHeader>

    <LoadingState v-if="loading" />

    <template v-else>
      <!-- Stats Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <StatTile
          :icon="ClipboardList"
          icon-bg="bg-amber-100"
          icon-color="text-amber-600"
          label="الطلبات النشطة"
          :value="activeOrders"
          :mono="false"
          large
          caption="بانتظار التسعير أو الموافقة"
        />
        <StatTile
          :icon="CreditCard"
          icon-bg="bg-blue-100"
          icon-color="text-blue-600"
          label="حد الائتمان"
          :value="formatPoints(wallet?.credit_limit)"
          value-color="text-blue-600"
          caption="ائتمان متاح"
        />
      </div>

      <!-- Quick Actions -->
      <Card>
        <h3 class="font-bold text-sm text-slate-900 mb-4">إجراءات سريعة</h3>
        <div class="grid grid-cols-3 gap-3">
          <router-link to="/agency/orders/new" class="bg-[#0f172a] hover:bg-slate-800 text-white p-4 rounded-2xl text-center text-xs font-bold transition flex flex-col items-center gap-2">
            <PlusCircle class="w-5 h-5 text-amber-400" />
            طلب حجز جديد
          </router-link>
          <router-link to="/agency/wallet" class="bg-[#0f172a] hover:bg-slate-800 text-white p-4 rounded-2xl text-center text-xs font-bold transition flex flex-col items-center gap-2">
            <Wallet class="w-5 h-5 text-emerald-400" />
            المحفظة والرصيد
          </router-link>
          <router-link to="/agency/orders" class="bg-[#0f172a] hover:bg-slate-800 text-white p-4 rounded-2xl text-center text-xs font-bold transition flex flex-col items-center gap-2">
            <ClipboardList class="w-5 h-5 text-blue-400" />
            طلباتي
          </router-link>
        </div>
      </Card>

      <!-- Incomplete Bookings (Drafts) -->
      <Card v-if="drafts.length > 0" class="space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
            <PenLine class="w-4 h-4 text-amber-500" />
            حجوزات غير مكتملة
          </h3>
          <span class="text-[10px] text-slate-400">{{ drafts.length }} مسودة</span>
        </div>
        <div class="space-y-2">
          <div
            v-for="draft in drafts"
            :key="draft.uuid"
            class="flex items-center justify-between gap-3 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3"
          >
            <div class="min-w-0">
              <p class="text-xs font-bold text-slate-800 truncate">
                {{ draft.offer_data?.airline || 'رحلة' }} — {{ draft.offer_data?.origin }} → {{ draft.offer_data?.destination }}
              </p>
              <p class="text-[10px] text-slate-500 mt-0.5">
                الخطوة {{ draft.current_step + 1 }} من 5 · {{ formatDate(draft.updated_at) }}
                <span v-if="draft.expired" class="text-red-500 font-semibold"> (منتهية)</span>
              </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button
                v-if="!draft.expired"
                @click="resumeDraft(draft)"
                class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold px-3 py-1.5 rounded-lg text-[11px] transition"
              >
                متابعة
              </button>
              <button
                @click="removeDraft(draft.id)"
                class="text-slate-400 hover:text-red-500 transition p-1"
                title="حذف"
              >
                <Trash2 class="w-3.5 h-3.5" />
              </button>
            </div>
          </div>
        </div>
      </Card>

      <!-- Recent Orders -->
      <Card class="space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-sm text-slate-900">آخر الطلبات</h3>
          <router-link to="/agency/orders" class="text-xs text-amber-600 font-bold hover:underline">عرض الكل</router-link>
        </div>

        <div v-if="orders.length === 0" class="text-center text-slate-400 text-sm py-8">
          لا توجد طلبات بعد. أنشئ أول حجز لك.
        </div>

        <DataTable v-else :columns="['رقم الطلب', 'التاريخ', 'الحالة']">
          <tr
            v-for="order in orders.slice(0, 5)"
            :key="order.id"
            class="hover:bg-slate-50 transition cursor-pointer"
            @click="$router.push(`/agency/orders/${order.id}`)"
          >
            <td class="p-3 font-mono font-bold text-slate-700">{{ order.order_number }}</td>
            <td class="p-3 text-slate-500">{{ formatDate(order.created_at) }}</td>
            <td class="p-3">
              <Badge :color="statusColor(order.status?.name)">{{ order.status?.label }}</Badge>
            </td>
          </tr>
        </DataTable>
      </Card>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/lib/api'
import { useRouter } from 'vue-router'
import { RefreshCw, Wallet, ClipboardList, CreditCard, PlusCircle, PenLine, Trash2 } from 'lucide-vue-next'
import Card from '@/components/Card.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatTile from '@/components/StatTile.vue'
import Badge from '@/components/Badge.vue'
import LoadingState from '@/components/LoadingState.vue'
import DataTable from '@/components/DataTable.vue'
import Button from '@/components/Button.vue'
import { formatPoints } from '@/utils/points'

const router = useRouter()
const wallet = ref(null)
const orders = ref([])
const drafts = ref([])
const loading = ref(true)

const activeOrders = computed(() =>
  orders.value.filter(o => ['pending_pricing', 'pricing_sent', 'approved'].includes(o.status?.name)).length
)

const loadData = async () => {
  loading.value = true
  try {
    const [walletRes, ordersRes, draftsRes] = await Promise.all([
      api.get('/wallets'),
      api.get('/orders'),
      api.get('/booking-drafts'),
    ])
    wallet.value = walletRes.data
    orders.value = ordersRes.data.data || ordersRes.data
    drafts.value = draftsRes.data.drafts || []
  } catch (err) {
    console.error('Failed to load dashboard', err)
  } finally {
    loading.value = false
  }
}

onMounted(loadData)

function resumeDraft(draft) {
  router.push({
    path: `/agency/flight-booking/${draft.offer_data?.offer_id || draft.offer_id}`,
    query: { draft: draft.id },
  })
}

async function removeDraft(id) {
  try {
    await api.delete(`/booking-drafts/${id}`)
    drafts.value = drafts.value.filter(d => d.id !== id)
  } catch {
    // silent
  }
}

const formatDate = (date) => new Date(date).toLocaleDateString('ar-EG')

const statusColor = (status) => {
  const colors = {
    pending_pricing: 'amber',
    pricing_sent: 'blue',
    approved: 'emerald',
    confirmed: 'purple',
  }
  return colors[status] || 'slate'
}
</script>
