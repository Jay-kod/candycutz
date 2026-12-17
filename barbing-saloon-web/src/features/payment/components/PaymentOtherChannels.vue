<template>
  <div class="rounded-xl border border-white/[0.08] bg-[#121720]/90 p-3 sm:p-4 backdrop-blur-xl space-y-2.5 shadow-2xl">
    <!-- Channel 1: USSD -->
    <template v-if="selectedChannel === 'ussd'">
      <div class="flex items-center justify-between">
        <h3 class="text-xs font-bold text-white flex items-center gap-1.5 uppercase tracking-wide">
          <span class="flex h-4 w-4 items-center justify-center rounded bg-amber-500/10 text-amber-400 text-[10px]">📱</span>
          Pay with Bank USSD Code
        </h3>
        <span class="text-[9px] font-mono px-1.5 py-0.2 rounded-full bg-amber-500/10 text-amber-300 border border-amber-500/20 font-semibold">
          Instant Dial
        </span>
      </div>

      <div class="rounded-lg bg-white p-3 text-gray-900 space-y-2 shadow-md">
        <p class="text-[10px] text-gray-600 font-medium">Select your bank to dial your secure transaction code:</p>
        <div class="flex items-center justify-between border-b border-gray-100 pb-1.5 gap-2">
          <span class="text-[10px] font-semibold text-gray-700 truncate">Zenith / Sterling:</span>
          <div class="flex items-center gap-1 shrink-0">
            <span class="font-mono font-bold text-xs text-gray-900">*966*000*5261935770#</span>
            <button
              type="button"
              @click="$emit('copy', '*966*000*5261935770#', 'Zenith USSD Code')"
              class="p-0.5 text-gray-500 hover:text-gray-900 rounded cursor-pointer"
              title="Copy code"
            >
              <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
              </svg>
            </button>
          </div>
        </div>
        <div class="flex items-center justify-between border-b border-gray-100 pb-1.5 gap-2">
          <span class="text-[10px] font-semibold text-gray-700 truncate">GTBank:</span>
          <div class="flex items-center gap-1 shrink-0">
            <span class="font-mono font-bold text-xs text-gray-900">*737*000*5261935770#</span>
            <button
              type="button"
              @click="$emit('copy', '*737*000*5261935770#', 'GTBank USSD Code')"
              class="p-0.5 text-gray-500 hover:text-gray-900 rounded cursor-pointer"
              title="Copy code"
            >
              <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
              </svg>
            </button>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('copy', '*966*000*5261935770#', 'USSD Code')"
          class="w-full py-1.5 bg-gray-100 hover:bg-gray-200 active:bg-gray-300 rounded text-[10px] font-bold text-gray-800 transition-colors flex items-center justify-center gap-1 cursor-pointer"
        >
          Copy USSD Code
        </button>
      </div>
    </template>

    <!-- Channel 2: Bank Account -->
    <template v-else-if="selectedChannel === 'bank_account'">
      <div class="flex items-center justify-between">
        <h3 class="text-xs font-bold text-white flex items-center gap-1.5 uppercase tracking-wide">
          <span class="flex h-4 w-4 items-center justify-center rounded bg-amber-500/10 text-amber-400 text-[10px]">🏛️</span>
          Direct Bank Account Debit
        </h3>
        <span class="text-[9px] font-mono px-1.5 py-0.2 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-semibold">
          Automated
        </span>
      </div>
      <div class="rounded-lg bg-white p-3 text-gray-900 space-y-2 shadow-md">
        <p class="text-[10px] text-gray-600">Authorize a direct debit from your verified Nigerian bank account.</p>
        <div class="space-y-1">
          <label class="text-[9px] font-bold text-gray-700 uppercase tracking-wider">Your Account Number</label>
          <input
            type="text"
            placeholder="0123456789 (10 Digits)"
            class="w-full px-2.5 py-1.5 rounded border border-gray-300 text-xs text-gray-900 outline-none focus:border-amber-500 font-mono tracking-wider"
          />
        </div>
      </div>
    </template>

    <!-- Channel 3: NQR -->
    <template v-else-if="selectedChannel === 'nqr'">
      <div class="flex items-center justify-between">
        <h3 class="text-xs font-bold text-white flex items-center gap-1.5 uppercase tracking-wide">
          <span class="flex h-4 w-4 items-center justify-center rounded bg-amber-500/10 text-amber-400 text-[10px]">📷</span>
          Scan to Pay with NQR
        </h3>
        <span class="text-[9px] font-mono px-1.5 py-0.2 rounded-full bg-amber-500/10 text-amber-300 border border-amber-500/20 font-semibold">
          Camera Scan
        </span>
      </div>
      <div class="rounded-lg bg-white p-3 text-gray-900 text-center space-y-2 shadow-md flex flex-col items-center">
        <!-- QR Code Matrix Graphic -->
        <div class="h-28 w-28 rounded-lg bg-gray-950 p-2 flex items-center justify-center shadow-inner">
          <div class="h-full w-full bg-white p-1 rounded flex flex-col justify-between">
            <div class="flex justify-between"><div class="h-5 w-5 bg-black"></div><div class="h-5 w-5 bg-black"></div></div>
            <div class="text-center font-mono font-black text-[7px] tracking-wider text-black">CANDYCUTZ NQR</div>
            <div class="flex justify-between"><div class="h-5 w-5 bg-black"></div><div class="h-2.5 w-2.5 bg-black"></div></div>
          </div>
        </div>
        <p class="text-[10px] text-gray-600">Open your mobile banking app, select Scan QR, and point your camera.</p>
      </div>
    </template>

    <!-- Channel 4: Card / Paystack -->
    <template v-else-if="selectedChannel === 'card'">
      <div class="flex items-center justify-between">
        <h3 class="text-xs font-bold text-white flex items-center gap-1.5 uppercase tracking-wide">
          <span class="flex h-4 w-4 items-center justify-center rounded bg-emerald-500/10 text-emerald-400 text-[10px]">💳</span>
          Pay with Card or Bank (Paystack)
        </h3>
        <span class="text-[9px] font-mono px-1.5 py-0.2 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-semibold">
          PCI-DSS Level 1
        </span>
      </div>
      <div class="rounded-xl bg-white/5 border border-white/10 p-4 text-white space-y-3 shadow-md">
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
            Instant Verification
          </span>
          <span class="text-[11px] text-white/60">Debit Card • Bank Transfer • USSD • Apple Pay</span>
        </div>
        <p class="text-xs text-white/80 leading-relaxed">
          Click below to open the secure Paystack checkout. Supports Mastercard, Visa, Verve, automated virtual accounts, and USSD. Your booking is confirmed instantly.
        </p>
        <div class="rounded-lg bg-black/25 border border-white/10 p-3 space-y-1.5 text-[11px]">
          <div class="flex items-center justify-between text-white/70">
            <span>Service price (to CandyCutz)</span>
            <span class="font-mono font-semibold text-white">{{ formattedServiceAmount || '₦0' }}</span>
          </div>
          <div class="flex items-center justify-between text-white/70">
            <span>Paystack processing fee (customer-borne)</span>
            <span class="font-mono font-semibold text-amber-300">+{{ formattedGatewayFee || '₦0' }}</span>
          </div>
          <div class="flex items-center justify-between border-t border-white/10 pt-1.5 text-white font-bold">
            <span>Total payable</span>
            <span class="font-mono text-emerald-300">{{ formattedTotalPayable || formattedServiceAmount || '₦0' }}</span>
          </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-white/50">
          <div class="flex items-center gap-1">
            <svg class="h-3.5 w-3.5 text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
            </svg>
            <span>256-Bit SSL • Gateway fees non-refundable on guest cancellation</span>
          </div>
          <a
            href="/refund-policy"
            target="_blank"
            rel="noopener noreferrer"
            class="text-amber-300 hover:text-amber-200 underline underline-offset-2 font-semibold"
          >
            Refund Policy
          </a>
        </div>
      </div>
    </template>

    <!-- Expiry Timer Strip -->
    <div class="flex items-center gap-1.5 rounded-lg bg-amber-500/[0.08] border border-amber-500/20 px-2.5 py-1.5 text-[10px] sm:text-[11px] text-amber-200/90">
      <svg class="h-3.5 w-3.5 shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <p>
        Session expires in <strong class="text-white font-mono font-bold">{{ formattedTimeRemaining }}</strong>.
      </p>
    </div>

    <!-- Confirm Button -->
    <button
      type="button"
      @click="$emit('confirm')"
      :disabled="submitting"
      class="w-full rounded-lg bg-[#FDB913] hover:bg-[#F2AC07] active:scale-[0.99] py-2.5 px-4 font-bold text-slate-950 text-xs sm:text-sm transition-all shadow-md shadow-[#FDB913]/25 flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50"
    >
      <span v-if="submitting" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-slate-950/30 border-t-slate-950"></span>
      <span>{{ submitting ? 'Processing Payment...' : (selectedChannel === 'card' ? 'Pay Now with Paystack' : 'I Have Paid') }}</span>
    </button>

    <!-- Cancel Transaction Link -->
    <div class="text-center pt-0.5">
      <button
        type="button"
        @click="$emit('cancel')"
        class="text-[10px] text-white/40 hover:text-white/80 transition-colors cursor-pointer"
      >
        Cancel Transaction
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  selectedChannel: {
    type: String,
    required: true
  },
  formattedTimeRemaining: {
    type: String,
    required: true
  },
  submitting: {
    type: Boolean,
    default: false
  },
  formattedServiceAmount: {
    type: String,
    default: ''
  },
  formattedGatewayFee: {
    type: String,
    default: ''
  },
  formattedTotalPayable: {
    type: String,
    default: ''
  }
});

defineEmits(['confirm', 'cancel', 'copy']);
</script>
