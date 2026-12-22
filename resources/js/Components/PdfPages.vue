<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { GlobalWorkerOptions, getDocument } from 'pdfjs-dist'
import pdfWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?url'

GlobalWorkerOptions.workerSrc = pdfWorker

const props = defineProps({
    src: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
})

const container = ref(null)
const canvases = ref([])
const loading = ref(true)
const pageCount = ref(0)
const renderedPages = ref(0)
const error = ref('')

let generation = 0
let loadingTask = null
let renderTasks = []

function setCanvas(element, index) {
    if (element) canvases.value[index] = element
}

async function loadPdf() {
    const currentGeneration = ++generation
    renderTasks.forEach((task) => task.cancel())
    renderTasks = []

    if (loadingTask) {
        const previousTask = loadingTask
        loadingTask = null
        try {
            await previousTask.destroy()
        } catch (destroyError) {
            if (currentGeneration === generation) {
                console.error('Unable to close the previous research report PDF.', destroyError)
            }
            return
        }
    }

    loading.value = true
    pageCount.value = 0
    renderedPages.value = 0
    error.value = ''
    canvases.value = []

    try {
        const task = getDocument(props.src)
        loadingTask = task
        const pdf = await task.promise
        if (currentGeneration !== generation) return

        pageCount.value = pdf.numPages
        await nextTick()

        const deviceScale = Math.min(window.devicePixelRatio || 1, 2)
        const availableWidth = Math.min(container.value.clientWidth, 1200)

        for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
            if (currentGeneration !== generation) return

            const page = await pdf.getPage(pageNumber)
            const naturalViewport = page.getViewport({ scale: 1 })
            const scale = Math.min(2, (availableWidth * deviceScale) / naturalViewport.width)
            const viewport = page.getViewport({ scale })
            const canvas = canvases.value[pageNumber - 1]

            canvas.width = viewport.width
            canvas.height = viewport.height

            const renderTask = page.render({
                canvas,
                viewport,
            })
            renderTasks.push(renderTask)
            await renderTask.promise
            renderedPages.value = pageNumber
        }
    } catch (renderError) {
        if (currentGeneration !== generation) return
        console.error('Unable to display the research report PDF.', renderError)
        error.value = 'The report could not be displayed. Please download the original PDF.'
    } finally {
        if (currentGeneration === generation) loading.value = false
    }
}

watch(() => props.src, loadPdf)

onBeforeUnmount(() => {
    generation++
    renderTasks.forEach((task) => task.cancel())
    if (loadingTask) {
        void loadingTask.destroy().catch((destroyError) => {
            console.error('Unable to close the research report PDF.', destroyError)
        })
    }
})
</script>

<template>
    <div ref="container" class="space-y-5">
        <p v-if="loading" class="text-sm text-heritage-muted" role="status">
            Loading report pages{{ pageCount ? ` (${renderedPages} of ${pageCount})` : '…' }}
        </p>
        <p v-if="error" class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">
            {{ error }}
        </p>
        <div v-if="pageCount" class="space-y-5">
            <div
                v-for="page in pageCount"
                :key="`${src}-${page}`"
                class="overflow-hidden rounded-lg border border-heritage-border bg-white shadow-sm"
            >
                <canvas
                    :ref="(element) => setCanvas(element, page - 1)"
                    :aria-label="`${title}, page ${page}`"
                    class="block h-auto w-full"
                ></canvas>
            </div>
        </div>
    </div>
</template>
