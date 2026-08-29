<template>
    <div class="w-full h-[75vh] flex flex-col bg-white rounded-lg overflow-hidden border border-gray-200 relative">
        <div v-if="loading" class="absolute inset-0 flex items-center justify-center bg-white/90 z-20">
            <span class="text-sm font-semibold text-gray-600 animate-pulse">Loading document preview...</span>
        </div>
        
        <DocxEditorRoot 
            v-if="documentBuffer" 
            :document="documentBuffer" 
            mode="view" 
            :chrome="false"
        >
            <ZoomableWorkspace />
        </DocxEditorRoot>
    </div>
</template>

<script>
import { DocxEditorRoot, DocxEditorViewport, DocxEditorContent, useZoom } from '@docx-editor.dev/vue';
import '@docx-editor.dev/vue/styles.css';

// Child component para gumana ang useZoom() sa loob ng DocxEditorRoot context
const ZoomableWorkspace = {
    name: 'ZoomableWorkspace',
    setup() {
        const { zoom, isFit, auto, zoomIn, zoomOut, canZoomIn, canZoomOut } = useZoom();
        return { zoom, isFit, auto, zoomIn, zoomOut, canZoomIn, canZoomOut };
    },
    template: `
        <div class="flex flex-col h-full w-full">
            <div class="flex items-center justify-end gap-2 px-4 py-2 bg-gray-50 border-b border-gray-200 text-sm z-10">
                <button 
                    type="button" 
                    class="px-2.5 py-1 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-100 disabled:opacity-50"
                    :disabled="!canZoomOut" 
                    @click="zoomOut"
                >
                    &minus;
                </button>
                <span class="font-medium min-w-[3rem] text-center text-gray-700">{{ Math.round(zoom * 100) }}%</span>
                <button 
                    type="button" 
                    class="px-2.5 py-1 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-100 disabled:opacity-50"
                    :disabled="!canZoomIn" 
                    @click="zoomIn"
                >
                    +
                </button>
                <button 
                    type="button" 
                    class="px-3 py-1 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-100 text-gray-700 font-medium"
                    :aria-pressed="isFit" 
                    @click="auto"
                >
                    Fit
                </button>
            </div>
            <DocxEditorViewport class="w-full h-full flex-1">
                <DocxEditorContent />
            </DocxEditorViewport>
        </div>
    `,
    components: {
        DocxEditorViewport,
        DocxEditorContent
    }
};

export default {
    name: 'DocxViewer',
    components: {
        DocxEditorRoot,
        ZoomableWorkspace
    },
    props: {
        fileUrl: {
            type: String,
            required: true
        }
    },
    data() {
        return {
            documentBuffer: null,
            loading: true
        }
    },
    async mounted() {
        try {
            const response = await fetch(this.fileUrl, {
                credentials: 'include'
            });
            
            if (!response.ok) throw new Error("Failed to fetch document stream");
            
            this.documentBuffer = await response.arrayBuffer();
        } catch (error) {
            console.error("Error loading document buffer:", error);
        } finally {
            this.loading = false;
        }
    }
}
</script>

<style scoped>
:deep(.docx-editor-viewport), :deep(.docx-editor-content) {
    width: 100% !important;
    height: 100% !important;
}
</style>