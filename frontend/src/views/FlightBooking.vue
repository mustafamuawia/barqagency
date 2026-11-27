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

    <!-- Progress Steps -->
    <div class="bg-white border-b border-slate-200 shadow-sm">
      <div class="max-w-5xl mx-auto px-4 py-3">
        <div class="flex items-center justify-between gap-1">
          <template v-for="(step, idx) in steps" :key="idx">
            <button
              @click="goToStep(idx)"
              :disabled="idx > maxReachedStep || currentStep === 5"
              class="flex items-center gap-1.5 group transition-all"
              :class="idx <= maxReachedStep && currentStep !== 5 ? 'cursor-pointer' : 'cursor-default'"
            >
              <span
                class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs font-bold border-2 transition-all shrink-0"
                :class="stepCircleClass(idx)"
              >
                <CheckCircle2 v-if="idx < currentStep" class="w-4 h-4" />
                <span v-else>{{ idx + 1 }}</span>
              </span>
              <span
                class="hidden sm:block text-[11px] font-bold transition-colors whitespace-nowrap"
                :class="idx === currentStep ? 'text-amber-600' : idx < currentStep ? 'text-emerald-600' : 'text-slate-400'"
              >{{ step }}</span>
            </button>
            <div v-if="idx < steps.length - 1" class="flex-1 h-0.5 mx-1 rounded-full transition-colors" :class="idx < currentStep ? 'bg-emerald-400' : 'bg-slate-200'"></div>
          </template>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1">
      <div class="max-w-6xl mx-auto px-4 md:px-6 py-6">

        <!-- Loading -->
        <div v-if="initialLoading" class="max-w-2xl mx-auto py-12">
          <div class="text-center space-y-3">
            <div class="inline-flex items-center gap-3 bg-white rounded-2xl px-6 py-4 shadow-sm border border-slate-200">
              <svg class="animate-spin w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
              <span class="text-sm font-bold text-slate-700">جارٍ تحميل تفاصيل العرض...</span>
            </div>
          </div>
        </div>

        <!-- Error -->
        <div v-else-if="fatalError" class="max-w-2xl mx-auto py-12">
          <div class="bg-red-50 border border-red-200 rounded-2xl p-6 text-center space-y-3">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto">
              <AlertCircle class="w-6 h-6 text-red-500" />
            </div>
            <p class="text-sm font-bold text-red-700">{{ fatalError }}</p>
            <router-link to="/agency" class="inline-flex items-center gap-1.5 bg-red-600 hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-xl text-xs transition">
              <Search class="w-3.5 h-3.5" />
              بحث جديد
            </router-link>
          </div>
        </div>

        <!-- Two-column layout -->
        <div v-else class="space-y-4">
          <!-- Expiry warning -->
          <div v-if="offerExpired" class="flex items-center justify-between gap-3 bg-amber-50 border border-amber-300 rounded-xl px-4 py-3 text-xs max-w-6xl">
            <span class="text-amber-800 font-semibold">قد تكون صلاحية هذا العرض قد انتهت — الأسعار قد تتغير عند تأكيد الحجز. يمكنك المتابعة أو البحث عن عرض جديد.</span>
            <router-link to="/agency" class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold px-3 py-1.5 rounded-lg whitespace-nowrap transition text-[11px]">بحث جديد</router-link>
          </div>
        <div class="flex flex-col lg:flex-row gap-6 items-start">

          <!-- Main column -->
          <div class="flex-1 min-w-0 space-y-4">

            <!-- Step 0: Flight Details -->
            <div v-if="currentStep === 0" class="space-y-4">
              <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="bg-gradient-to-l from-amber-50 to-white px-5 py-4 border-b border-slate-100">
                  <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <PlaneTakeoff class="w-5 h-5 text-amber-500" />
                    تفاصيل الرحلة
                  </h2>
                  <p class="text-[11px] text-slate-500 mt-0.5">تأكد من تفاصيل الرحلة قبل المتابعة</p>
                </div>
                <div class="p-5 space-y-4">
                  <!-- Outbound -->
                  <div v-if="offer.outbound">
                    <div class="flex items-center gap-2 mb-3">
                      <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-lg">ذهاب</span>
                      <span v-if="offer.outbound_stops === 0" class="text-emerald-600 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-lg">مباشرة</span>
                      <span v-else class="text-amber-600 font-bold text-[11px] bg-amber-50 px-2 py-0.5 rounded-lg">{{ offer.outbound_stops }} توقف</span>
                    </div>
                    <div v-for="(seg, si) in offer.outbound.segments" :key="'o'+si" class="flex items-center gap-4 py-3" :class="si > 0 ? 'border-t border-dashed border-slate-200' : ''">
                      <div class="text-right min-w-[70px]">
                        <p class="font-black text-lg text-slate-900">{{ seg.departure_airport }}</p>
                        <p class="text-xs text-slate-500 font-mono font-semibold">{{ formatTime(seg.departure_time_local) }}</p>
                        <p v-if="seg.departure_city" class="text-[10px] text-slate-400">{{ seg.departure_city }}</p>
                      </div>
                      <div class="flex flex-col items-center flex-1 px-2">
                        <span class="text-[10px] text-slate-400 font-semibold mb-1">{{ formatDuration(seg.duration_minutes) }}</span>
                        <div class="w-full border-t-2 border-dashed border-slate-300 relative">
                          <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white px-1">
                            <Plane class="w-3.5 h-3.5 text-amber-500 rotate-[-90deg]" />
                          </div>
                        </div>
                        <span v-if="seg.flight_number" class="text-[10px] text-slate-500 font-mono font-bold mt-1">{{ seg.flight_number }}</span>
                        <span v-if="seg.aircraft" class="text-[10px] text-slate-400">{{ seg.aircraft }}</span>
                      </div>
                      <div class="text-right min-w-[70px]">
                        <p class="font-black text-lg text-slate-900">{{ seg.arrival_airport }}</p>
                        <p class="text-xs text-slate-500 font-mono font-semibold">{{ formatTime(seg.arrival_time_local) }}</p>
                        <p v-if="seg.arrival_city" class="text-[10px] text-slate-400">{{ seg.arrival_city }}</p>
                      </div>
                    </div>
                  </div>
                  <!-- Inbound -->
                  <div v-if="offer.inbound" class="border-t border-slate-200 pt-4">
                    <div class="flex items-center gap-2 mb-3">
                      <span class="text-xs font-bold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">عودة</span>
                      <span v-if="offer.inbound_stops === 0" class="text-emerald-600 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-lg">مباشرة</span>
                      <span v-else class="text-amber-600 font-bold text-[11px] bg-amber-50 px-2 py-0.5 rounded-lg">{{ offer.inbound_stops }} توقف</span>
                    </div>
                    <div v-for="(seg, si) in offer.inbound.segments" :key="'i'+si" class="flex items-center gap-4 py-3" :class="si > 0 ? 'border-t border-dashed border-slate-200' : ''">
                      <div class="text-right min-w-[70px]">
                        <p class="font-black text-lg text-slate-900">{{ seg.departure_airport }}</p>
                        <p class="text-xs text-slate-500 font-mono font-semibold">{{ formatTime(seg.departure_time_local) }}</p>
                      </div>
                      <div class="flex flex-col items-center flex-1 px-2">
                        <span class="text-[10px] text-slate-400 font-semibold mb-1">{{ formatDuration(seg.duration_minutes) }}</span>
                        <div class="w-full border-t-2 border-dashed border-slate-300 relative">
                          <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white px-1">
                            <Plane class="w-3.5 h-3.5 text-sky-500 rotate-[90deg]" />
                          </div>
                        </div>
                        <span v-if="seg.flight_number" class="text-[10px] text-slate-500 font-mono font-bold mt-1">{{ seg.flight_number }}</span>
                      </div>
                      <div class="text-right min-w-[70px]">
                        <p class="font-black text-lg text-slate-900">{{ seg.arrival_airport }}</p>
                        <p class="text-xs text-slate-500 font-mono font-semibold">{{ formatTime(seg.arrival_time_local) }}</p>
                      </div>
                    </div>
                  </div>
                  <!-- Bottom info -->
                  <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-wrap gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5 font-semibold"><Clock class="w-3.5 h-3.5" /> {{ formatDuration(offer.duration_minutes) }} إجمالي</span>
                    <span class="flex items-center gap-1.5 font-semibold"><Users class="w-3.5 h-3.5" /> {{ offer.passengers }} مسافر</span>
                    <span class="flex items-center gap-1.5 font-semibold">{{ offer.cabin_class }}</span>
                    <template v-if="offer.baggage?.length">
                      <span v-for="(b, bi) in offer.baggage" :key="bi" class="flex items-center gap-1.5 font-semibold">
                        <Luggage class="w-3.5 h-3.5" /> {{ b.quantity }}x {{ b.type === 'checked' ? 'أمتعة مسجلة' : 'حقيبة يدوية' }}
                      </span>
                    </template>
                    <span v-else class="flex items-center gap-1.5 text-red-400 font-semibold"><Luggage class="w-3.5 h-3.5" /> بدون أمتعة مسجلة</span>
                  </div>
                  <!-- Fare conditions -->
                  <div v-if="offerExtras.conditions" class="border border-slate-200 rounded-xl p-3 space-y-2">
                    <p class="text-[11px] font-bold text-slate-600">شروط السعر</p>
                    <div v-if="offerExtras.conditions.change_before_departure" class="text-[11px] text-slate-500">
                      <span class="font-semibold">التغيير: </span>
                      <span :class="offerExtras.conditions.change_before_departure.allowed ? 'text-emerald-600' : 'text-red-500'">
                        {{ offerExtras.conditions.change_before_departure.allowed ? 'مسموح' : 'غير مسموح' }}
                        <template v-if="offerExtras.conditions.change_before_departure.penalty_amount"> ({{ offerExtras.conditions.change_before_departure.penalty_amount }} {{ offerExtras.conditions.change_before_departure.penalty_currency }})</template>
                      </span>
                    </div>
                    <div v-if="offerExtras.conditions.refund_before_departure" class="text-[11px] text-slate-500">
                      <span class="font-semibold">الاسترجاع: </span>
                      <span :class="offerExtras.conditions.refund_before_departure.allowed ? 'text-emerald-600' : 'text-red-500'">
                        {{ offerExtras.conditions.refund_before_departure.allowed ? 'مسموح' : 'غير مسموح' }}
                        <template v-if="offerExtras.conditions.refund_before_departure.penalty_amount"> ({{ offerExtras.conditions.refund_before_departure.penalty_amount }} {{ offerExtras.conditions.refund_before_departure.penalty_currency }})</template>
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Step 1: Passenger Information -->
            <div v-if="currentStep === 1" class="space-y-4">
              <div v-if="showErrors && !canProceed" class="bg-red-50 border border-red-200 rounded-xl px-4 py-2.5 flex items-center gap-2">
                <AlertCircle class="w-4 h-4 text-red-500 shrink-0" />
                <p class="text-xs text-red-700 font-semibold">يرجى تصحيح الأخطاء في بيانات المسافرين قبل المتابعة</p>
              </div>
              <div v-for="(p, i) in passengers" :key="i" class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="bg-gradient-to-l from-sky-50 to-white px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                  <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <User class="w-4 h-4 text-sky-500" />
                    مسافر {{ i + 1 }}
                    <span class="text-[10px] font-normal text-slate-400">— {{ offer.duffel_passengers?.[i]?.type === 'child' ? 'طفل' : offer.duffel_passengers?.[i]?.type === 'infant' ? 'رضيع' : 'بالغ' }}</span>
                  </h3>
                </div>
                <div class="p-5 space-y-3">
                  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">اللقب</label>
                      <select v-model="p.title" class="w-full border border-slate-200 rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400 bg-white">
                        <option value="mr">Mr</option>
                        <option value="ms">Ms</option>
                        <option value="mrs">Mrs</option>
                        <option value="miss">Miss</option>
                        <option value="dr">Dr</option>
                      </select>
                    </div>
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">الجنس</label>
                      <select v-model="p.gender" class="w-full border border-slate-200 rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400 bg-white">
                        <option value="m">ذكر</option>
                        <option value="f">أنثى</option>
                      </select>
                    </div>
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">الاسم الأول <span class="text-slate-400">(English)</span></label>
                      <input v-model="p.given_name" required placeholder="Mustafa" pattern="[a-zA-Z\s\-'.]+" dir="ltr" class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).given_name ? 'border-red-400 bg-red-50' : 'border-slate-200'" />
                      <p v-if="showErrors && passengerErrors(p).given_name" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).given_name }}</p>
                    </div>
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">اسم العائلة <span class="text-slate-400">(English)</span></label>
                      <input v-model="p.family_name" required placeholder="Ahmed" pattern="[a-zA-Z\s\-'.]+" dir="ltr" class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).family_name ? 'border-red-400 bg-red-50' : 'border-slate-200'" />
                      <p v-if="showErrors && passengerErrors(p).family_name" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).family_name }}</p>
                    </div>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">تاريخ الميلاد</label>
                      <input v-model="p.born_on" type="date" required class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).born_on ? 'border-red-400 bg-red-50' : 'border-slate-200'" />
                      <p v-if="showErrors && passengerErrors(p).born_on" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).born_on }}</p>
                    </div>
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">البريد الإلكتروني</label>
                      <input v-model="p.email" type="email" required placeholder="email@example.com" dir="ltr" class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).email ? 'border-red-400 bg-red-50' : 'border-slate-200'" />
                      <p v-if="showErrors && passengerErrors(p).email" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).email }}</p>
                    </div>
                    <div>
                      <label class="text-[10px] font-semibold text-slate-500 block mb-1">رقم الهاتف</label>
                      <input v-model="p.phone_number" required placeholder="+966500000000" dir="ltr" class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).phone_number ? 'border-red-400 bg-red-50' : 'border-slate-200'" />
                      <p v-if="showErrors && passengerErrors(p).phone_number" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).phone_number }}</p>
                    </div>
                  </div>
                  <!-- Passport -->
                  <div v-if="passportRequired" class="border border-amber-200 bg-amber-50/50 rounded-xl p-3 space-y-2">
                    <p class="text-[10px] font-bold text-amber-700 flex items-center gap-1">
                      وثيقة الهوية <span class="text-red-500">*</span>
                      <span class="font-normal text-amber-600">(مطلوبة لهذه الرحلة)</span>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                      <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-1">رقم الجواز <span class="text-red-500">*</span></label>
                        <input v-model="p.passport_number" placeholder="AB1234567" dir="ltr" class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).passport_number ? 'border-red-400 bg-red-50' : 'border-slate-300'" />
                        <p v-if="showErrors && passengerErrors(p).passport_number" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).passport_number }}</p>
                      </div>
                      <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-1">تاريخ الانتهاء <span class="text-red-500">*</span></label>
                        <input v-model="p.passport_expiry" type="date" class="w-full border rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" :class="showErrors && passengerErrors(p).passport_expiry ? 'border-red-400 bg-red-50' : 'border-slate-300'" />
                        <p v-if="showErrors && passengerErrors(p).passport_expiry" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).passport_expiry }}</p>
                      </div>
                      <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-1">دولة الإصدار <span class="text-red-500">*</span></label>
                        <CountrySelect v-model="p.issuing_country_code" :required="true" input-class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" />
                        <p v-if="showErrors && passengerErrors(p).issuing_country_code" class="text-[10px] text-red-500 mt-0.5">{{ passengerErrors(p).issuing_country_code }}</p>
                      </div>
                    </div>
                  </div>
                  <details v-else class="text-xs">
                    <summary class="text-[10px] font-semibold text-slate-500 cursor-pointer select-none">جواز السفر (اختياري)</summary>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                      <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-1">رقم الجواز</label>
                        <input v-model="p.passport_number" placeholder="AB1234567" dir="ltr" class="w-full border border-slate-200 rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" />
                      </div>
                      <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-1">تاريخ الانتهاء</label>
                        <input v-model="p.passport_expiry" type="date" class="w-full border border-slate-200 rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" />
                      </div>
                      <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-1">دولة الإصدار</label>
                        <CountrySelect v-model="p.issuing_country_code" input-class="w-full border border-slate-200 rounded-lg px-2.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-400" />
                      </div>
                    </div>
                  </details>
                </div>
              </div>
            </div>

            <!-- Step 2: Baggage & Extras -->
            <div v-if="currentStep === 2" class="space-y-4">
              <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="bg-gradient-to-l from-purple-50 to-white px-5 py-4 border-b border-slate-100">
                  <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <Luggage class="w-5 h-5 text-purple-500" />
                    الأمتعة والخدمات الإضافية
                  </h2>
                  <p class="text-[11px] text-slate-500 mt-0.5">اختر خدمات إضافية لرحلتك</p>
                </div>
                <div class="p-5">
                  <!-- Included baggage -->
                  <div v-if="offer.baggage?.length" class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 mb-4">
                    <p class="text-[11px] font-bold text-emerald-700 mb-1">أمتعة مشمولة بالسعر</p>
                    <div class="flex flex-wrap gap-3">
                      <span v-for="(b, bi) in offer.baggage" :key="bi" class="flex items-center gap-1.5 text-xs text-emerald-600 font-semibold">
                        <Luggage class="w-3.5 h-3.5" /> {{ b.quantity }}x {{ b.type === 'checked' ? 'أمتعة مسجلة' : 'حقيبة يدوية' }}
                        <span v-if="b.weight_kg">({{ b.weight_kg }} كجم)</span>
                      </span>
                    </div>
                  </div>

                  <!-- Extra baggage services -->
                  <div v-if="baggageServices.length > 0" class="space-y-3">
                    <p class="text-xs font-bold text-slate-700">أمتعة إضافية متاحة</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                      <div
                        v-for="svc in baggageServices"
                        :key="svc.id"
                        @click="toggleService(svc)"
                        class="border-2 rounded-xl p-4 cursor-pointer transition-all text-center space-y-2"
                        :class="isServiceSelected(svc.id) ? 'border-amber-500 bg-amber-50 shadow-sm' : 'border-slate-200 hover:border-slate-300'"
                      >
                        <Luggage class="w-8 h-8 mx-auto" :class="isServiceSelected(svc.id) ? 'text-amber-500' : 'text-slate-400'" />
                        <p class="text-xs font-bold text-slate-800">
                          {{ svc.metadata?.maximum_weight_kg ? svc.metadata.maximum_weight_kg + ' كجم' : 'حقيبة إضافية' }}
                        </p>
                        <p v-if="svc.metadata?.maximum_depth_cm" class="text-[10px] text-slate-400">
                          {{ svc.metadata.maximum_depth_cm }}×{{ svc.metadata.maximum_width_cm }}×{{ svc.metadata.maximum_height_cm }} سم
                        </p>
                        <p class="text-sm font-black font-mono" :class="isServiceSelected(svc.id) ? 'text-amber-600' : 'text-slate-700'">
                          {{ formatServicePrice(svc) }}
                        </p>
                        <div v-if="isServiceSelected(svc.id)" class="flex items-center justify-center gap-1">
                          <CheckCircle2 class="w-4 h-4 text-amber-500" />
                          <span class="text-[10px] font-bold text-amber-600">تم الاختيار</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div v-else class="text-center py-8">
                    <Luggage class="w-10 h-10 text-slate-300 mx-auto mb-2" />
                    <p class="text-sm font-semibold text-slate-500">لا توجد خدمات أمتعة إضافية متاحة لهذه الرحلة</p>
                    <p class="text-[11px] text-slate-400 mt-1">يمكنك المتابعة للخطوة التالية</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Step 3: Seat Selection -->
            <div v-if="currentStep === 3" class="space-y-4">
              <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="bg-gradient-to-l from-blue-50 to-white px-5 py-4 border-b border-slate-100">
                  <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <Grid3x3 class="w-5 h-5 text-blue-500" />
                    اختيار المقاعد
                  </h2>
                  <p class="text-[11px] text-slate-500 mt-0.5">اختر مقعدك المفضل لكل مسافر</p>
                </div>
                <div class="p-5">
                  <div v-if="seatMaps.length > 0">
                    <!-- Seat legend -->
                    <div class="flex flex-wrap gap-4 mb-4 text-[11px] font-semibold">
                      <span class="flex items-center gap-1.5"><span class="w-5 h-5 rounded bg-slate-100 border border-slate-300 inline-block"></span> متاح</span>
                      <span class="flex items-center gap-1.5"><span class="w-5 h-5 rounded bg-amber-500 inline-block"></span> مختار</span>
                      <span class="flex items-center gap-1.5"><span class="w-5 h-5 rounded bg-slate-800 inline-block"></span> محجوز</span>
                      <span class="flex items-center gap-1.5"><span class="w-5 h-5 rounded bg-emerald-100 border border-emerald-400 inline-block"></span> مقعد مميز</span>
                    </div>

                    <!-- Per-passenger seat selection -->
                    <div class="mb-4 flex flex-wrap gap-2">
                      <button
                        v-for="(p, pi) in passengers"
                        :key="pi"
                        @click="activeSeatPassenger = pi"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-bold border transition"
                        :class="activeSeatPassenger === pi ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300'"
                      >
                        {{ p.given_name || ('مسافر ' + (pi + 1)) }}
                        <span v-if="selectedSeats[pi]" class="font-mono ms-1 text-[10px]">({{ selectedSeats[pi].designator }})</span>
                      </button>
                    </div>

                    <!-- Seat maps per segment -->
                    <div v-for="(map, mi) in seatMaps" :key="mi" class="mb-6 last:mb-0">
                      <p class="text-xs font-bold text-slate-600 mb-3">الرحلة {{ mi + 1 }}</p>
                      <div v-for="(cabin, ci) in map.cabins" :key="ci" class="overflow-x-auto pb-2">
                        <div class="inline-block min-w-[280px]">
                          <div v-for="(row, ri) in cabin.rows" :key="ri" class="flex items-center gap-0.5 mb-0.5 justify-center">
                            <template v-for="(section, si) in row.sections" :key="si">
                              <div v-if="si > 0" class="w-6 text-center text-[10px] font-mono text-slate-400">{{ getSeatRowNumber(row, ri) }}</div>
                              <template v-for="(el, ei) in section.elements" :key="ei">
                                <button
                                  v-if="el.type === 'seat'"
                                  @click="selectSeat(el, mi)"
                                  :disabled="!isSeatAvailable(el)"
                                  class="w-7 h-7 rounded text-[9px] font-bold transition-all flex items-center justify-center"
                                  :class="seatClass(el)"
                                  :title="el.designator"
                                >
                                  {{ el.designator ? el.designator.replace(/\d+/g, '') : '' }}
                                </button>
                                <div v-else class="w-7 h-7"></div>
                              </template>
                            </template>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div v-else class="text-center py-8">
                    <Grid3x3 class="w-10 h-10 text-slate-300 mx-auto mb-2" />
                    <p class="text-sm font-semibold text-slate-500">اختيار المقاعد غير متاح لهذه الرحلة</p>
                    <p class="text-[11px] text-slate-400 mt-1">سيتم تعيين المقاعد تلقائياً من شركة الطيران</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Step 4: Review & Payment -->
            <div v-if="currentStep === 4" class="space-y-4">
              <!-- Flight summary -->
              <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                  <PlaneTakeoff class="w-4 h-4 text-amber-500" />
                  ملخص الرحلة
                </h3>
                <div class="bg-slate-50 rounded-xl p-3 text-xs text-slate-600 space-y-1">
                  <p><span class="font-bold">الشركة:</span> {{ offer.airline }}</p>
                  <p><span class="font-bold">المسار:</span> {{ offer.origin }} → {{ offer.destination }}</p>
                  <p><span class="font-bold">النوع:</span> {{ offer.trip_type === 'roundtrip' ? 'ذهاب وعودة' : 'ذهاب فقط' }}</p>
                  <p><span class="font-bold">الدرجة:</span> {{ offer.cabin_class }}</p>
                </div>
              </div>

              <!-- Passengers summary -->
              <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                  <Users class="w-4 h-4 text-sky-500" />
                  المسافرون
                </h3>
                <div v-for="(p, i) in passengers" :key="i" class="flex items-center justify-between gap-2 py-2 text-xs" :class="i > 0 ? 'border-t border-slate-100' : ''">
                  <div class="flex items-center gap-2">
                    <span class="w-6 h-6 bg-slate-100 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0">{{ i + 1 }}</span>
                    <span class="font-bold text-slate-800">{{ p.title.toUpperCase() }}. {{ p.given_name }} {{ p.family_name }}</span>
                  </div>
                  <button @click="currentStep = 1" class="text-amber-600 hover:text-amber-700 font-bold text-[10px]">تعديل</button>
                </div>
              </div>

              <!-- Baggage summary -->
              <div v-if="selectedServices.length > 0" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                  <Luggage class="w-4 h-4 text-purple-500" />
                  خدمات إضافية
                </h3>
                <div v-for="svc in selectedServices" :key="svc.id" class="flex items-center justify-between py-2 text-xs border-b border-slate-100 last:border-0">
                  <span class="font-semibold text-slate-700">{{ svc.metadata?.maximum_weight_kg ? svc.metadata.maximum_weight_kg + ' كجم حقيبة إضافية' : 'خدمة إضافية' }}</span>
                  <span class="font-mono font-bold text-slate-800">{{ formatServicePrice(svc) }}</span>
                </div>
              </div>

              <!-- Seats summary -->
              <div v-if="Object.keys(selectedSeats).length > 0" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                  <Grid3x3 class="w-4 h-4 text-blue-500" />
                  المقاعد المختارة
                </h3>
                <div v-for="(seat, pi) in selectedSeats" :key="pi" class="flex items-center justify-between py-2 text-xs">
                  <span class="font-semibold text-slate-700">{{ passengers[pi]?.given_name || ('مسافر ' + (Number(pi) + 1)) }}</span>
                  <span class="font-mono font-bold text-slate-800">مقعد {{ seat.designator }}
                    <template v-if="seat.price"> — {{ seat.price }}</template>
                  </span>
                </div>
              </div>

              <!-- Price breakdown -->
              <div class="bg-slate-950 rounded-2xl p-5 space-y-3 text-sm">
                <div class="flex items-center justify-between">
                  <span class="text-xs text-slate-400">سعر التذاكر</span>
                  <span class="font-mono font-bold text-white">{{ formatPoints(offer.total_price_sar) }}</span>
                </div>
                <div v-if="servicesTotalPoints > 0" class="flex items-center justify-between">
                  <span class="text-xs text-purple-400">خدمات إضافية</span>
                  <span class="font-mono font-bold text-purple-400">+ {{ formatPoints(servicesTotalPoints) }}</span>
                </div>
                <template v-if="commissionAmount > 0">
                  <div class="flex items-center justify-between">
                    <span class="text-xs text-sky-400">عمولة الوكالة</span>
                    <span class="font-mono font-bold text-sky-400">+ {{ formatPoints(commissionAmount) }}</span>
                  </div>
                  <div class="border-t border-slate-700 pt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-300 font-semibold">الإجمالي</span>
                    <span class="font-mono font-black text-emerald-400 text-lg">{{ formatPoints(grandTotal) }}</span>
                  </div>
                  <p class="text-[10px] text-slate-500 text-center">المبلغ المخصوم من المحفظة: {{ formatPoints(grandTotal) }}</p>
                </template>
                <template v-else>
                  <div class="border-t border-slate-700 pt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-400">يُخصم من المحفظة</span>
                    <span class="font-mono font-black text-emerald-400 text-lg">{{ formatPoints(offer.total_price_sar) }}</span>
                  </div>
                </template>
              </div>

              <p v-if="bookingError" class="text-xs text-red-600 font-semibold text-center bg-red-50 border border-red-200 rounded-xl px-4 py-2.5">{{ bookingError }}</p>
            </div>

            <!-- Step 5: Confirmation -->
            <div v-if="currentStep === 5" class="space-y-4">
              <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="bg-gradient-to-l from-emerald-50 to-white px-5 py-6 text-center space-y-3">
                  <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto">
                    <CheckCircle2 class="w-9 h-9 text-emerald-500" />
                  </div>
                  <h2 class="font-black text-xl text-slate-900">تم الحجز بنجاح!</h2>
                  <p class="text-xs text-slate-500">تم إصدار حجزك وخصم المبلغ من محفظتك</p>
                </div>
                <div class="p-5 space-y-4">
                  <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                      <p class="text-[10px] text-amber-700 font-semibold">رقم الحجز (PNR)</p>
                      <p class="font-black text-2xl text-amber-900 font-mono tracking-widest">{{ confirmationData.reference }}</p>
                    </div>
                    <div>
                      <p class="text-[10px] text-slate-500 font-semibold">رقم الطلب</p>
                      <p class="font-bold text-sm text-slate-800">{{ confirmationData.orderNumber }}</p>
                    </div>
                  </div>
                  <div class="bg-slate-900 rounded-xl p-4 space-y-2">
                    <div class="flex items-center justify-between">
                      <span class="text-[11px] text-slate-400">المبلغ المخصوم</span>
                      <span class="font-mono font-bold text-white text-sm">{{ formatPoints(confirmationData.deductedSar) }}</span>
                    </div>
                    <div v-if="commissionAmount > 0" class="flex items-center justify-between">
                      <span class="text-[11px] text-sky-400">عمولة الوكالة</span>
                      <span class="font-mono font-bold text-sky-400 text-sm">+ {{ formatPoints(commissionAmount) }}</span>
                    </div>
                  </div>
                  <div v-if="confirmationData.documents.length" class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1">
                    <p class="text-[10px] font-bold text-slate-500 mb-1">أرقام التذاكر الإلكترونية</p>
                    <div v-for="doc in confirmationData.documents" :key="doc.unique_identifier" class="text-xs font-mono text-slate-800">
                      {{ doc.unique_identifier }}
                    </div>
                  </div>
                  <div class="flex flex-col sm:flex-row gap-3">
                    <button @click="downloadTicket" :disabled="ticketLoading" class="flex-1 bg-slate-900 hover:bg-slate-700 disabled:opacity-60 text-white font-bold py-3 rounded-xl text-sm transition flex items-center justify-center gap-2">
                      <template v-if="ticketLoading">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                        جارٍ التحميل…
                      </template>
                      <template v-else>
                        <FileText class="w-4 h-4" /> تحميل التذكرة PDF
                      </template>
                    </button>
                    <router-link to="/agency/orders" class="flex-1 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold py-3 rounded-xl text-sm transition text-center">
                      عرض الطلبات
                    </router-link>
                  </div>
                </div>
              </div>
            </div>

            <!-- Navigation buttons -->
            <div v-if="currentStep < 5" class="flex items-center justify-between gap-3 pt-2">
              <div class="flex items-center gap-3">
                <button v-if="currentStep > 0" @click="prevStep" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold px-5 py-2.5 rounded-xl text-sm transition flex items-center gap-1.5">
                  <ChevronRight class="w-4 h-4" />
                  السابق
                </button>
                <span v-if="draftSaving" class="text-[10px] text-slate-400 flex items-center gap-1">
                  <svg class="animate-spin w-3 h-3" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  حفظ...
                </span>
                <span v-else-if="draftId" class="text-[10px] text-emerald-500 font-semibold">تم الحفظ</span>
              </div>
              <button
                v-if="currentStep < 4"
                @click="nextStep"
                class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold px-6 py-2.5 rounded-xl text-sm transition flex items-center gap-1.5"
              >
                التالي
                <ChevronLeft class="w-4 h-4" />
              </button>
              <button
                v-if="currentStep === 4"
                @click="submitBooking"
                :disabled="bookingLoading"
                class="bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white font-extrabold px-8 py-3 rounded-xl text-sm transition flex items-center gap-2"
              >
                <template v-if="bookingLoading">
                  <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  جارٍ الحجز…
                </template>
                <template v-else>
                  تأكيد الحجز · {{ formatPoints(grandTotal) }}
                </template>
              </button>
            </div>
          </div>

          <!-- Sidebar: Booking Summary (sticky) -->
          <aside v-if="currentStep < 5" class="w-full lg:w-80 shrink-0 lg:sticky lg:top-4">
            <!-- Mobile collapsible -->
            <div class="lg:hidden mb-4">
              <button @click="showMobileSummary = !showMobileSummary" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 flex items-center justify-between text-sm font-bold text-slate-700">
                <span class="flex items-center gap-2">
                  <Receipt class="w-4 h-4 text-amber-500" />
                  ملخص الحجز
                </span>
                <span class="flex items-center gap-2">
                  <span class="font-mono text-emerald-600">{{ formatPoints(grandTotal) }}</span>
                  <ChevronDown class="w-4 h-4 transition-transform" :class="showMobileSummary ? 'rotate-180' : ''" />
                </span>
              </button>
            </div>
            <div :class="showMobileSummary ? 'block' : 'hidden lg:block'">
              <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="bg-[#0f172a] px-4 py-3">
                  <p class="text-xs font-bold text-white flex items-center gap-2">
                    <Receipt class="w-4 h-4 text-amber-500" />
                    ملخص الحجز
                  </p>
                </div>
                <div class="p-4 space-y-3">
                  <!-- Flight info -->
                  <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                      <div class="w-8 h-8 bg-amber-100 text-amber-600 rounded-lg flex items-center justify-center shrink-0">
                        <PlaneTakeoff class="w-4 h-4" />
                      </div>
                      <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ offer.airline }}</p>
                        <p class="text-[10px] text-slate-500 font-mono">{{ offer.origin }} → {{ offer.destination }}</p>
                      </div>
                    </div>
                    <div class="text-[10px] text-slate-500 space-y-0.5 ps-10">
                      <p>{{ offer.trip_type === 'roundtrip' ? 'ذهاب وعودة' : 'ذهاب فقط' }} · {{ offer.cabin_class }}</p>
                      <p>{{ offer.passengers }} مسافر · {{ formatDuration(offer.duration_minutes) }}</p>
                    </div>
                  </div>
                  <div class="border-t border-slate-100"></div>
                  <!-- Price -->
                  <div class="space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                      <span class="text-slate-500">سعر التذاكر</span>
                      <span class="font-mono font-bold text-slate-800">{{ formatPoints(offer.total_price_sar) }}</span>
                    </div>
                    <div v-if="servicesTotalPoints > 0" class="flex items-center justify-between">
                      <span class="text-purple-500">خدمات إضافية</span>
                      <span class="font-mono font-bold text-purple-600">+ {{ formatPoints(servicesTotalPoints) }}</span>
                    </div>
                    <div v-for="(seat, pi) in selectedSeats" :key="'ss'+pi" class="flex items-center justify-between">
                      <span class="text-blue-500">مقعد {{ seat.designator }}</span>
                      <span v-if="seat.price" class="font-mono font-bold text-blue-600">{{ seat.price }}</span>
                      <span v-else class="text-[10px] text-slate-400">مجاني</span>
                    </div>
                    <div v-if="commissionAmount > 0" class="flex items-center justify-between">
                      <span class="text-sky-500">عمولة الوكالة</span>
                      <span class="font-mono font-bold text-sky-600">+ {{ formatPoints(commissionAmount) }}</span>
                    </div>
                  </div>
                  <div class="border-t border-slate-200 pt-2">
                    <div class="flex items-center justify-between">
                      <span class="text-xs font-bold text-slate-700">الإجمالي</span>
                      <span class="font-mono font-black text-emerald-600 text-base">{{ formatPoints(grandTotal) }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </aside>
        </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer class="bg-[#0b132b] text-slate-400 text-xs border-t border-slate-800 py-4 mt-auto">
      <div class="max-w-6xl mx-auto px-4 text-center">
        <p>© 2026 برق بزنس. جميع الحقوق محفوظة.</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { API_BASE_URL } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import { usePointRate } from '@/composables/usePointRate'
import BarqLogo from '@/components/BarqLogo.vue'
import CountrySelect from '@/components/CountrySelect.vue'
import {
  PlaneTakeoff, Plane, FileText, CheckCircle2, Clock, Search, Users,
  Luggage, AlertCircle, ChevronLeft, ChevronRight, ChevronDown,
  User, Grid3x3, Receipt,
} from 'lucide-vue-next'

const props = defineProps({ offerId: String })
const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { rate, loadRate } = usePointRate()

const steps = ['تفاصيل الرحلة', 'بيانات المسافرين', 'الأمتعة', 'المقاعد', 'المراجعة والدفع', 'التأكيد']
const currentStep = ref(0)
const maxReachedStep = ref(0)
const initialLoading = ref(true)
const fatalError = ref('')
const showMobileSummary = ref(false)

const offer = ref({})
const offerExtras = ref({ conditions: null, services: [], seat_maps: [] })
const passengers = ref([])
const selectedServices = ref([])
const selectedSeats = reactive({})
const activeSeatPassenger = ref(0)
const seatMaps = ref([])

const offerExpired = ref(false)
const bookingLoading = ref(false)
const bookingError = ref('')
const confirmationData = ref({ reference: '', orderNumber: '', deductedSar: 0, documents: [], localOrderId: null })
const ticketLoading = ref(false)
const draftId = ref(null)
const draftSaving = ref(false)
const showErrors = ref(false)

const passportRequired = computed(() => offer.value.passport_required ?? false)
const commissionAmount = computed(() => rate.value.agency_commission_amount ?? 0)

function duffelToPoints(amount) {
  const duffelTotal = parseFloat(offer.value.duffel_total_amount)
  const sarTotal = offer.value.total_price_sar
  if (!duffelTotal || !sarTotal) return parseFloat(amount) || 0
  return (parseFloat(amount) / duffelTotal) * sarTotal
}

const servicesTotalPoints = computed(() => {
  return selectedServices.value.reduce((sum, s) => sum + duffelToPoints(s.total_amount), 0)
})

const seatsTotalPoints = computed(() => {
  return Object.values(selectedSeats).reduce((sum, s) => sum + (s.pointsValue || 0), 0)
})

const grandTotal = computed(() => {
  return (offer.value.total_price_sar ?? 0) + servicesTotalPoints.value + seatsTotalPoints.value + commissionAmount.value
})

const baggageServices = computed(() => {
  return (offerExtras.value.services || []).filter(s => s.type === 'baggage')
})

const isValidPhone = (v) => /^\+[1-9]\d{6,14}$/.test(v)
const isValidEmail = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)
const isLatinName = (v) => v && /^[a-zA-Z\s\-'.]+$/.test(v)

function passengerErrors(p) {
  const errs = {}
  if (!p.given_name) errs.given_name = 'الاسم الأول مطلوب'
  else if (!isLatinName(p.given_name)) errs.given_name = 'يجب أن يكون بالإنجليزية فقط'
  if (!p.family_name) errs.family_name = 'اسم العائلة مطلوب'
  else if (!isLatinName(p.family_name)) errs.family_name = 'يجب أن يكون بالإنجليزية فقط'
  if (!p.born_on) errs.born_on = 'تاريخ الميلاد مطلوب'
  if (!p.email) errs.email = 'البريد الإلكتروني مطلوب'
  else if (!isValidEmail(p.email)) errs.email = 'بريد إلكتروني غير صالح'
  if (!p.phone_number) errs.phone_number = 'رقم الهاتف مطلوب'
  else if (!isValidPhone(p.phone_number)) errs.phone_number = 'صيغة غير صحيحة، مثال: +966500000000'
  if (passportRequired.value) {
    if (!p.passport_number) errs.passport_number = 'رقم الجواز مطلوب'
    if (!p.passport_expiry) errs.passport_expiry = 'تاريخ الانتهاء مطلوب'
    if (!p.issuing_country_code) errs.issuing_country_code = 'دولة الإصدار مطلوبة'
  }
  return errs
}

function validateStep(step) {
  if (step === 1) {
    return passengers.value.every(p => Object.keys(passengerErrors(p)).length === 0)
  }
  return true
}

const canProceed = computed(() => validateStep(currentStep.value))

const blankPassenger = () => ({
  title: 'mr', gender: 'm', given_name: '', family_name: '',
  born_on: '', email: '', phone_number: '',
  passport_number: '', passport_expiry: '', issuing_country_code: '',
})

onMounted(async () => {
  loadRate()
  if (route.query.draft) {
    await loadDraft(route.query.draft)
  } else {
    await loadOffer()
  }
})

async function loadDraft(id) {
  initialLoading.value = true
  fatalError.value = ''
  try {
    const res = await api.get(`/booking-drafts/${id}`)
    const d = res.data.draft
    if (d.expired) {
      fatalError.value = 'انتهت صلاحية هذا المسودة. يرجى البحث عن رحلة جديدة.'
      return
    }
    draftId.value = d.id
    offer.value = d.offer_data || {}

    if (d.passengers?.length) {
      passengers.value = d.passengers
    } else {
      passengers.value = Array.from({ length: offer.value.passengers || 1 }, () => blankPassenger())
    }

    if (d.selected_services?.length) {
      selectedServices.value = d.selected_services
    }
    if (d.selected_seats) {
      Object.assign(selectedSeats, d.selected_seats)
    }

    currentStep.value = d.current_step || 0
    maxReachedStep.value = d.current_step || 0

    try {
      const detailRes = await api.get(`/duffel/offers/${offer.value.offer_id}/details`)
      offerExtras.value = {
        conditions: detailRes.data.conditions,
        services: detailRes.data.services || [],
        seat_maps: detailRes.data.seat_maps || [],
      }
      seatMaps.value = detailRes.data.seat_maps || []
    } catch (err) {
      if (err.response?.status === 409) {
        offerExpired.value = true
      }
    }
  } catch (err) {
    fatalError.value = 'تعذر تحميل المسودة'
  } finally {
    initialLoading.value = false
  }
}

async function saveDraft() {
  if (!offer.value.offer_id || currentStep.value >= 5) return
  draftSaving.value = true
  try {
    const res = await api.post('/booking-drafts', {
      offer_id: offer.value.offer_id,
      current_step: currentStep.value,
      offer_data: offer.value,
      search_context: route.query.offer_data ? { from_query: true } : null,
      passengers: passengers.value,
      selected_services: selectedServices.value,
      selected_seats: { ...selectedSeats },
    })
    draftId.value = res.data.draft_id
  } catch {
    // silent — draft save is non-blocking
  } finally {
    draftSaving.value = false
  }
}

async function deleteDraft() {
  if (!draftId.value) return
  try {
    await api.delete(`/booking-drafts/${draftId.value}`)
    draftId.value = null
  } catch {
    // silent
  }
}

async function loadOffer() {
  initialLoading.value = true
  fatalError.value = ''

  try {
    const offerData = route.query.offer_data ? JSON.parse(route.query.offer_data) : null
    if (!offerData) {
      fatalError.value = 'بيانات العرض غير متوفرة'
      return
    }
    offer.value = offerData

    passengers.value = Array.from({ length: offerData.passengers || 1 }, () => blankPassenger())

    try {
      const res = await api.get(`/duffel/offers/${props.offerId}/details`)
      offerExtras.value = {
        conditions: res.data.conditions,
        services: res.data.services || [],
        seat_maps: res.data.seat_maps || [],
      }
      seatMaps.value = res.data.seat_maps || []
    } catch (err) {
      if (err.response?.status === 409) {
        offerExpired.value = true
      }
    }
  } catch (err) {
    fatalError.value = 'تعذر تحميل بيانات العرض'
  } finally {
    initialLoading.value = false
  }

}

function stepCircleClass(idx) {
  if (idx < currentStep.value) return 'bg-emerald-500 text-white border-emerald-500'
  if (idx === currentStep.value) return 'bg-amber-500 text-slate-950 border-amber-500'
  return 'bg-white text-slate-400 border-slate-300'
}

function goToStep(idx) {
  if (idx <= maxReachedStep.value && currentStep.value !== 5) {
    if (idx > currentStep.value) {
      for (let s = currentStep.value; s < idx; s++) {
        if (!validateStep(s)) {
          currentStep.value = s
          showErrors.value = true
          return
        }
      }
    }
    showErrors.value = false
    currentStep.value = idx
  }
}

function nextStep() {
  if (currentStep.value < 5) {
    if (!canProceed.value) {
      showErrors.value = true
      return
    }
    showErrors.value = false
    currentStep.value++
    if (currentStep.value > maxReachedStep.value) {
      maxReachedStep.value = currentStep.value
    }
    window.scrollTo({ top: 0, behavior: 'smooth' })
    saveDraft()
  }
}

function prevStep() {
  if (currentStep.value > 0) {
    showErrors.value = false
    currentStep.value--
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}

function toggleService(svc) {
  const idx = selectedServices.value.findIndex(s => s.id === svc.id)
  if (idx >= 0) {
    selectedServices.value.splice(idx, 1)
  } else {
    selectedServices.value.push(svc)
  }
}

function isServiceSelected(id) {
  return selectedServices.value.some(s => s.id === id)
}

function formatServicePrice(svc) {
  if (!svc.total_amount) return 'مجاني'
  return formatPoints(duffelToPoints(svc.total_amount))
}

function isSeatAvailable(el) {
  return el.available_services && el.available_services.length > 0
}

function seatClass(el) {
  const isSelected = Object.values(selectedSeats).some(s => s.designator === el.designator)
  if (isSelected) return 'bg-amber-500 text-white shadow-sm'
  if (!isSeatAvailable(el)) return 'bg-slate-800 text-slate-600 cursor-not-allowed'
  const hasPrice = el.available_services?.some(s => parseFloat(s.total_amount) > 0)
  if (hasPrice) return 'bg-emerald-100 border border-emerald-400 text-emerald-700 hover:bg-emerald-200'
  return 'bg-slate-100 border border-slate-300 text-slate-600 hover:bg-slate-200'
}

function selectSeat(el, mapIndex) {
  if (!isSeatAvailable(el)) return
  const pi = activeSeatPassenger.value
  const existing = selectedSeats[pi]
  if (existing?.designator === el.designator) {
    delete selectedSeats[pi]
    return
  }
  const svc = el.available_services?.[0]
  const pts = svc?.total_amount ? duffelToPoints(svc.total_amount) : 0
  selectedSeats[pi] = {
    designator: el.designator,
    serviceId: svc?.id,
    pointsValue: pts,
    price: pts > 0 ? formatPoints(pts) : null,
  }
}

function getSeatRowNumber(row, index) {
  const firstSeat = row.sections?.flatMap(s => s.elements)?.find(e => e.type === 'seat')
  if (firstSeat?.designator) return firstSeat.designator.replace(/[A-Za-z]/g, '')
  return index + 1
}

async function submitBooking() {
  bookingLoading.value = true
  bookingError.value = ''

  const r = offer.value
  const paxPayload = passengers.value.map((p, i) => {
    const duffelP = r.duffel_passengers?.[i] ?? {}
    const payload = {
      duffel_passenger_id: duffelP.id,
      duffel_type: duffelP.type ?? 'adult',
      title: p.title, given_name: p.given_name, family_name: p.family_name,
      born_on: p.born_on, email: p.email, phone_number: p.phone_number, gender: p.gender,
    }
    if (p.passport_number && p.passport_expiry && p.issuing_country_code) {
      payload.identity_documents = [{
        type: 'passport', unique_identifier: p.passport_number,
        expires_on: p.passport_expiry, issuing_country_code: p.issuing_country_code.toUpperCase(),
      }]
    }
    return payload
  })

  const services = [
    ...selectedServices.value.map(s => ({ id: s.id, quantity: 1 })),
    ...Object.values(selectedSeats).filter(s => s.serviceId).map(s => ({ id: s.serviceId, quantity: 1 })),
  ]

  try {
    const res = await api.post('/duffel/book', {
      offer_id: r.offer_id,
      passengers: paxPayload,
      services: services.length > 0 ? services : undefined,
    })
    confirmationData.value = {
      reference: res.data.booking?.booking_reference ?? '—',
      orderNumber: res.data.booking?.order_number ?? '—',
      deductedSar: res.data.booking?.deducted_sar ?? 0,
      duffelOrderId: res.data.booking?.duffel_order_id ?? '',
      documents: res.data.booking?.documents ?? [],
      localOrderId: res.data.booking?.local_order_id ?? null,
    }
    currentStep.value = 5
    maxReachedStep.value = 5
    window.scrollTo({ top: 0, behavior: 'smooth' })
    deleteDraft()
  } catch (err) {
    if (err.response?.status === 409 && err.response?.data?.expired) {
      bookingError.value = 'انتهت صلاحية هذا العرض. يرجى البحث مرة أخرى.'
    } else {
      const data = err.response?.data
      const firstValidationError = data?.errors ? Object.values(data.errors).flat()[0] : null
      bookingError.value = firstValidationError || data?.message || 'فشل الحجز، يرجى المحاولة مرة أخرى'
    }
  } finally {
    bookingLoading.value = false
  }
}

async function downloadTicket() {
  ticketLoading.value = true
  try {
    const orderId = confirmationData.value.localOrderId
    const token = authStore.token
    const url = `${API_BASE_URL}/duffel/orders/${orderId}/ticket/pdf`
    const res = await fetch(url, { headers: { Authorization: `Bearer ${token}`, Accept: 'application/pdf' } })
    if (!res.ok) throw new Error('فشل تحميل التذكرة')
    const blob = await res.blob()
    const a = document.createElement('a')
    a.href = URL.createObjectURL(blob)
    a.download = `ticket-${confirmationData.value.reference || orderId}.pdf`
    a.click()
    URL.revokeObjectURL(a.href)
  } catch {
    bookingError.value = 'تعذر تحميل التذكرة'
  } finally {
    ticketLoading.value = false
  }
}

function logout() {
  authStore.logout()
  router.push('/login')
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
