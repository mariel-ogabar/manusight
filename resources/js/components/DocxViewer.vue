<template>
    <div class="w-full h-[75vh] bg-white rounded-lg overflow-hidden border border-gray-200 relative">
        <div v-if="loading" class="absolute inset-0 flex items-center justify-center bg-white z-20">
            <span class="text-sm font-semibold text-gray-600 animate-pulse">
                Loading document...
            </span>
        </div>

        <div v-if="error" class="absolute inset-0 flex items-center justify-center bg-white z-20">
            <div class="text-center">
                <p class="text-sm font-semibold text-red-600">
                    Unable to load document.
                </p>
                <p class="text-xs text-gray-500 mt-1">
                    Please try again.
                </p>
            </div>
        </div>

        <div class="w-full h-full overflow-auto" :class="{ 'docx-readonly-mode': readOnly }">

            <DocxEditor
                v-if="documentBuffer"
                ref="editorRef"
                :document="documentBuffer"
                :mode="readOnly ? 'read' : 'edit'"
                :navigation="false"
                @save="saveDocument"
            />
        </div>
    </div>
</template>

<script>
import { DocxEditor } from '@docx-editor.dev/vue';
import '@docx-editor.dev/vue/styles.css';

export default {
    name: 'DocxViewer',

    components: {
        DocxEditor
    },

    props: {
        fileUrl: {
            type: String,
            required: true
        },

        saveUrl: {
            type: String,
            required: true
        },

        readOnly: {
            type: Boolean,
            default: false
        },
    },

    data() {
        return {
            documentBuffer: null,
            loading: true,
            error: false,
            isSaving: false,
        };
    },

    async mounted() {
        try {
            const response = await fetch(this.fileUrl, {
                credentials: 'include'
            });

            if (!response.ok) {
                throw new Error('Failed to fetch document');
            }

            const buffer = await response.arrayBuffer();

            this.documentBuffer = new Uint8Array(buffer);
        } catch (error) {
            console.error('Error loading document:', error);
            this.error = true;
        } finally {
            this.loading = false;
        }
    },

    methods: {
        async saveDocument() {
            if (this.readOnly || this.isSaving) return;

            this.isSaving = true;

            try {
                const buffer = await this.$refs.editorRef?.save();

                if (!buffer) {
                    throw new Error('No document data available.');
                }

                const csrfToken = document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content');

                const response = await fetch(this.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'include',
                    body: buffer
                });

                if (!response.ok) {
                    throw new Error('Failed to save document.');
                }

                alert('Document saved successfully.');
            } catch (error) {
                console.error('Error saving document:', error);
                alert('Unable to save document.');
            } finally {
                setTimeout(() => {
                    this.isSaving = false;
                }, 2000);
            }
        }
    }    
}; 
</script>

<style>
.docx-readonly-mode {
    user-select: none;
    -webkit-user-select: none;
}
.docx-readonly-mode input,
.docx-readonly-mode textarea,
.docx-readonly-mode [contenteditable="true"] {
    pointer-events: none !important;
    user-select: none !important;
}
</style>