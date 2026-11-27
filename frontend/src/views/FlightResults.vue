<template>
  <div class="bg-slate-100 text-slate-800 min-h-screen flex flex-col antialiased" dir="rtl" style="font-family: 'Cairo', sans-serif;">

    <!-- Header -->
    <header class="bg-[#0f172a] text-white py-2.5 sm:py-3 px-3 sm:px-4 md:px-8 flex items-center justify-between gap-2 shadow-md">
      <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
        <span class="hidden sm:block text-slate-300 text-xs font-semibold truncate max-w-[160px]">{{ authStore.user?.name }}</span>
        <button @click="logout" class="bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold px-2.5 sm:px-4 py-2 rounded-xl text-[11px] sm:text-sm border border-slate-700 transition whitespace-nowrap">
          تسجيل الخروج
        </button>
        <router-link to="/agency/dashboard" class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold px-3 sm:px-5 py-2 rounded-xl text-[11px] sm:text-sm transition shadow-sm whitespace-nowrap">
          لوحة التحكم
        </router-link>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <div class="text-right min-w-0">
          <h1 class="text-base sm:text-2xl font-black tracking-wide text-amber-500 leading-tight whitespace-nowrap truncate">برق</h1>
          <p class="hidden sm:block text-[9px] text-slate-400 font-light -mt-1 whitespace-nowrap">B2B Travel & Tourism Portal</p>
        </div>
        <div class="bg-amber-500 text-slate-900 p-1.5 rounded-lg flex items-center justify-center shrink-0">
          <BarqLogo class="w-5 h-5 sm:w-6 sm:h-6" />
        </div>
      </div>
    </header>

    <!-- Search summary bar -->
    <div class="bg-[#0f172a] border-t border-slate-800 px-4 md:px-8 py-3">
      <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 flex-wrap text-sm">
          <div class="flex items-center gap-2 bg-white/10 rounded-xl px-3 py-2">
            <PlaneTakeoff class="w-4 h-4 text-amber-400" />
            <span class="font-bold text-white">{{ displayOrigin }}</span>
            <ArrowLeftRight class="w-3 h-3 text-slate-500" />
            <span class="font-bold text-white">{{ displayDestination }}</span>
          </div>
          <div class="flex items-center gap-2 bg-white/10 rounded-xl px-3 py-2">
            <Calendar class="w-4 h-4 text-amber-400" />
            <span class="text-slate-300 text-xs font-bold">{{ query.departure_date }}</span>
            <template v-if="query.return_date">
              <span class="text-slate-500 text-xs">—</span>
              <span class="text-slate-300 text-xs font-bold">{{ query.return_date }}</span>
            </template>
          </div>
          <div class="flex items-center gap-2 bg-white/10 rounded-xl px-3 py-2">
            <Users class="w-4 h-4 text-amber-400" />
            <span class="text-slate-300 text-xs font-bold">{{ query.passengers }} مسافر</span>
            <span class="text-slate-500 text-xs">·</span>
            <span class="text-slate-300 text-xs font-bold">{{ cabinLabel }}</span>
          </div>
          <div class="bg-white/10 rounded-xl px-3 py-2">
            <span class="text-xs font-bold" :class="query.trip_type === 'roundtrip' ? 'text-amber-400' : 'text-sky-400'">
              {{ query.trip_type === 'roundtrip' ? 'ذهاب وعودة' : 'ذهاب فقط' }}
            </span>
          </div>
        </div>
        <router-link to="/agency" class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold px-4 py-2 rounded-xl text-xs transition flex items-center gap-1.5">
          <Search class="w-3.5 h-3.5" />
          بحث جديد
        </router-link>
      </div>
    </div>

    <!-- Main content -->
    <div class="flex-1">
      <div class="max-w-7xl mx-auto px-4 md:px-6 py-6">

        <!-- Loading state -->
        <div v-if="searching" class="space-y-3 max-w-4xl mx-auto">
          <div class="text-center py-4">
            <div class="inline-flex items-center gap-3 bg-white rounded-2xl px-6 py-4 shadow-sm border border-slate-200">
              <svg class="animate-spin w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
              <span class="text-sm font-bold text-slate-700">جارٍ البحث عن أفضل العروض...</span>
            </div>
          </div>
          <div v-for="i in 5" :key="i" class="bg-white border border-slate-200/80 rounded-2xl p-4 animate-pulse">
            <div class="flex items-center justify-between gap-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-slate-200 rounded-xl"></div>
                <div class="space-y-2">
                  <div class="h-3.5 bg-slate-200 rounded-full w-28"></div>
                  <div class="h-2.5 bg-slate-200/70 rounded-full w-36"></div>
                </div>
              </div>
              <div class="space-y-2">
                <div class="h-4 bg-slate-200 rounded-full w-20 ms-auto"></div>
                <div class="h-2.5 bg-slate-200/70 rounded-full w-24 ms-auto"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Error -->
        <div v-else-if="searchError" class="max-w-2xl mx-auto">
          <div class="bg-red-50 border border-red-200 rounded-2xl p-6 text-center space-y-3">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto">
              <AlertCircle class="w-6 h-6 text-red-500" />
            </div>
            <p class="text-sm font-bold text-red-700">{{ searchError }}</p>
            <router-link to="/agency" class="inline-flex items-center gap-1.5 bg-red-600 hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-xl text-xs transition">
              <Search class="w-3.5 h-3.5" />
              حاول بحث جديد
            </router-link>
          </div>
        </div>

        <!-- No results -->
        <div v-else-if="!results.length" class="max-w-2xl mx-auto">
          <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center space-y-3">
            <div class="w-14 h-14 bg-slate-100 rounded-full flex items-center justify-center mx-auto">
              <PlaneTakeoff class="w-7 h-7 text-slate-400" />
            </div>
            <p class="text-sm font-bold text-slate-700">لا توجد عروض متاحة على هذا المسار حاليًا</p>
            <p class="text-xs text-slate-500">جرّب مسارًا آخر مثل CAI → JED أو KRT → DXB</p>
            <router-link to="/agency" class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold px-5 py-2.5 rounded-xl text-xs transition">
              <Search class="w-3.5 h-3.5" />
              بحث جديد
            </router-link>
          </div>
        </div>

        <!-- Results with filters -->
        <div v-else class="flex gap-6 items-start">

          <!-- Sidebar filters (desktop) -->
          <aside class="hidden lg:block w-72 shrink-0 space-y-4 sticky top-4">

            <!-- Filter header -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
              <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-1.5">
                  <SlidersHorizontal class="w-4 h-4 text-amber-500" />
                  تصفية النتائج
                </h3>
                <button @click="resetFilters" class="text-[10px] font-bold text-amber-600 hover:text-amber-700 transition">إعادة ضبط</button>
              </div>
              <p class="text-[11px] text-slate-500">{{ filteredResults.length }} من {{ results.length }} عرض</p>
            </div>

            <!-- Stops filter -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">عدد التوقفات</h4>
              <label v-for="opt in stopsOptions" :key="opt.value" class="flex items-center justify-between gap-2 cursor-pointer group">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.stops" :value="opt.value" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700 group-hover:text-slate-900">{{ opt.label }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ opt.count }}</span>
              </label>
            </div>

            <!-- Price range -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
              <h4 class="text-xs font-bold text-slate-700">نطاق السعر (نقطة)</h4>
              <div class="space-y-2">
                <input type="range" v-model.number="filters.maxPrice" :min="priceRange.min" :max="priceRange.max" :step="10" class="w-full accent-amber-500 h-1.5" />
                <div class="flex items-center justify-between text-[10px] text-slate-500 font-mono">
                  <span>{{ formatPoints(priceRange.min) }}</span>
                  <span class="font-bold text-amber-600">حتى {{ formatPoints(filters.maxPrice) }}</span>
                </div>
              </div>
            </div>

            <!-- Departure time -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">وقت المغادرة</h4>
              <label v-for="opt in timeOptions" :key="opt.value" class="flex items-center justify-between gap-2 cursor-pointer group">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.departureTime" :value="opt.value" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700 group-hover:text-slate-900">{{ opt.icon }} {{ opt.label }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ opt.count }}</span>
              </label>
            </div>

            <!-- Duration -->
            <div v-if="durationRange.max > 0" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
              <h4 class="text-xs font-bold text-slate-700">أقصى مدة رحلة</h4>
              <input type="range" v-model.number="filters.maxDuration" :min="durationRange.min" :max="durationRange.max" :step="30" class="w-full accent-amber-500 h-1.5" />
              <div class="flex items-center justify-between text-[10px] text-slate-500 font-mono">
                <span>{{ formatDuration(durationRange.min) }}</span>
                <span class="font-bold text-amber-600">حتى {{ formatDuration(filters.maxDuration) }}</span>
              </div>
            </div>

            <!-- Baggage -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">الأمتعة</h4>
              <label v-for="opt in baggageOptions" :key="opt.value" class="flex items-center justify-between gap-2 cursor-pointer group">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.baggage" :value="opt.value" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700 group-hover:text-slate-900">{{ opt.label }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ opt.count }}</span>
              </label>
            </div>

            <!-- Airlines -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">شركات الطيران</h4>
              <label v-for="a in uniqueAirlines" :key="a.name" class="flex items-center justify-between gap-2 cursor-pointer group">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.airlines" :value="a.name" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700 group-hover:text-slate-900">{{ a.name }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ a.count }}</span>
              </label>
            </div>
          </aside>

          <!-- Results column -->
          <div class="flex-1 min-w-0 space-y-3">

            <!-- Sort bar + mobile filter toggle -->
            <div class="bg-white rounded-2xl border border-slate-200 px-4 py-3 flex items-center justify-between gap-3">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[11px] font-bold text-slate-500">ترتيب:</span>
                <button v-for="s in sortOptions" :key="s.value" @click="sortBy = s.value"
                  class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition"
                  :class="sortBy === s.value ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300'"
                >{{ s.label }}</button>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-[11px] font-bold text-slate-500">{{ filteredResults.length }} عرض</span>
                <button @click="showMobileFilters = true" class="lg:hidden bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 rounded-xl transition">
                  <SlidersHorizontal class="w-4 h-4" />
                </button>
              </div>
            </div>

            <!-- Expired banner -->
            <div v-if="expiredBanner" class="flex items-center justify-between gap-2 bg-amber-50 border border-amber-300 rounded-xl px-4 py-2.5 text-xs">
              <span class="text-amber-800 font-semibold">انتهت صلاحية العرض السابق — تم تحديث النتائج بأحدث الأسعار المتاحة</span>
              <button @click="expiredBanner = false" class="text-amber-500 hover:text-amber-700 font-bold shrink-0">✕</button>
            </div>

            <!-- No filtered results -->
            <div v-if="filteredResults.length === 0 && results.length > 0" class="bg-white border border-slate-200 rounded-2xl p-6 text-center space-y-2">
              <p class="text-sm font-bold text-slate-700">لا توجد نتائج تطابق الفلاتر المحددة</p>
              <button @click="resetFilters" class="text-xs font-bold text-amber-600 hover:text-amber-700">إعادة ضبط الفلاتر</button>
            </div>

            <!-- Result cards -->
            <div
              v-for="r in paginatedResults"
              :key="r.offer_id"
              class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden hover:shadow-md transition-shadow"
            >
              <!-- Card header: airline + price + book button -->
              <div class="flex flex-wrap items-center justify-between gap-4 px-5 pt-5 pb-3">
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center shrink-0">
                    <PlaneTakeoff class="w-6 h-6" />
                  </div>
                  <div>
                    <p class="font-extrabold text-base text-slate-900">{{ r.airline }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">
                      {{ r.cabin_class }}
                      <span v-if="r.outbound?.segments?.[0]?.flight_number" class="font-mono"> · {{ r.outbound.segments[0].flight_number }}</span>
                    </p>
                  </div>
                </div>
                <div class="flex items-center gap-4">
                  <div class="text-left">
                    <p class="text-xl font-black text-emerald-600 font-mono">{{ formatPoints(r.total_price_sar) }}</p>
                    <template v-if="rate.agency_commission_amount > 0">
                      <p class="text-xs text-sky-600 font-bold font-mono">+ {{ formatPoints(rate.agency_commission_amount) }} عمولة</p>
                      <p class="text-sm font-black text-slate-700 font-mono">= {{ formatPoints(r.total_price_sar + rate.agency_commission_amount) }} للعميل</p>
                    </template>
                    <p class="text-xs text-slate-400 font-mono">{{ r.duffel_total_amount }} {{ r.duffel_total_currency }}</p>
                  </div>
                  <button
                    @click="openBooking(r)"
                    class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold px-5 py-2.5 rounded-xl text-sm whitespace-nowrap transition shadow-sm"
                  >
                    احجز الآن
                  </button>
                </div>
              </div>

              <!-- Flight segments -->
              <div class="px-5 pb-4 space-y-3">
                <!-- Outbound -->
                <div v-if="r.outbound" class="flex items-center gap-3">
                  <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-lg shrink-0">ذهاب</span>
                  <div class="flex items-center gap-2 flex-wrap flex-1 min-w-0">
                    <template v-for="(seg, si) in r.outbound.segments" :key="'o'+si">
                      <div class="flex items-center gap-1.5">
                        <span class="font-black text-base text-slate-900">{{ seg.departure_airport }}</span>
                        <span class="text-slate-500 font-mono text-sm font-semibold">{{ formatTime(seg.departure_time_local) }}</span>
                      </div>
                      <div class="flex flex-col items-center px-2">
                        <span class="text-xs text-slate-400 font-semibold">{{ formatDuration(seg.duration_minutes) }}</span>
                        <div class="w-12 border-t-2 border-dashed border-slate-300 my-0.5"></div>
                        <span v-if="seg.aircraft" class="text-[11px] text-slate-400">{{ seg.aircraft }}</span>
                      </div>
                      <div class="flex items-center gap-1.5">
                        <span class="font-black text-base text-slate-900">{{ seg.arrival_airport }}</span>
                        <span class="text-slate-500 font-mono text-sm font-semibold">{{ formatTime(seg.arrival_time_local) }}</span>
                      </div>
                      <span v-if="si < r.outbound.segments.length - 1" class="text-amber-500 text-xs font-bold px-1.5 bg-amber-50 rounded-md py-0.5">توقف</span>
                    </template>
                  </div>
                  <span v-if="r.outbound_stops === 0" class="text-emerald-600 font-bold text-xs bg-emerald-50 px-2 py-1 rounded-lg shrink-0">مباشرة</span>
                  <span v-else class="text-amber-600 font-bold text-xs bg-amber-50 px-2 py-1 rounded-lg shrink-0">{{ r.outbound_stops }} توقف</span>
                </div>
                <!-- Inbound -->
                <div v-if="r.inbound" class="flex items-center gap-3">
                  <span class="text-xs font-bold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg shrink-0">عودة</span>
                  <div class="flex items-center gap-2 flex-wrap flex-1 min-w-0">
                    <template v-for="(seg, si) in r.inbound.segments" :key="'i'+si">
                      <div class="flex items-center gap-1.5">
                        <span class="font-black text-base text-slate-900">{{ seg.departure_airport }}</span>
                        <span class="text-slate-500 font-mono text-sm font-semibold">{{ formatTime(seg.departure_time_local) }}</span>
                      </div>
                      <div class="flex flex-col items-center px-2">
                        <span class="text-xs text-slate-400 font-semibold">{{ formatDuration(seg.duration_minutes) }}</span>
                        <div class="w-12 border-t-2 border-dashed border-slate-300 my-0.5"></div>
                        <span v-if="seg.aircraft" class="text-[11px] text-slate-400">{{ seg.aircraft }}</span>
                      </div>
                      <div class="flex items-center gap-1.5">
                        <span class="font-black text-base text-slate-900">{{ seg.arrival_airport }}</span>
                        <span class="text-slate-500 font-mono text-sm font-semibold">{{ formatTime(seg.arrival_time_local) }}</span>
                      </div>
                      <span v-if="si < r.inbound.segments.length - 1" class="text-amber-500 text-xs font-bold px-1.5 bg-amber-50 rounded-md py-0.5">توقف</span>
                    </template>
                  </div>
                  <span v-if="r.inbound_stops === 0" class="text-emerald-600 font-bold text-xs bg-emerald-50 px-2 py-1 rounded-lg shrink-0">مباشرة</span>
                  <span v-else class="text-amber-600 font-bold text-xs bg-amber-50 px-2 py-1 rounded-lg shrink-0">{{ r.inbound_stops }} توقف</span>
                </div>
              </div>

              <!-- Bottom info bar -->
              <div class="bg-slate-50 border-t border-slate-100 px-5 py-2.5 flex flex-wrap items-center gap-4 text-xs text-slate-500">
                <span v-if="r.duration_minutes" class="flex items-center gap-1.5 font-semibold">
                  <Clock class="w-3.5 h-3.5" /> {{ formatDuration(r.duration_minutes) }} إجمالي
                </span>
                <span class="flex items-center gap-1.5 font-semibold">
                  <Users class="w-3.5 h-3.5" /> {{ r.passengers }} مسافر
                </span>
                <template v-if="r.baggage?.length">
                  <span v-for="(b, bi) in r.baggage" :key="bi" class="flex items-center gap-1.5 font-semibold">
                    <Luggage class="w-3.5 h-3.5" />
                    {{ b.quantity }}x {{ b.type === 'checked' ? 'أمتعة' : 'يدوية' }}
                  </span>
                </template>
                <span v-else class="flex items-center gap-1.5 text-red-400 font-semibold">
                  <Luggage class="w-3.5 h-3.5" /> بدون أمتعة
                </span>
                <span class="flex items-center gap-1.5 font-semibold">
                  {{ r.passengers }} مسافر × {{ formatPoints(r.unit_price_sar) }}
                </span>
              </div>
            </div>

            <!-- Pagination -->
            <div v-if="totalPages > 1" class="flex items-center justify-center gap-1 pt-2">
              <button
                @click="currentPage = currentPage - 1"
                :disabled="currentPage === 1"
                class="w-8 h-8 rounded-lg text-xs font-bold flex items-center justify-center transition"
                :class="currentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-100'"
              >›</button>
              <button
                v-for="page in visiblePages"
                :key="page"
                @click="currentPage = page"
                class="w-8 h-8 rounded-lg text-xs font-bold flex items-center justify-center transition"
                :class="page === currentPage ? 'bg-amber-500 text-slate-950' : 'text-slate-600 hover:bg-slate-100'"
              >{{ page }}</button>
              <button
                @click="currentPage = currentPage + 1"
                :disabled="currentPage === totalPages"
                class="w-8 h-8 rounded-lg text-xs font-bold flex items-center justify-center transition"
                :class="currentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-100'"
              >‹</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile filters drawer -->
    <Teleport to="body">
      <div v-if="showMobileFilters" class="fixed inset-0 z-50 flex lg:hidden" @click.self="showMobileFilters = false">
        <div class="absolute inset-0 bg-black/50" @click="showMobileFilters = false"></div>
        <div class="relative bg-white w-80 max-w-[85vw] h-full overflow-y-auto shadow-2xl mr-auto" dir="rtl">
          <div class="sticky top-0 bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between z-10">
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-1.5">
              <SlidersHorizontal class="w-4 h-4 text-amber-500" />
              تصفية النتائج
            </h3>
            <button @click="showMobileFilters = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold">✕</button>
          </div>
          <div class="p-4 space-y-5">
            <div class="flex items-center justify-between">
              <p class="text-[11px] text-slate-500">{{ filteredResults.length }} من {{ results.length }} عرض</p>
              <button @click="resetFilters" class="text-[10px] font-bold text-amber-600">إعادة ضبط</button>
            </div>

            <!-- Stops -->
            <div class="space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">عدد التوقفات</h4>
              <label v-for="opt in stopsOptions" :key="opt.value" class="flex items-center justify-between gap-2 cursor-pointer">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.stops" :value="opt.value" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700">{{ opt.label }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ opt.count }}</span>
              </label>
            </div>

            <!-- Price -->
            <div class="space-y-3">
              <h4 class="text-xs font-bold text-slate-700">نطاق السعر (نقطة)</h4>
              <input type="range" v-model.number="filters.maxPrice" :min="priceRange.min" :max="priceRange.max" :step="10" class="w-full accent-amber-500 h-1.5" />
              <div class="flex items-center justify-between text-[10px] text-slate-500 font-mono">
                <span>{{ formatPoints(priceRange.min) }}</span>
                <span class="font-bold text-amber-600">حتى {{ formatPoints(filters.maxPrice) }}</span>
              </div>
            </div>

            <!-- Departure time -->
            <div class="space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">وقت المغادرة</h4>
              <label v-for="opt in timeOptions" :key="opt.value" class="flex items-center justify-between gap-2 cursor-pointer">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.departureTime" :value="opt.value" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700">{{ opt.icon }} {{ opt.label }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ opt.count }}</span>
              </label>
            </div>

            <!-- Duration -->
            <div v-if="durationRange.max > 0" class="space-y-3">
              <h4 class="text-xs font-bold text-slate-700">أقصى مدة رحلة</h4>
              <input type="range" v-model.number="filters.maxDuration" :min="durationRange.min" :max="durationRange.max" :step="30" class="w-full accent-amber-500 h-1.5" />
              <div class="flex items-center justify-between text-[10px] text-slate-500 font-mono">
                <span>{{ formatDuration(durationRange.min) }}</span>
                <span class="font-bold text-amber-600">حتى {{ formatDuration(filters.maxDuration) }}</span>
              </div>
            </div>

            <!-- Baggage -->
            <div class="space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">الأمتعة</h4>
              <label v-for="opt in baggageOptions" :key="opt.value" class="flex items-center justify-between gap-2 cursor-pointer">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.baggage" :value="opt.value" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700">{{ opt.label }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ opt.count }}</span>
              </label>
            </div>

            <!-- Airlines -->
            <div class="space-y-2.5">
              <h4 class="text-xs font-bold text-slate-700">شركات الطيران</h4>
              <label v-for="a in uniqueAirlines" :key="a.name" class="flex items-center justify-between gap-2 cursor-pointer">
                <div class="flex items-center gap-2">
                  <input type="checkbox" v-model="filters.airlines" :value="a.name" class="w-3.5 h-3.5 rounded border-slate-300 text-amber-500 focus:ring-amber-400" />
                  <span class="text-[11px] font-semibold text-slate-700">{{ a.name }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-mono">{{ a.count }}</span>
              </label>
            </div>
          </div>
          <div class="sticky bottom-0 bg-white border-t border-slate-200 p-4">
            <button @click="showMobileFilters = false" class="w-full bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold py-3 rounded-xl text-sm transition">
              عرض {{ filteredResults.length }} نتيجة
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Footer -->
    <footer class="bg-[#0b132b] text-slate-300 text-xs border-t border-slate-800 pt-12 pb-6 mt-6">
      <div class="max-w-6xl mx-auto px-4 md:px-6 grid grid-cols-1 md:grid-cols-4 gap-8 pb-10 border-b border-slate-800/80">
        <div class="space-y-3">
          <div class="flex items-center gap-2">
            <div class="bg-amber-500 text-slate-900 p-1.5 rounded-lg flex items-center justify-center">
              <BarqLogo class="w-5 h-5" />
            </div>
            <h3 class="text-xl font-black text-amber-500">برق</h3>
          </div>
          <p class="text-slate-400 text-xs leading-relaxed">بوابة B2B لوكلاء السفر لإدارة طلبات الحجز، عروض الأسعار، والمحفظة الرقمية في مكان واحد.</p>
        </div>
        <div class="space-y-3">
          <h4 class="font-bold text-white text-sm">روابط سريعة</h4>
          <ul class="space-y-2 text-slate-400">
            <li><router-link to="/agency" class="hover:text-amber-400 transition">الصفحة الرئيسية</router-link></li>
            <li><router-link to="/agency/dashboard" class="hover:text-amber-400 transition">لوحة التحكم</router-link></li>
            <li><router-link to="/agency/orders" class="hover:text-amber-400 transition">الطلبات</router-link></li>
            <li><router-link to="/agency/wallet" class="hover:text-amber-400 transition">المحفظة</router-link></li>
          </ul>
        </div>
        <div class="space-y-3">
          <h4 class="font-bold text-white text-sm">الدعم والمساعدة</h4>
          <ul class="space-y-2 text-slate-400">
            <li><a href="#" class="hover:text-amber-400 transition">سياسة الاسترجاع والإلغاء</a></li>
            <li><a href="#" class="hover:text-amber-400 transition">الشروط والأحكام</a></li>
            <li><a href="#" class="hover:text-amber-400 transition">سياسة الخصوصية</a></li>
          </ul>
        </div>
        <div class="space-y-3">
          <h4 class="font-bold text-white text-sm">تواصل معنا</h4>
          <ul class="space-y-2 text-slate-400">
            <li class="flex items-center gap-2">
              <Mail class="w-4 h-4 text-amber-500" />
              <span class="font-mono">support@barqa.local</span>
            </li>
            <li class="flex items-center gap-2">
              <Clock class="w-4 h-4 text-amber-500" />
              <span>الدعم متاح لجميع الوكالات المسجلة</span>
            </li>
          </ul>
        </div>
      </div>
      <div class="max-w-6xl mx-auto px-4 md:px-6 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-slate-500">
        <p>© 2026 برق بزنس. جميع الحقوق محفوظة.</p>
      </div>
    </footer>

  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import { usePointRate } from '@/composables/usePointRate'
import BarqLogo from '@/components/BarqLogo.vue'
import {
  PlaneTakeoff, Mail, Clock, Search,
  ArrowLeftRight, Users, Luggage, Calendar, SlidersHorizontal, AlertCircle,
} from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { rate, loadRate } = usePointRate()

const query = computed(() => ({
  origin: route.query.origin || '',
  destination: route.query.destination || '',
  trip_type: route.query.trip_type || 'oneway',
  cabin: route.query.cabin || 'economy',
  passengers: Number(route.query.passengers) || 1,
  departure_date: route.query.departure_date || '',
  return_date: route.query.return_date || '',
  from_display: route.query.from_display || route.query.origin || '',
  to_display: route.query.to_display || route.query.destination || '',
}))

const displayOrigin = computed(() => query.value.from_display)
const displayDestination = computed(() => query.value.to_display)

const cabinLabel = computed(() => {
  const map = { economy: 'سياحية', premium_economy: 'سياحية مميزة', business: 'أعمال', first: 'أولى' }
  return map[query.value.cabin] || query.value.cabin
})

onMounted(() => {
  loadRate()
  runSearch()
})

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}

// --- Search ---
const searching = ref(false)
const searchError = ref('')
const results = ref([])
const expiredBanner = ref(false)

const runSearch = async () => {
  const q = query.value
  if (!q.origin || !q.destination || !q.departure_date) {
    searchError.value = 'بيانات البحث غير مكتملة'
    return
  }

  searching.value = true
  searchError.value = ''
  try {
    const params = {
      origin: q.origin,
      destination: q.destination,
      trip_type: q.trip_type,
      cabin: q.cabin,
      passengers: q.passengers,
      departure_date: q.departure_date,
    }
    if (q.trip_type === 'roundtrip' && q.return_date) {
      params.return_date = q.return_date
    }
    const response = await api.get('/flight-search', { params })
    results.value = response.data.results
    initFilters()
  } catch (err) {
    searchError.value = err.response?.data?.message || 'تعذر إتمام البحث، يرجى المحاولة مرة أخرى'
    results.value = []
  } finally {
    searching.value = false
  }
}

// --- Filters ---
const sortBy = ref('cheapest')
const showMobileFilters = ref(false)
const filters = ref({
  stops: [],
  airlines: [],
  maxPrice: 0,
  departureTime: [],
  maxDuration: 0,
  baggage: [],
})

const sortOptions = [
  { value: 'cheapest', label: 'الأرخص' },
  { value: 'fastest', label: 'الأسرع' },
  { value: 'best', label: 'الأفضل' },
]

const getDepartureHour = (r) => {
  const time = r.outbound?.segments?.[0]?.departure_time_local
  if (!time) return 12
  return parseInt(time.slice(11, 13), 10)
}

const getTimePeriod = (hour) => {
  if (hour >= 0 && hour < 6) return 'night'
  if (hour >= 6 && hour < 12) return 'morning'
  if (hour >= 12 && hour < 18) return 'afternoon'
  return 'evening'
}

const getMaxStops = (r) => Math.max(r.outbound_stops ?? 0, r.inbound_stops ?? 0)
const hasBaggage = (r) => r.baggage?.some(b => b.type === 'checked') ?? false

const priceRange = computed(() => {
  if (!results.value.length) return { min: 0, max: 1000 }
  const prices = results.value.map(r => r.total_price_sar)
  return { min: Math.floor(Math.min(...prices)), max: Math.ceil(Math.max(...prices)) }
})

const durationRange = computed(() => {
  const durations = results.value.filter(r => r.duration_minutes).map(r => r.duration_minutes)
  if (!durations.length) return { min: 0, max: 0 }
  return { min: Math.min(...durations), max: Math.max(...durations) }
})

const uniqueAirlines = computed(() => {
  const map = {}
  results.value.forEach(r => { map[r.airline] = (map[r.airline] || 0) + 1 })
  return Object.entries(map).sort((a, b) => b[1] - a[1]).map(([name, count]) => ({ name, count }))
})

const stopsOptions = computed(() => {
  const counts = { 0: 0, 1: 0, 2: 0 }
  results.value.forEach(r => {
    const max = getMaxStops(r)
    if (max === 0) counts[0]++
    else if (max === 1) counts[1]++
    else counts[2]++
  })
  return [
    { value: 0, label: 'مباشرة', count: counts[0] },
    { value: 1, label: 'توقف واحد', count: counts[1] },
    { value: 2, label: 'توقفان أو أكثر', count: counts[2] },
  ].filter(o => o.count > 0)
})

const timeOptions = computed(() => {
  const counts = { morning: 0, afternoon: 0, evening: 0, night: 0 }
  results.value.forEach(r => { counts[getTimePeriod(getDepartureHour(r))]++ })
  return [
    { value: 'morning', label: 'صباحاً (6-12)', icon: '🌅', count: counts.morning },
    { value: 'afternoon', label: 'ظهراً (12-18)', icon: '☀️', count: counts.afternoon },
    { value: 'evening', label: 'مساءً (18-24)', icon: '🌆', count: counts.evening },
    { value: 'night', label: 'ليلاً (0-6)', icon: '🌙', count: counts.night },
  ].filter(o => o.count > 0)
})

const baggageOptions = computed(() => {
  let withBag = 0, withoutBag = 0
  results.value.forEach(r => { hasBaggage(r) ? withBag++ : withoutBag++ })
  return [
    { value: 'with', label: 'مع أمتعة مسجلة', count: withBag },
    { value: 'without', label: 'بدون أمتعة', count: withoutBag },
  ].filter(o => o.count > 0)
})

const initFilters = () => {
  filters.value = {
    stops: [],
    airlines: [],
    maxPrice: priceRange.value.max,
    departureTime: [],
    maxDuration: durationRange.value.max || 9999,
    baggage: [],
  }
}

const resetFilters = () => {
  initFilters()
  sortBy.value = 'cheapest'
}

const filteredResults = computed(() => {
  let list = [...results.value]

  if (filters.value.stops.length) {
    list = list.filter(r => {
      const max = getMaxStops(r)
      return filters.value.stops.some(s => (s === 2 ? max >= 2 : max === s))
    })
  }

  if (filters.value.airlines.length) {
    list = list.filter(r => filters.value.airlines.includes(r.airline))
  }

  if (filters.value.maxPrice < priceRange.value.max) {
    list = list.filter(r => r.total_price_sar <= filters.value.maxPrice)
  }

  if (filters.value.departureTime.length) {
    list = list.filter(r => filters.value.departureTime.includes(getTimePeriod(getDepartureHour(r))))
  }

  if (filters.value.maxDuration < (durationRange.value.max || 9999)) {
    list = list.filter(r => !r.duration_minutes || r.duration_minutes <= filters.value.maxDuration)
  }

  if (filters.value.baggage.length) {
    list = list.filter(r => {
      const has = hasBaggage(r)
      return (filters.value.baggage.includes('with') && has) || (filters.value.baggage.includes('without') && !has)
    })
  }

  if (sortBy.value === 'cheapest') {
    list.sort((a, b) => a.total_price_sar - b.total_price_sar)
  } else if (sortBy.value === 'fastest') {
    list.sort((a, b) => (a.duration_minutes || 9999) - (b.duration_minutes || 9999))
  } else if (sortBy.value === 'best') {
    const maxP = priceRange.value.max || 1
    const maxD = durationRange.value.max || 1
    list.sort((a, b) => {
      const scoreA = (a.total_price_sar / maxP) * 0.6 + ((a.duration_minutes || 9999) / maxD) * 0.4
      const scoreB = (b.total_price_sar / maxP) * 0.6 + ((b.duration_minutes || 9999) / maxD) * 0.4
      return scoreA - scoreB
    })
  }

  return list
})

// --- Pagination ---
const currentPage = ref(1)
const perPage = 15
const totalPages = computed(() => Math.ceil(filteredResults.value.length / perPage))
const paginatedResults = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredResults.value.slice(start, start + perPage)
})
const visiblePages = computed(() => {
  const pages = []
  const total = totalPages.value
  const cur = currentPage.value
  let start = Math.max(1, cur - 2)
  let end = Math.min(total, start + 4)
  start = Math.max(1, end - 4)
  for (let i = start; i <= end; i++) pages.push(i)
  return pages
})

watch([() => filters.value, sortBy], () => { currentPage.value = 1 }, { deep: true })

// --- Booking ---
const openBooking = (result) => {
  router.push({
    name: 'agency.flight-booking',
    params: { offerId: result.offer_id },
    query: {
      origin: query.value.origin,
      destination: query.value.destination,
      from_display: query.value.from_display,
      to_display: query.value.to_display,
      trip_type: query.value.trip_type,
      cabin: query.value.cabin,
      passengers: query.value.passengers,
      departure_date: query.value.departure_date,
      return_date: query.value.return_date || undefined,
      offer_data: JSON.stringify(result),
    },
  })
}

const formatPoints = (value) =>
  new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0) + ' نقطة'

const formatDuration = (minutes) => {
  if (!minutes) return ''
  const h = Math.floor(minutes / 60)
  const m = minutes % 60
  if (h === 0) return `${m} دقيقة`
  if (m === 0) return `${h} ساعة`
  return `${h} ساعة ${m} دقيقة`
}

const formatTime = (iso) => {
  if (!iso) return ''
  return iso.replace('T', ' ').slice(11, 16)
}
</script>
