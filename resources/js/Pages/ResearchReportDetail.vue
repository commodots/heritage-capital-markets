<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import SeoHead from '@/Components/SeoHead.vue'

const props = defineProps({
    report: {
        type: Object,
        required: true,
    },
    relatedReports: {
        type: Array,
        default: () => [],
    },
})

const seoDescription = computed(() =>
    props.report.excerpt
    || 'Read this research report from Heritage Capital Markets.'
)
const canonicalPath = computed(() => `/research-centre/reports/${props.report.id}`)

function assetUrl(path) {
    if (!path) return '/images/hero/slide-02-market-insights.webp'
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) {
        return path
    }
    return path.startsWith('research-reports/') ? `/storage/${path}` : `/${path}`
}

function formatDate(value) {
    if (!value) return ''
    return new Date(value).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    })
}
</script>

<template>
    <PublicLayout>
        <SeoHead
            :title="report.title"
            :description="seoDescription"
            :canonical-path="canonicalPath"
        />
        <section class="bg-heritage-deep text-white">
            <div class="mx-auto max-w-300 px-6 py-20 lg:px-12">
                <Link href="/research-centre" class="text-xs text-white/60 hover:text-heritage-gold">
                    ← Research Centre
                </Link>

                <div class="mt-8 max-w-4xl">
                    <div class="text-[10px] font-semibold uppercase tracking-[0.28em] text-heritage-gold">
                        Research Report
                        <span v-if="report.published_at"> · {{ formatDate(report.published_at) }}</span>
                    </div>

                    <h1 class="mt-4 font-display text-4xl leading-tight sm:text-5xl lg:text-6xl">
                        {{ report.title }}
                    </h1>

                    <p v-if="report.excerpt" class="mt-6 max-w-3xl text-base leading-7 text-white/70">
                        {{ report.excerpt }}
                    </p>
                </div>
            </div>
        </section>

        <section class="bg-white">
            <div class="mx-auto grid max-w-300 gap-12 px-6 py-16 lg:grid-cols-[1fr_320px] lg:px-12">
                <article>
                    <img
                        v-if="report.featured_image"
                        :src="assetUrl(report.featured_image)"
                        :alt="report.title"
                        class="mb-10 h-auto max-h-130 w-full rounded-xl object-cover"
                    />

                    <div v-if="report.pdf_file" class="mb-8">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                            <h2 class="font-display text-2xl text-heritage-navy">Read the full report</h2>
                            <div class="flex gap-4 text-sm font-semibold">
                                <a
                                    :href="assetUrl(report.pdf_file)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-heritage-navy underline"
                                >
                                    Open PDF in new tab
                                </a>
                                <a
                                    :href="assetUrl(report.pdf_file)"
                                    :download="`${report.slug || 'research-report'}.pdf`"
                                    class="text-heritage-gold underline"
                                >
                                    Download PDF
                                </a>
                            </div>
                        </div>
                        <iframe
                            :src="assetUrl(report.pdf_file)"
                            :title="`${report.title} PDF`"
                            class="h-[80vh] min-h-[640px] w-full rounded-xl border border-heritage-border"
                        >
                            <p>
                                Your browser cannot display this PDF.
                                <a :href="assetUrl(report.pdf_file)">Open the report PDF</a>.
                            </p>
                        </iframe>
                    </div>

                    <div
                        v-if="report.content"
                        class="prose prose-slate max-w-full leading-8"
                        v-html="report.content"
                    ></div>

                    <p
                        v-if="!report.pdf_file && !report.content"
                        class="text-sm text-heritage-muted"
                    >
                        The full report is not available yet.
                    </p>
                </article>

                <aside v-if="relatedReports.length">
                    <div class="text-[10px] font-semibold uppercase tracking-[0.22em] text-heritage-gold">
                        More Research
                    </div>

                    <div class="mt-5 space-y-5">
                        <Link
                            v-for="item in relatedReports"
                            :key="item.id"
                            :href="`/research-centre/reports/${item.id}`"
                            class="block border-b border-heritage-border pb-5"
                        >
                            <div class="text-xs text-heritage-muted">Research Report</div>
                            <h3 class="mt-1 font-display text-lg leading-tight text-heritage-navy">
                                {{ item.title }}
                            </h3>
                        </Link>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
