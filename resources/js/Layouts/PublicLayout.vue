<script setup>
import { usePage } from '@inertiajs/vue3'
import Header from '@/Components/Header.vue'
import Footer from '@/Components/Footer.vue'
import MarketTicker from '@/Components/MarketTicker.vue'
import WhatsAppChatWidget from '@/Components/WhatsAppChatWidget.vue'

const page = usePage()
</script>

<template>

    <div class="min-h-screen bg-white pb-10">

        <Header />

        <main>
            <slot />
        </main>

        <Footer />
        <MarketTicker :items="page.props.marketTicker ?? []" />
        <WhatsAppChatWidget />

    </div>

</template>